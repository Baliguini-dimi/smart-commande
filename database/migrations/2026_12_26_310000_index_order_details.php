<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** MySQL indexes foreign keys by itself, SQLite and PostgreSQL do not. */
return new class extends Migration
{
    private const INDEXES = ['order_items' => ['order_id'], 'payments' => ['order_id', 'cash_session_id']];

    public function up(): void
    {
        foreach ($this->missing() as [$name, $column]) {
            Schema::table($name, fn (Blueprint $table) => $table->index($column));
        }
    }

    public function down(): void
    {
        if (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        foreach (self::INDEXES as $name => $columns) {
            foreach ($columns as $column) {
                Schema::table($name, fn (Blueprint $table) => $table->dropIndex([$column]));
            }
        }
    }

    private function missing(): array
    {
        $missing = [];

        foreach (self::INDEXES as $name => $columns) {
            foreach ($columns as $column) {
                if (! collect(Schema::getIndexes($name))->contains(fn (array $index) => $index['columns'][0] === $column)) {
                    $missing[] = [$name, $column];
                }
            }
        }

        return $missing;
    }
};
