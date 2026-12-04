<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE tbl_neigbor_complaint MODIFY status ENUM('submitted','under_review','resolved','completed','rejected') NOT NULL DEFAULT 'submitted'");
            DB::table('tbl_neigbor_complaint')->where('status','resolved')->update(['status'=>'completed']);
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::table('tbl_neigbor_complaint')->where('status','completed')->update(['status'=>'resolved']);
            DB::statement("ALTER TABLE tbl_neigbor_complaint MODIFY status ENUM('submitted','under_review','resolved','rejected') NOT NULL DEFAULT 'submitted'");
        }
    }
};
