<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::table('complaints')->whereExists(function($query){
            $query->selectRaw('1')->from('job_orders as j')
                ->whereColumn('j.complaint_id','complaints.id')
                ->whereIn('j.status',['completed','verified']);
        })->update(['status'=>'completed','updated_at'=>now()]);
    }

    public function down(): void
    {
        // Status repair is intentionally not reversed.
    }
};
