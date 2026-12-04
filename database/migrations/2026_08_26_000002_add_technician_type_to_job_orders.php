<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (DB::getDriverName()==='mysql') {
            $columns=collect(DB::select('SHOW COLUMNS FROM job_orders'))->pluck('Field');
            if(!$columns->contains('technician_type'))DB::statement('ALTER TABLE job_orders ADD technician_type VARCHAR(30) NULL AFTER assigned_to');
        } elseif (! Schema::hasColumn('job_orders','technician_type')) {
            Schema::table('job_orders',function(Blueprint $table){$table->string('technician_type',30)->nullable()->after('assigned_to');});
        }
    }

    public function down(): void
    {
        if (DB::getDriverName()==='mysql') {
            $columns=collect(DB::select('SHOW COLUMNS FROM job_orders'))->pluck('Field');
            if($columns->contains('technician_type'))DB::statement('ALTER TABLE job_orders DROP COLUMN technician_type');
        } elseif (Schema::hasColumn('job_orders','technician_type')) {
            Schema::table('job_orders',function(Blueprint $table){$table->dropColumn('technician_type');});
        }
    }
};
