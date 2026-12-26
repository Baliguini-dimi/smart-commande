<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lets a payment settle either an order or a subscription, and stores waiter calls.
 */
return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->string('status', 20)->default('pending')->change();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->unsignedBigInteger('order_id')->nullable()->change();
            $table->string('method', 20)->change();
            $table->string('status', 20)->default('pending')->change();
            $table->foreignId('subscription_id')->nullable()->after('order_id')->constrained()->cascadeOnDelete();
            $table->unique('transaction_id');
        });

        Schema::table('restaurant_tables', function (Blueprint $table) {
            $table->timestamp('waiter_called_at')->nullable()->after('is_active');
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Payments may reference subscriptions: this migration cannot be reversed. Restore a backup instead.');
    }
};
