<?php

use App\Support\ModuleAccess;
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
        $addUserReference = static function (Blueprint $table, string $column, bool $nullable = false, ?string $onDelete = 'cascade') use ($usesBigUserId): void {
            $definition = $usesBigUserId ? $table->unsignedBigInteger($column) : $table->unsignedInteger($column);
            if ($nullable) $definition->nullable();
            $foreign = $table->foreign($column)->references('id')->on('users');
            if ($onDelete === 'set null') $foreign->nullOnDelete();
            elseif ($onDelete === 'cascade') $foreign->cascadeOnDelete();
        };

        if (! Schema::hasTable('user_access')) {
            Schema::create('user_access', function (Blueprint $table) use ($addUserReference) {
                $table->id();
                $addUserReference($table, 'user_id');
                $table->unique('user_id');
                foreach (ModuleAccess::keys() as $module) {
                    $table->boolean($module)->default(false);
                }
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('tbl_neigbor_complaint')) {
            Schema::create('tbl_neigbor_complaint', function (Blueprint $table) use ($addUserReference) {
                $table->id();
                $table->string('complaint_no', 30)->unique();
                $addUserReference($table, 'requester_id');
                $table->string('title');
                $table->string('location');
                $table->text('description');
                $table->enum('status', ['submitted', 'under_review', 'resolved', 'completed', 'rejected'])->default('submitted');
                $addUserReference($table, 'reviewed_by', true, 'set null');
                $table->text('review_notes')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();
                $table->index('status');
            });
        }

        if (! Schema::hasTable('tbl_monthly_fee')) {
            Schema::create('tbl_monthly_fee', function (Blueprint $table) use ($addUserReference) {
                $table->id();
                $addUserReference($table, 'user_id');
                $table->date('billing_month');
                $table->decimal('amount', 12, 2);
                $table->date('due_date');
                $table->enum('status', ['unpaid', 'paid', 'overdue', 'waived'])->default('unpaid');
                $table->timestamp('paid_at')->nullable();
                $addUserReference($table, 'recorded_by', false, null);
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->unique(['user_id', 'billing_month']);
                $table->index(['status', 'due_date']);
            });
        }

        foreach (DB::table('users')->select('id', 'role')->get() as $user) {
            DB::table('user_access')->updateOrInsert(['user_id' => $user->id], [
                ...ModuleAccess::defaultsFor($user->role),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_monthly_fee');
        Schema::dropIfExists('tbl_neigbor_complaint');
        Schema::dropIfExists('user_access');
    }
};
