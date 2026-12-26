<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Keeps sales readable after a dish or a table is deleted, gives orders an
 * unguessable public identifier, and adds the indexes used by the dashboards.
 */
return new class extends Migration
{
    // SQLite rebuilds tables here: foreign keys can only be paused outside a transaction.
    public $withinTransaction = false;

    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->uuid('public_id')->nullable()->after('id');
            $table->string('table_number', 50)->nullable()->after('restaurant_table_id');
            $table->timestamp('paid_at')->nullable()->after('payment_status');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->string('dish_name', 150)->nullable()->after('dish_id');
        });

        DB::table('orders')->orderBy('id')->select('id', 'restaurant_table_id', 'payment_status', 'updated_at')
            ->chunkById(500, function ($orders) {
                $numbers = DB::table('restaurant_tables')
                    ->whereIn('id', $orders->pluck('restaurant_table_id'))
                    ->pluck('number', 'id');

                foreach ($orders as $order) {
                    DB::table('orders')->where('id', $order->id)->update([
                        'public_id' => (string) Str::uuid(),
                        'table_number' => $numbers[$order->restaurant_table_id] ?? null,
                        'paid_at' => $order->payment_status === 'paid' ? $order->updated_at : null,
                    ]);
                }
            });

        DB::table('dishes')->orderBy('id')->select('id', 'name')->chunkById(500, function ($dishes) {
            foreach ($dishes as $dish) {
                DB::table('order_items')->where('dish_id', $dish->id)->update(['dish_name' => $dish->name]);
            }
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['restaurant_table_id']);
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedBigInteger('restaurant_table_id')->nullable()->change();
            $table->foreign('restaurant_table_id')->references('id')->on('restaurant_tables')->nullOnDelete();
            $table->unique('public_id');
            $table->index(['restaurant_id', 'created_at']);
            $table->index(['restaurant_id', 'status', 'created_at']);
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropForeign(['dish_id']);
        });
        Schema::table('order_items', function (Blueprint $table) {
            $table->unsignedBigInteger('dish_id')->nullable()->change();
            $table->foreign('dish_id')->references('id')->on('dishes')->nullOnDelete();
        });
    }

    public function down(): void
    {
        // Restoring the old constraints would delete sales whose dish or table is gone.
        throw new RuntimeException('This migration protects sales history and cannot be reversed. Restore a backup instead.');
    }
};
