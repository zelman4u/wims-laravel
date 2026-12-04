<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $userIdType = DB::getDriverName() === 'mysql'
            ? strtolower(DB::selectOne("SHOW COLUMNS FROM `users` WHERE Field = 'id'")->Type)
            : 'bigint';
        $usesBigUserId = str_contains($userIdType, 'bigint');
        $addUserReference = static function (Blueprint $table, string $column, bool $nullable = false, string $onDelete = 'cascade') use ($usesBigUserId): void {
            $definition = $usesBigUserId ? $table->unsignedBigInteger($column) : $table->unsignedInteger($column);
            if ($nullable) $definition->nullable();
            $foreign = $table->foreign($column)->references('id')->on('users');
            if ($onDelete === 'set null') $foreign->nullOnDelete();
            else $foreign->cascadeOnDelete();
        };

        if (! Schema::hasTable('residential_buildings')) {
            Schema::create('residential_buildings', function (Blueprint $table) use ($addUserReference): void {
                $table->id();
                $table->string('name', 191)->unique();
                $addUserReference($table, 'president_id', true, 'set null');
                $table->unique('president_id');
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('building_floors')) {
            Schema::create('building_floors', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('building_id')->constrained('residential_buildings')->cascadeOnDelete();
                $table->unsignedSmallInteger('floor_number');
                $table->string('name')->nullable();
                $table->timestamps();
                $table->unique(['building_id', 'floor_number']);
            });
        }
        if (! Schema::hasTable('building_rooms')) {
            Schema::create('building_rooms', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('floor_id')->constrained('building_floors')->cascadeOnDelete();
                $table->string('room_no', 30);
                $table->timestamps();
                $table->unique(['floor_id', 'room_no']);
            });
        }
        $userColumns = DB::getDriverName() === 'mysql'
            ? collect(DB::select('SHOW COLUMNS FROM `users`'))->pluck('Field')
            : collect(Schema::getColumnListing('users'));
        if (! $userColumns->contains('room_id')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->foreignId('room_id')->nullable()->after('unit_no')->constrained('building_rooms')->nullOnDelete();
            });
        }
        if (Schema::hasTable('user_access')) {
            $accessColumns = DB::getDriverName() === 'mysql'
                ? collect(DB::select('SHOW COLUMNS FROM `user_access`'))->pluck('Field')
                : collect(Schema::getColumnListing('user_access'));
            if (! $accessColumns->contains('announcements')) {
                Schema::table('user_access', function (Blueprint $table): void { $table->boolean('announcements')->default(false); });
            }
            if (! $accessColumns->contains('building_management')) {
                Schema::table('user_access', function (Blueprint $table): void { $table->boolean('building_management')->default(false); });
            }
            DB::table('user_access')->whereIn('user_id', DB::table('users')->whereIn('role', ['president', 'homeowner'])->select('id'))->update(['announcements' => true, 'updated_at' => now()]);
            DB::table('user_access')->whereIn('user_id', DB::table('users')->where('role', 'president')->select('id'))->update(['building_management' => true, 'updated_at' => now()]);
        }
        if (! Schema::hasTable('announcements')) {
            Schema::create('announcements', function (Blueprint $table) use ($addUserReference): void {
                $table->id();
                $table->foreignId('building_id')->nullable()->constrained('residential_buildings')->cascadeOnDelete();
                $table->string('title');
                $table->text('message');
                $addUserReference($table, 'created_by');
                $table->timestamps();
                $table->index(['building_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('announcements');
        Schema::table('users', function (Blueprint $table): void { $table->dropConstrainedForeignId('room_id'); });
        Schema::dropIfExists('building_rooms');
        Schema::dropIfExists('building_floors');
        Schema::dropIfExists('residential_buildings');
    }
};
