<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('user_access')
            ->whereIn('user_id', DB::table('users')->where('role', 'president')->select('id'))
            ->update(['maintenance_complaints' => false, 'updated_at' => now()]);
    }

    public function down(): void
    {
        // This permission is intentionally not restored on rollback: an account
        // may have had a custom access record before the policy change.
    }
};
