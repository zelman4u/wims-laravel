<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $userIdType = DB::getDriverName() === 'mysql'
            ? strtolower(DB::selectOne("SHOW COLUMNS FROM `users` WHERE Field = 'id'")->Type)
            : 'bigint';
        $usesBigUserId = str_contains($userIdType, 'bigint');

        Schema::create('tbl_evidence', function (Blueprint $table) use ($usesBigUserId) {
            $table->id();
            $table->string('record_type', 40);
            $table->unsignedBigInteger('record_id');
            if ($usesBigUserId) $table->unsignedBigInteger('uploaded_by');
            else $table->unsignedInteger('uploaded_by');
            $table->foreign('uploaded_by')->references('id')->on('users')->cascadeOnDelete();
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->unsignedInteger('file_size');
            $table->binary('file_data');
            $table->timestamps();
            $table->index(['record_type', 'record_id']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE tbl_evidence MODIFY file_data MEDIUMBLOB NOT NULL');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_evidence');
    }
};
