<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Null for the tables that exist already: their printed codes keep working until a new one is made.
        Schema::table('restaurant_tables', fn (Blueprint $table) => $table->string('access_code', 16)->nullable());
        // Set by the platform only, so a restaurant cannot lift the block.
        Schema::table('users', fn (Blueprint $table) => $table->timestamp('platform_blocked_at')->nullable());
    }

    public function down(): void
    {
        Schema::table('restaurant_tables', fn (Blueprint $table) => $table->dropColumn('access_code'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('platform_blocked_at'));
    }
};
