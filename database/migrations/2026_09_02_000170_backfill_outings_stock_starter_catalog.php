<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('nurseries') || !Schema::hasTable('low_stock_catalog_items')) {
            return;
        }

        $categories = [
            'Groceries' => ['Milk', 'Bread', 'Cheese', 'Butter', 'Eggs', 'Fruit', 'Vegetables', 'Cereal', 'Pasta', 'Rice', 'Snacks', 'Juice'],
            'Household' => ['Toilet Roll', 'Kitchen Roll', 'Bin Bags', 'Washing Up Liquid', 'Laundry Detergent', 'Cleaning Spray'],
            'Baby Care' => ['Nappies', 'Baby Wipes', 'Sudocrem', 'Hand Soap'],
            'Amazon / Online' => ['Toys', 'Books', 'Crafts', 'Storage', 'Equipment'],
            'Kosher Store' => ['Kosher Meat', 'Chicken', 'Fish', 'Challah', 'Kosher Dairy', 'Kosher Snacks'],
        ];

        DB::table('nurseries')->select('id')->orderBy('id')->chunkById(100, function ($nurseries) use ($categories) {
            $now = now();
            $rows = [];

            foreach ($nurseries as $nursery) {
                foreach ($categories as $category => $names) {
                    foreach ($names as $name) {
                        $rows[] = [
                            'nursery_id' => $nursery->id,
                            'name' => $name,
                            'category' => $category,
                            'supplier' => $category === 'Amazon / Online' ? 'Amazon / Online' : null,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }
            }

            DB::table('low_stock_catalog_items')->insertOrIgnore($rows);
        });
    }

    public function down(): void
    {
        // Preserve user-managed inventory data if this migration is rolled back.
    }
};
