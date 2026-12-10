<?php

namespace App\Models;

use App\Enums\RechargeCenterStatus;
use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Sanctum\HasApiTokens;

// A recharge center isn't a customer/admin - it's a separate kind of
// Sanctum-authenticatable actor with its own login. Implementing
// Authenticatable (via the trait, same mechanism User gets for free by
// extending Illuminate\Foundation\Auth\User) is required for Sanctum's
// tooling (e.g. Sanctum::actingAs() in tests) and other core auth internals
// that type-hint the contract, not just for HasApiTokens' own token
// issuing/lookup, which is more permissive on its own.
class RechargeCenter extends Model implements AuthenticatableContract
{
    use Authenticatable, HasApiTokens;

    protected $fillable = [
        'name',
        'username',
        'password',
        'status',
        'total_recharged',
        'total_collected',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'total_recharged' => 'decimal:2',
            'total_collected' => 'decimal:2',
            'status' => RechargeCenterStatus::class,
        ];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(RechargeTransaction::class);
    }

    public function collections(): HasMany
    {
        return $this->hasMany(RechargeCollection::class);
    }

    public function isActive(): bool
    {
        return $this->status === RechargeCenterStatus::Active;
    }

    /** Cash the center is currently holding, not yet physically collected. */
    public function getOutstandingBalanceAttribute(): string
    {
        return number_format((float) $this->total_recharged - (float) $this->total_collected, 2, '.', '');
    }
}
