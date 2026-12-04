<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $columns = DB::getDriverName() === 'mysql'
            ? collect(DB::select('SHOW COLUMNS FROM `users`'))->pluck('Field')
            : collect(Schema::getColumnListing('users'));

        Schema::table('users', function (Blueprint $table) use ($columns) {
            if (! $columns->contains('contact_no')) {
                $table->string('contact_no', 30)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('contact_no');
        });
    }
};
