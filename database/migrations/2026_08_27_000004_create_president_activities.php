<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('president_activities')) {
            $userIdType = DB::getDriverName() === 'mysql'
                ? strtolower(DB::selectOne("SHOW COLUMNS FROM `users` WHERE Field = 'id'")->Type)
                : 'bigint';

            Schema::create('president_activities', function (Blueprint $table) use ($userIdType) {
                $table->id();
                $table->string('title');
                $table->text('description')->nullable();
                $table->date('activity_date');
                $table->decimal('cost',12,2);
                str_contains($userIdType,'bigint') ? $table->unsignedBigInteger('created_by') : $table->unsignedInteger('created_by');
                $table->foreign('created_by')->references('id')->on('users');
                $table->timestamps();
                $table->index('activity_date');
            });
        }

        $presidentIds=DB::table('users')->whereRaw('LOWER(role) = ?',['president'])->pluck('id');
        DB::table('user_access')->whereIn('user_id',$presidentIds)
            ->update(['dashboard'=>true,'neighbourhood_complaint'=>true,'updated_at'=>now()]);
    }

    public function down(): void
    {
        Schema::dropIfExists('president_activities');
    }
};
