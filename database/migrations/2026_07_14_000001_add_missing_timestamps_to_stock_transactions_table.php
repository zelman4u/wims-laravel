<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $columns = $this->columns();

        Schema::table('stock_transactions', function ($table) use ($columns) {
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

        if (in_array('updated_at', $columns, true)) {
            Schema::table('stock_transactions', fn ($table) => $table->dropColumn('updated_at'));
        }

        if (in_array('created_at', $columns, true)) {
            Schema::table('stock_transactions', fn ($table) => $table->dropColumn('created_at'));
        }
    }

    private function columns(): array
    {
        $columns = [];

        foreach (Schema::getColumnListing('stock_transactions') as $column) {
            $columns[] = $column;
        }

        return $columns;
    }
};
