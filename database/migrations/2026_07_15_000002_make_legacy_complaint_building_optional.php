<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql' && DB::getDriverName() !== 'mariadb') {
            return;
        }

        $legacyColumn = DB::selectOne(
            "SELECT COUNT(*) AS aggregate FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'complaints'
               AND COLUMN_NAME = 'building_id'"
        );

        if ((int) $legacyColumn->aggregate > 0) {
            $foreignKey = DB::selectOne(
                "SELECT CONSTRAINT_NAME AS name FROM information_schema.KEY_COLUMN_USAGE
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = 'complaints'
                   AND COLUMN_NAME = 'building_id'
                   AND REFERENCED_TABLE_NAME IS NOT NULL
                 LIMIT 1"
            );

            if ($foreignKey) {
                $constraint = str_replace('`', '``', $foreignKey->name);
                DB::statement("ALTER TABLE complaints DROP FOREIGN KEY `{$constraint}`");
            }

            DB::statement('ALTER TABLE complaints MODIFY building_id BIGINT UNSIGNED NULL');
        }
    }

    public function down(): void
    {
        // The legacy column is not part of this application's canonical schema.
    }
};
