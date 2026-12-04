<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $columns = $this->columns();

        Schema::table('maintenance_logs', function ($table) use ($columns) {
            if (! in_array('created_at', $columns, true)) {
                $table->timestamp('created_at')->nullable();
            }

            if (! in_array('updated_at', $columns, true)) {
                $table->timestamp('updated_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        $columns = $this->columns();

        Schema::table('maintenance_logs', function ($table) use ($columns) {
            if (in_array('updated_at', $columns, true)) {
                $table->dropColumn('updated_at');
            }

            if (in_array('created_at', $columns, true)) {
                $table->dropColumn('created_at');
            }
        });
    }

    private function columns(): array
    {
        return Schema::getColumnListing('maintenance_logs');
    }
};
