<?php

namespace Tests\Feature;

use App\Models\RechargeCenter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RechargeCenterTest extends TestCase
{
    use RefreshDatabase;

    protected const ADMIN_PASSWORD = 'AdminPass123!';
    protected const CENTER_PASSWORD = 'CenterPass123!';

    protected function makeAdmin(): User
    {
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $admin = User::factory()->create(['password' => self::ADMIN_PASSWORD]);
        $admin->assignRole('super-admin');

        return $admin;
    }

    protected function makeCenter(array $overrides = []): RechargeCenter
    {
        return RechargeCenter::create(array_merge([
            'name' => 'Downtown Kiosk',
            'username' => 'downtown1',
            'password' => self::CENTER_PASSWORD,
            'status' => 'active',
        ], $overrides));
    }

    // --- Operator login ---

    public function test_recharge_center_can_log_in_with_correct_credentials(): void
    {
        $this->makeCenter();

        $response = $this->postJson('/api/v1/recharge/auth/login', [
            'username' => 'downtown1', 'password' => self::CENTER_PASSWORD,
        ]);

        $response->assertOk()->assertJsonStructure(['data' => ['recharge_center', 'token']]);
    }

    public function test_recharge_center_login_rejects_wrong_password(): void
    {
        $this->makeCenter();

        $this->postJson('/api/v1/recharge/auth/login', [
            'username' => 'downtown1', 'password' => 'wrong',
        ])->assertStatus(401);
    }

    public function test_inactive_recharge_center_cannot_log_in(): void
    {
        $this->makeCenter(['status' => 'inactive']);

        $this->postJson('/api/v1/recharge/auth/login', [
            'username' => 'downtown1', 'password' => self::CENTER_PASSWORD,
        ])->assertStatus(403);
    }

    // --- Recharging a customer ---

    public function test_recharge_center_can_recharge_a_customer_by_phone(): void
    {
        $center = $this->makeCenter();
        $customer = User::factory()->create();

        Sanctum::actingAs($center, ['*']);

        $response = $this->postJson('/api/v1/recharge', [
            'phone' => $customer->phone, 'amount' => 500, 'password' => self::CENTER_PASSWORD,
        ]);

        $response->assertOk()->assertJsonPath('data.amount', 500);

        $this->assertEquals(500, (float) $customer->account->fresh()->balance);
        $this->assertEquals(500, (float) $center->fresh()->total_recharged);
        $this->assertEquals(500, (float) $center->fresh()->outstanding_balance);
        $this->assertDatabaseHas('recharge_transactions', [
            'recharge_center_id' => $center->id,
            'user_id' => $customer->id,
            'amount' => 500,
        ]);
    }

    public function test_recharge_with_wrong_operator_password_is_rejected(): void
    {
        $center = $this->makeCenter();
        $customer = User::factory()->create();
        Sanctum::actingAs($center, ['*']);

        $this->postJson('/api/v1/recharge', [
            'phone' => $customer->phone, 'amount' => 500, 'password' => 'wrong',
        ])->assertStatus(401);

        $this->assertEquals(0, (float) $customer->account->fresh()->balance);
        $this->assertEquals(0, (float) $center->fresh()->total_recharged);
    }

    public function test_recharge_without_a_password_is_rejected(): void
    {
        $center = $this->makeCenter();
        $customer = User::factory()->create();
        Sanctum::actingAs($center, ['*']);

        $this->postJson('/api/v1/recharge', ['phone' => $customer->phone, 'amount' => 500])
            ->assertStatus(422);
    }

    public function test_recharging_an_unknown_phone_is_rejected(): void
    {
        $center = $this->makeCenter();
        Sanctum::actingAs($center, ['*']);

        $this->postJson('/api/v1/recharge', [
            'phone' => '9999999998', 'amount' => 100, 'password' => self::CENTER_PASSWORD,
        ])->assertStatus(404);

        $this->assertEquals(0, (float) $center->fresh()->total_recharged);
    }

    public function test_recharge_center_can_look_up_a_customers_name_by_phone(): void
    {
        $center = $this->makeCenter();
        $customer = User::factory()->create(['name' => 'Amara Diallo']);
        Sanctum::actingAs($center, ['*']);

        $this->getJson('/api/v1/recharge/lookup?phone='.$customer->phone)
            ->assertOk()
            ->assertJsonPath('data.name', 'Amara Diallo');
    }

    public function test_recharge_lookup_for_an_unknown_phone_returns_no_match(): void
    {
        $center = $this->makeCenter();
        Sanctum::actingAs($center, ['*']);

        $this->getJson('/api/v1/recharge/lookup?phone=9999999998')
            ->assertOk()
            ->assertJsonPath('data', null);
    }

    public function test_a_customer_token_cannot_access_recharge_operator_routes(): void
    {
        $customer = User::factory()->create();
        Sanctum::actingAs($customer);

        $this->getJson('/api/v1/recharge/summary')->assertStatus(403);
    }

    public function test_a_recharge_center_token_cannot_access_admin_routes(): void
    {
        $center = $this->makeCenter();
        Sanctum::actingAs($center, ['*']);

        $this->getJson('/api/v1/admin/dashboard')->assertStatus(403);
    }

    // --- Admin management ---

    public function test_admin_can_create_a_recharge_center(): void
    {
        Sanctum::actingAs($this->makeAdmin());

        $response = $this->postJson('/api/v1/admin/recharge-centers', [
            'name' => 'Market Kiosk', 'username' => 'market1', 'password' => 'MarketPass123!',
        ]);

        $response->assertCreated()->assertJsonPath('data.username', 'market1');
        $this->assertDatabaseHas('recharge_centers', ['username' => 'market1']);
    }

    public function test_admin_cannot_create_a_center_with_a_duplicate_username(): void
    {
        $this->makeCenter();
        Sanctum::actingAs($this->makeAdmin());

        $this->postJson('/api/v1/admin/recharge-centers', [
            'name' => 'Another Kiosk', 'username' => 'downtown1', 'password' => 'AnotherPass123!',
        ])->assertStatus(422);
    }

    public function test_admin_can_list_recharge_centers(): void
    {
        $this->makeCenter();
        Sanctum::actingAs($this->makeAdmin());

        $this->getJson('/api/v1/admin/recharge-centers')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_admin_can_view_a_single_recharge_centers_details(): void
    {
        $center = $this->makeCenter();
        Sanctum::actingAs($this->makeAdmin());

        $this->getJson("/api/v1/admin/recharge-centers/{$center->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $center->id)
            ->assertJsonPath('data.username', 'downtown1');
    }

    public function test_admin_can_view_a_centers_recharge_and_collection_history(): void
    {
        $center = $this->makeCenter();
        $customer = User::factory()->create();
        Sanctum::actingAs($center, ['*']);
        $this->postJson('/api/v1/recharge', [
            'phone' => $customer->phone, 'amount' => 300, 'password' => self::CENTER_PASSWORD,
        ])->assertOk();

        $admin = $this->makeAdmin();
        Sanctum::actingAs($admin);
        $this->postJson("/api/v1/admin/recharge-centers/{$center->id}/collect", [
            'amount' => 100, 'admin_password' => self::ADMIN_PASSWORD,
        ])->assertOk();

        $this->getJson("/api/v1/admin/recharge-centers/{$center->id}/history")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.amount', 300);

        $this->getJson("/api/v1/admin/recharge-centers/{$center->id}/collections")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.amount', 100)
            ->assertJsonPath('data.0.collected_by', $admin->name);
    }

    public function test_admin_can_collect_cash_from_a_center(): void
    {
        $center = $this->makeCenter();
        $customer = User::factory()->create();
        Sanctum::actingAs($center, ['*']);
        $this->postJson('/api/v1/recharge', [
            'phone' => $customer->phone, 'amount' => 1000, 'password' => self::CENTER_PASSWORD,
        ])->assertOk();

        $admin = $this->makeAdmin();
        Sanctum::actingAs($admin);

        $response = $this->postJson("/api/v1/admin/recharge-centers/{$center->id}/collect", [
            'amount' => 600, 'notes' => 'Weekly pickup', 'admin_password' => self::ADMIN_PASSWORD,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.recharge_center.total_collected', 600)
            ->assertJsonPath('data.recharge_center.outstanding_balance', 400);

        $this->assertEquals(600, (float) $center->fresh()->total_collected);
        $this->assertDatabaseHas('recharge_collections', [
            'recharge_center_id' => $center->id,
            'collected_by_id' => $admin->id,
            'amount' => 600,
        ]);
    }

    public function test_collect_with_wrong_admin_password_is_rejected(): void
    {
        $center = $this->makeCenter();
        $customer = User::factory()->create();
        Sanctum::actingAs($center, ['*']);
        $this->postJson('/api/v1/recharge', [
            'phone' => $customer->phone, 'amount' => 1000, 'password' => self::CENTER_PASSWORD,
        ])->assertOk();

        Sanctum::actingAs($this->makeAdmin());

        $this->postJson("/api/v1/admin/recharge-centers/{$center->id}/collect", [
            'amount' => 600, 'admin_password' => 'wrong',
        ])->assertStatus(401);

        $this->assertEquals(0, (float) $center->fresh()->total_collected);
    }

    public function test_collect_without_an_admin_password_is_rejected(): void
    {
        $center = $this->makeCenter();
        Sanctum::actingAs($this->makeAdmin());

        $this->postJson("/api/v1/admin/recharge-centers/{$center->id}/collect", ['amount' => 100])
            ->assertStatus(422);
    }

    public function test_collecting_more_than_outstanding_is_rejected(): void
    {
        $center = $this->makeCenter();
        $customer = User::factory()->create();
        Sanctum::actingAs($center, ['*']);
        $this->postJson('/api/v1/recharge', [
            'phone' => $customer->phone, 'amount' => 200, 'password' => self::CENTER_PASSWORD,
        ])->assertOk();

        Sanctum::actingAs($this->makeAdmin());

        $this->postJson("/api/v1/admin/recharge-centers/{$center->id}/collect", [
            'amount' => 500, 'admin_password' => self::ADMIN_PASSWORD,
        ])->assertStatus(422);

        $this->assertEquals(0, (float) $center->fresh()->total_collected);
    }

    public function test_admin_can_deactivate_a_recharge_center(): void
    {
        $center = $this->makeCenter();
        Sanctum::actingAs($this->makeAdmin());

        $this->putJson("/api/v1/admin/recharge-centers/{$center->id}/status", ['status' => 'inactive'])
            ->assertOk()
            ->assertJsonPath('data.status', 'inactive');

        $this->postJson('/api/v1/recharge/auth/login', [
            'username' => 'downtown1', 'password' => self::CENTER_PASSWORD,
        ])->assertStatus(403);
    }
}
