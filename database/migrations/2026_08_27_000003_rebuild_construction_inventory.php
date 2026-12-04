<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! $this->hasColumn('inventory_items', 'brand')) {
            Schema::table('inventory_items', function (Blueprint $table) {
                $table->string('brand', 100)->nullable()->after('name');
            });
        }

        DB::table('stock_transactions')->delete();
        DB::table('inventory_items')->delete();
        if (Schema::hasTable('suppliers')) {
            DB::table('suppliers')->delete();
        }
        DB::table('categories')->whereRaw('LOWER(type) = ?', ['inventory'])->delete();

        $this->dropJobOrderColumn();
        $this->removeOpeningTransactionType();
        $this->seedConstructionInventory();
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE stock_transactions MODIFY transaction_type ENUM('opening','receive','issue','return','adjust_in','adjust_out') NOT NULL");
            if (! $this->hasColumn('stock_transactions', 'job_order_id')) {
                DB::statement('ALTER TABLE stock_transactions ADD job_order_id INT UNSIGNED NULL AFTER item_id');
                DB::statement('ALTER TABLE stock_transactions ADD INDEX stock_transactions_job_order_id_index (job_order_id)');
                DB::statement('ALTER TABLE stock_transactions ADD CONSTRAINT stock_transactions_job_order_id_foreign FOREIGN KEY (job_order_id) REFERENCES job_orders (id) ON DELETE SET NULL');
            }
        } elseif (! $this->hasColumn('stock_transactions', 'job_order_id')) {
            Schema::table('stock_transactions', function (Blueprint $table) {
                $table->foreignId('job_order_id')->nullable()->after('item_id')->constrained()->nullOnDelete();
            });
        }

        if ($this->hasColumn('inventory_items', 'brand')) {
            Schema::table('inventory_items', fn (Blueprint $table) => $table->dropColumn('brand'));
        }
    }

    private function dropJobOrderColumn(): void
    {
        if (! $this->hasColumn('stock_transactions', 'job_order_id')) {
            return;
        }

        if (DB::getDriverName() === 'mysql') {
            $foreignKey = DB::selectOne(
                'SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL',
                [DB::getDatabaseName(), 'stock_transactions', 'job_order_id']
            );

            if ($foreignKey) {
                $constraint = str_replace('`', '``', $foreignKey->CONSTRAINT_NAME);
                DB::statement("ALTER TABLE stock_transactions DROP FOREIGN KEY `{$constraint}`");
            }

            Schema::table('stock_transactions', fn (Blueprint $table) => $table->dropColumn('job_order_id'));
            return;
        }

        Schema::table('stock_transactions', fn (Blueprint $table) => $table->dropConstrainedForeignId('job_order_id'));
    }

    private function removeOpeningTransactionType(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE stock_transactions MODIFY transaction_type ENUM('receive','issue','return','adjust_in','adjust_out') NOT NULL");
        }
    }

    private function hasColumn(string $table, string $column): bool
    {
        if (DB::getDriverName() !== 'mysql') {
            return Schema::hasColumn($table, $column);
        }

        return collect(DB::select("SHOW COLUMNS FROM `{$table}`"))
            ->contains(fn ($definition) => $definition->Field === $column);
    }

    private function seedConstructionInventory(): void
    {
        $samples = [
            'Nails' => [
                ['Common Wire Nail 1 inch', 'BuildPro', 'box', 120, 25, 95],
                ['Common Wire Nail 2 inches', 'BuildPro', 'box', 110, 25, 115],
                ['Common Wire Nail 3 inches', 'GripFast', 'box', 95, 20, 135],
                ['Common Wire Nail 4 inches', 'GripFast', 'box', 80, 20, 155],
                ['Concrete Nail 3 inches', 'SteelFix', 'box', 70, 15, 185],
            ],
            'Cement' => [
                ['Portland Cement Type 1', 'Holcim', 'bag', 150, 40, 285],
                ['Portland Cement Type 1P', 'Republic', 'bag', 140, 40, 275],
                ['Masonry Cement', 'Eagle', 'bag', 100, 30, 265],
                ['High Strength Cement', 'APO', 'bag', 90, 25, 295],
                ['General Purpose Cement', 'Rizal', 'bag', 120, 35, 270],
            ],
            'Halloblacks' => [
                ['Concrete Hollow Block 4 inches', 'StrongBlock', 'piece', 500, 100, 18],
                ['Concrete Hollow Block 5 inches', 'StrongBlock', 'piece', 450, 90, 21],
                ['Concrete Hollow Block 6 inches', 'BuildRight', 'piece', 400, 80, 25],
                ['Load-Bearing Hollow Block 6 inches', 'BuildRight', 'piece', 300, 60, 32],
                ['Ventilation Hollow Block', 'StoneWorks', 'piece', 180, 40, 38],
            ],
            'Wires' => [
                ['THHN Copper Wire 2.0 mm²', 'Phelps Dodge', 'roll', 45, 10, 1850],
                ['THHN Copper Wire 3.5 mm²', 'Philflex', 'roll', 40, 10, 2750],
                ['THHN Copper Wire 5.5 mm²', 'Columbia', 'roll', 30, 8, 4200],
                ['Flat Cord 2 x 1.25 mm²', 'Royu', 'roll', 35, 8, 1650],
                ['Duplex Wire 2.0 mm²', 'Omni', 'roll', 25, 6, 1950],
            ],
            'Fillets' => [
                ['Wood Fillet Strip 1 x 1 inch', 'TimberPro', 'piece', 160, 35, 45],
                ['Wood Fillet Strip 1 x 2 inches', 'TimberPro', 'piece', 140, 30, 65],
                ['PVC Corner Fillet 10 mm', 'BuildTrim', 'piece', 100, 20, 55],
                ['PVC Corner Fillet 15 mm', 'BuildTrim', 'piece', 90, 20, 72],
                ['Concrete Chamfer Fillet 20 mm', 'FormRight', 'piece', 80, 15, 88],
            ],
        ];

        $prefixes = ['Nails' => 'NAI', 'Cement' => 'CEM', 'Halloblacks' => 'HAL', 'Wires' => 'WIR', 'Fillets' => 'FIL'];
        $now = now();
        $categoriesHaveTimestamps = $this->hasColumn('categories', 'created_at') && $this->hasColumn('categories', 'updated_at');

        foreach ($samples as $categoryName => $items) {
            $category = [
                'type' => 'inventory',
                'name' => $categoryName,
            ];
            if ($categoriesHaveTimestamps) {
                $category += ['created_at' => $now, 'updated_at' => $now];
            }
            $categoryId = DB::table('categories')->insertGetId($category);

            foreach ($items as $index => [$name, $brand, $unit, $quantity, $reorderLevel, $unitCost]) {
                DB::table('inventory_items')->insert([
                    'category_id' => $categoryId,
                    'sku' => sprintf('%s-%04d', $prefixes[$categoryName], $index + 1),
                    'name' => $name,
                    'brand' => $brand,
                    'unit' => $unit,
                    'quantity' => $quantity,
                    'reorder_level' => $reorderLevel,
                    'unit_cost' => $unitCost,
                    'location' => 'Construction Materials Warehouse',
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }
};
