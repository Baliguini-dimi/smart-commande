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
        });

        // Never filled until now. Holds the identifier given by the payment provider.
        Schema::table('payments', fn (Blueprint $table) => $table->renameColumn('cinetpay_ref', 'provider_ref'));
    }

    public function down(): void
    {
        Schema::table('payments', fn (Blueprint $table) => $table->renameColumn('provider_ref', 'cinetpay_ref'));
        Schema::table('restaurants', fn (Blueprint $table) => $table->dropColumn('trial_ends_at'));
        Schema::table('subscriptions', fn (Blueprint $table) => $table->dropColumn('months'));
    }
};
