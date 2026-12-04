<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('tbl_monthly_fee', function (Blueprint $table) {
            $table->string('gcash_reference', 64)->nullable()->unique();
            $table->timestamp('payment_submitted_at')->nullable();
            $table->unsignedBigInteger('payment_approved_by')->nullable();
            $table->timestamp('payment_approved_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tbl_monthly_fee', function (Blueprint $table) {
            $table->dropUnique(['gcash_reference']);
            $table->dropColumn(['gcash_reference', 'payment_submitted_at', 'payment_approved_by', 'payment_approved_at']);
        });
    }
};
