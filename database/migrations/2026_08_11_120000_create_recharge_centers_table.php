<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A recharge center is a physical cash-in point, not a customer — it
     * gets its own login (issued by admin) entirely separate from the
     * customer/admin `users` table, since it has no phone number, wallet, or
     * account of its own. It authenticates via the same Sanctum mechanism as
     * everything else (any model with HasApiTokens can mint/verify tokens),
     * just gated behind its own middleware instead of the admin one.
     */
    public function up(): void
    {
        Schema::create('recharge_centers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('username')->unique();
            $table->string('password');
            $table->string('status', 20)->default('active');
            // Maintained running totals (like Wallet/Account balance columns)
            // rather than summed on every read - total_recharged is every
            // cash top-up this center has ever handed out to customers;
            // total_collected is cash our staff have physically taken back
            // from the center. total_recharged - total_collected is what's
            // currently sitting at the center awaiting collection.
            $table->decimal('total_recharged', 14, 2)->default(0);
            $table->decimal('total_collected', 14, 2)->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recharge_centers');
    }
};
