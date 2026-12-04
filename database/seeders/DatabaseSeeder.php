<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Support\ModuleAccess;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->ensureUserColumnsExist();

        User::updateOrCreate(['email' => 'admin@wims.local'], ['name' => 'System Administrator', 'password' => 'Admin123!', 'role' => 'admin', 'is_active' => true]);
        User::updateOrCreate(['email' => 'president@wims.local'], ['name' => 'Building President', 'password' => 'Password123!', 'role' => 'president', 'is_active' => true]);
        User::updateOrCreate(['email' => 'maintenance@wims.local'], ['name' => 'Maintenance Technician', 'password' => 'Password123!', 'role' => 'maintenance', 'is_active' => true]);
        User::updateOrCreate(['email' => 'inventory@wims.local'], ['name' => 'Inventory Officer', 'password' => 'Password123!', 'role' => 'inventory', 'is_active' => true]);
        User::updateOrCreate(['email' => 'homeowner@wims.local'], ['name' => 'Sample Homeowner', 'password' => 'Password123!', 'role' => 'homeowner', 'unit_no' => 'A-101', 'is_active' => true]);
        User::all()->each(fn (User $user) => ModuleAccess::ensureFor($user));
        $this->seedCategories('inventory', ['Nails', 'Cement', 'Halloblacks', 'Wires', 'Fillets']);
        $this->seedCategories('maintenance', ['Electrical', 'Plumbing', 'Structural', 'Common Area']);
    }

    /**
     * Bring an older WIMS users table up to the columns expected by the app.
     */
    private function ensureUserColumnsExist(): void
    {
        $definitions = collect(DB::select('SHOW COLUMNS FROM `users`'));
        $existing = $definitions->pluck('Field')->all();

        $managed = [
            'id', 'name', 'email', 'email_verified_at', 'password', 'role',
            'phone', 'contact_no', 'unit_no', 'is_active', 'remember_token', 'created_at', 'updated_at',
        ];

        foreach ($definitions as $definition) {
            $isRequiredLegacyColumn = ! in_array($definition->Field, $managed, true)
                && $definition->Null === 'NO'
                && $definition->Default === null
                && ! str_contains(strtolower($definition->Extra), 'auto_increment')
                && $definition->Key !== 'PRI';

            if ($isRequiredLegacyColumn) {
                DB::statement("ALTER TABLE `users` MODIFY COLUMN `{$definition->Field}` {$definition->Type} NULL");
            }
        }

        $columns = [
            'name' => "ALTER TABLE `users` ADD COLUMN `name` VARCHAR(255) NOT NULL DEFAULT ''",
            'email' => "ALTER TABLE `users` ADD COLUMN `email` VARCHAR(255) NOT NULL DEFAULT ''",
            'email_verified_at' => 'ALTER TABLE `users` ADD COLUMN `email_verified_at` TIMESTAMP NULL',
            'password' => "ALTER TABLE `users` ADD COLUMN `password` VARCHAR(255) NOT NULL DEFAULT ''",
            'role' => "ALTER TABLE `users` ADD COLUMN `role` ENUM('admin','president','homeowner','maintenance','inventory') NOT NULL DEFAULT 'homeowner'",
            'phone' => 'ALTER TABLE `users` ADD COLUMN `phone` VARCHAR(30) NULL',
            'contact_no' => 'ALTER TABLE `users` ADD COLUMN `contact_no` VARCHAR(30) NULL',
            'unit_no' => 'ALTER TABLE `users` ADD COLUMN `unit_no` VARCHAR(30) NULL',
            'is_active' => 'ALTER TABLE `users` ADD COLUMN `is_active` TINYINT(1) NOT NULL DEFAULT 1',
            'remember_token' => 'ALTER TABLE `users` ADD COLUMN `remember_token` VARCHAR(100) NULL',
            'created_at' => 'ALTER TABLE `users` ADD COLUMN `created_at` TIMESTAMP NULL',
            'updated_at' => 'ALTER TABLE `users` ADD COLUMN `updated_at` TIMESTAMP NULL',
        ];

        foreach ($columns as $name => $statement) {
            if (! in_array($name, $existing, true)) {
                DB::statement($statement);
            }
        }
    }

    private function seedCategories(string $type, array $names): void
    {
        $columns = collect(DB::select('SHOW COLUMNS FROM `categories`'))->pluck('Field');

        foreach ($names as $name) {
            $attributes = ['type' => $type, 'name' => $name];
            $values = [];

            if ($columns->contains('created_at')) {
                $values['created_at'] = now();
            }

            if ($columns->contains('updated_at')) {
                $values['updated_at'] = now();
            }

            if (! DB::table('categories')->where($attributes)->exists()) {
                DB::table('categories')->insert($attributes + $values);
            }
        }
    }
}
