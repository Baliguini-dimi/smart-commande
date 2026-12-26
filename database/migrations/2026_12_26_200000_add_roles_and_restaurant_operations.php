<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // SQLite rebuilds tables when a column changes: foreign keys cannot be switched off inside a transaction.
    public $withinTransaction = false;

    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('proprietaire')->change();
            $table->foreignId('restaurant_id')->nullable()->after('role')->constrained()->nullOnDelete();
            $table->boolean('is_active')->default(true)->after('restaurant_id');
        });

        // Until now every "gerant" owned a restaurant.
        DB::table('users')->where('role', 'gerant')->update(['role' => 'proprietaire']);
        DB::table('restaurants')->orderBy('id')->each(
            fn ($restaurant) => DB::table('users')->where('id', $restaurant->user_id)->update(['restaurant_id' => $restaurant->id])
        );

        Schema::table('restaurants', function (Blueprint $table) {
            $table->string('cover')->nullable()->after('logo');
            $table->string('city', 80)->nullable()->after('address');
            $table->string('opening_hours', 150)->nullable()->after('city');
            $table->text('story')->nullable()->after('description');
            $table->boolean('accepts_takeaway')->default(false)->after('is_active');
            $table->boolean('accepts_delivery')->default(false)->after('accepts_takeaway');
            $table->boolean('accepts_reservations')->default(false)->after('accepts_delivery');
            $table->boolean('is_taking_orders')->default(true)->after('accepts_reservations');
        });

        Schema::table('dishes', function (Blueprint $table) {
            $table->boolean('is_featured')->default(false)->after('is_available');
            $table->string('image_credit', 80)->nullable()->after('image');
        });

        Schema::create('option_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dish_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->unsignedTinyInteger('min_choices')->default(0);
            $table->unsignedTinyInteger('max_choices')->default(1);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('option_group_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->unsignedInteger('extra_price')->default(0);
            $table->boolean('is_available')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('delivery_zones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->unsignedInteger('fee');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('status', 20)->default('pending')->change();
            $table->string('payment_method', 20)->nullable()->change();
            $table->string('payment_status', 20)->default('pending')->change();
            $table->string('type', 20)->default('dine_in')->after('table_number');
            $table->foreignId('taken_by')->nullable()->after('type')->constrained('users')->nullOnDelete();
            $table->string('customer_name', 80)->nullable()->after('taken_by');
            $table->string('customer_phone', 20)->nullable()->after('customer_name');
            $table->string('delivery_zone', 80)->nullable()->after('customer_phone');
            $table->string('delivery_address')->nullable()->after('delivery_zone');
            $table->unsignedInteger('delivery_fee')->default(0)->after('delivery_address');
            $table->timestamp('ready_at')->nullable();
            $table->timestamp('served_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason', 200)->nullable();
            $table->index(['restaurant_id', 'paid_at']);
        });

        Schema::table('order_items', function (Blueprint $table) {
            // Copy of the chosen options, so past orders never change.
            $table->json('options')->nullable()->after('note');
        });

        Schema::create('cash_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('opened_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('opening_float');
            $table->integer('expected_amount')->nullable();
            $table->unsignedInteger('counted_amount')->nullable();
            $table->string('note', 300)->nullable();
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->index(['restaurant_id', 'closed_at']);
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('cash_session_id')->nullable()->after('subscription_id')->constrained()->nullOnDelete();
            $table->foreignId('received_by')->nullable()->after('cash_session_id')->constrained('users')->nullOnDelete();
        });

        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('phone', 20);
            $table->unsignedSmallInteger('guests');
            $table->dateTime('reserved_at');
            $table->string('note', 300)->nullable();
            $table->string('status', 20)->default('pending');
            $table->timestamps();
            $table->index(['restaurant_id', 'reserved_at']);
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('user_name', 255)->nullable();
            $table->string('action', 60);
            $table->string('description', 255);
            $table->timestamp('created_at')->nullable();
            $table->index(['restaurant_id', 'created_at']);
        });
    }

    public function down(): void
    {
        throw new RuntimeException('This migration cannot be reverted without losing data. Restore a backup instead.');
    }
};
