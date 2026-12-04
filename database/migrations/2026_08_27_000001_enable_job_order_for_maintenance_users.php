<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::table('user_access')->whereIn('user_id',DB::table('users')->select('id')->where('role','maintenance'))->update(['job_order'=>true,'updated_at'=>now()]);
    }

    public function down(): void
    {
        DB::table('user_access')->whereIn('user_id',DB::table('users')->select('id')->where('role','maintenance'))->update(['job_order'=>false,'updated_at'=>now()]);
    }
};
