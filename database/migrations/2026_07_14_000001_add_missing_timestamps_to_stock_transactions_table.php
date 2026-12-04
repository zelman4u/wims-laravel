<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $columns = $this->columns();

        if (! in_array('created_at', $columns, true)) {
            DB::statement('ALTER TABLE stock_transactions ADD created_at TIMESTAMP NULL AFTER performed_by');
        }

        if (! in_array('updated_at', $columns, true)) {
            DB::statement('ALTER TABLE stock_transactions ADD updated_at TIMESTAMP NULL AFTER created_at');
        }
    }

    public function down(): void
    {
        $columns = $this->columns();

        if (in_array('updated_at', $columns, true)) {
            Schema::table('stock_transactions', fn ($table) => $table->dropColumn('updated_at'));
        }

        if (in_array('created_at', $columns, true)) {
            Schema::table('stock_transactions', fn ($table) => $table->dropColumn('created_at'));
        }
    }

    private function columns(): array
    {
        return array_map(
            fn ($column) => $column->Field,
            DB::select('SHOW COLUMNS FROM stock_transactions')
        );
    }
};
