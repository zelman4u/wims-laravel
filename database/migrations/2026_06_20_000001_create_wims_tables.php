<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $t) { $t->id(); $t->enum('type',['inventory','maintenance']); $t->string('name'); $t->timestamps(); $t->unique(['type','name']); });
        Schema::create('suppliers', function (Blueprint $t) { $t->id(); $t->string('name'); $t->string('contact_person')->nullable(); $t->string('phone',30)->nullable(); $t->string('email')->nullable(); $t->string('address')->nullable(); $t->boolean('is_active')->default(true); $t->timestamps(); });
        Schema::create('inventory_items', function (Blueprint $t) {
            $t->id(); $t->foreignId('category_id')->nullable()->constrained()->nullOnDelete(); $t->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $t->string('sku',50)->unique(); $t->string('name'); $t->text('description')->nullable(); $t->string('unit',30); $t->decimal('quantity',12,2)->default(0);
            $t->decimal('reorder_level',12,2)->default(0); $t->decimal('unit_cost',12,2)->default(0); $t->string('location')->nullable(); $t->boolean('is_active')->default(true); $t->timestamps(); $t->index('name');
        });
        Schema::create('complaints', function (Blueprint $t) {
            $t->id(); $t->string('complaint_no',30)->unique(); $t->foreignId('requester_id')->constrained('users'); $t->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $t->string('location'); $t->string('title'); $t->text('description'); $t->enum('priority',['low','medium','high','emergency'])->default('medium');
            $t->enum('status',['submitted','under_review','approved','rejected','in_progress','completed','closed','cancelled'])->default('submitted');
            $t->string('evidence_path')->nullable(); $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete(); $t->text('review_notes')->nullable(); $t->timestamp('reviewed_at')->nullable(); $t->timestamps(); $t->index(['status','priority']);
        });
        Schema::create('job_orders', function (Blueprint $t) {
            $t->id(); $t->string('job_no',30)->unique(); $t->foreignId('complaint_id')->nullable()->constrained()->nullOnDelete(); $t->foreignId('assigned_to')->constrained('users'); $t->string('technician_type',30)->nullable();
            $t->foreignId('assigned_by')->constrained('users'); $t->string('title'); $t->text('instructions')->nullable(); $t->date('scheduled_date')->nullable(); $t->timestamp('started_at')->nullable();
            $t->timestamp('completed_at')->nullable(); $t->enum('status',['assigned','accepted','in_progress','on_hold','completed','verified','cancelled'])->default('assigned');
            $t->text('completion_notes')->nullable(); $t->decimal('labor_cost',12,2)->default(0); $t->timestamps(); $t->index(['status','scheduled_date']);
        });
        Schema::create('stock_transactions', function (Blueprint $t) {
            $t->id(); $t->string('reference_no',35)->unique(); $t->foreignId('item_id')->constrained('inventory_items'); $t->foreignId('job_order_id')->nullable()->constrained()->nullOnDelete();
            $t->enum('transaction_type',['opening','receive','issue','return','adjust_in','adjust_out']); $t->decimal('quantity',12,2); $t->decimal('unit_cost',12,2)->default(0);
            $t->string('remarks')->nullable(); $t->foreignId('performed_by')->constrained('users'); $t->timestamps(); $t->index('created_at');
        });
        Schema::create('maintenance_logs', function (Blueprint $t) { $t->id(); $t->foreignId('job_order_id')->constrained()->cascadeOnDelete(); $t->foreignId('user_id')->constrained(); $t->string('status',30); $t->text('notes')->nullable(); $t->string('evidence_path')->nullable(); $t->timestamps(); });
        Schema::create('assets', function (Blueprint $t) { $t->id(); $t->string('asset_tag',50)->unique(); $t->string('name'); $t->foreignId('category_id')->nullable()->constrained()->nullOnDelete(); $t->string('location')->nullable(); $t->date('purchase_date')->nullable(); $t->date('warranty_expiry')->nullable(); $t->enum('condition_status',['good','fair','poor','out_of_service'])->default('good'); $t->date('last_service_date')->nullable(); $t->date('next_service_date')->nullable()->index(); $t->boolean('is_active')->default(true); $t->timestamps(); });
        Schema::create('preventive_schedules', function (Blueprint $t) { $t->id(); $t->foreignId('asset_id')->constrained()->cascadeOnDelete(); $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete(); $t->string('task_name'); $t->unsignedSmallInteger('frequency_days'); $t->date('next_due_date')->index(); $t->text('instructions')->nullable(); $t->enum('status',['active','paused','completed'])->default('active'); $t->timestamps(); });
        Schema::create('audit_logs', function (Blueprint $t) { $t->id(); $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); $t->string('action',50); $t->string('table_name',64); $t->unsignedBigInteger('record_id')->nullable(); $t->longText('details')->nullable(); $t->string('ip_address',45)->nullable(); $t->timestamps(); $t->index(['table_name','record_id']); });
    }
    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        foreach (['audit_logs','preventive_schedules','assets','maintenance_logs','stock_transactions','job_orders','complaints','inventory_items','suppliers','categories'] as $table) Schema::dropIfExists($table);
        Schema::enableForeignKeyConstraints();
    }
};
