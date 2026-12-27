<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->unsignedTinyInteger('months')->default(1)->after('plan_id');
        });

        Schema::table('restaurants', function (Blueprint $table) {
            $table->timestamp('trial_ends_at')->nullable()->after('subscription_expires_at');
            // Online orders are paid to this Paystack account, never to the platform.
            $table->string('paystack_subaccount', 60)->nullable()->after('trial_ends_at');
        });
    }

    public function down(): void
    {
        Schema::table('restaurants', fn (Blueprint $table) => $table->dropColumn(['trial_ends_at', 'paystack_subaccount']));
        Schema::table('subscriptions', fn (Blueprint $table) => $table->dropColumn('months'));
    }
};
