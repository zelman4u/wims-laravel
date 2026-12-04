<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $columns = $this->columns();

        if (! in_array('created_at', $columns, true)) {
            DB::statement('ALTER TABLE maintenance_logs ADD created_at TIMESTAMP NULL AFTER evidence_path');
        }

        if (! in_array('updated_at', $columns, true)) {
            DB::statement('ALTER TABLE maintenance_logs ADD updated_at TIMESTAMP NULL AFTER created_at');
        }
    }

    public function down(): void
    {
        $columns = $this->columns();

        if (in_array('updated_at', $columns, true)) {
            DB::statement('ALTER TABLE maintenance_logs DROP COLUMN updated_at');
        }

        if (in_array('created_at', $columns, true)) {
            DB::statement('ALTER TABLE maintenance_logs DROP COLUMN created_at');
        }
    }

    private function columns(): array
    {
        return array_map(
            fn ($column) => $column->Field,
            DB::select('SHOW COLUMNS FROM maintenance_logs')
        );
    }
};
