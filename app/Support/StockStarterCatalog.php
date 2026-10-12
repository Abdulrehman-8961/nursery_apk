<?php

namespace App\Support;

use App\Models\LowStockCatalogItem;

class StockStarterCatalog
{
    /**
     * Starter categories transcribed from requirements/05_outings_stock/Stock_List_Requirements.docx.
     */
    public const SOURCE_CATEGORIES = [
        'Groceries' => [
            'Milk', 'Bread', 'Cheese', 'Butter', 'Eggs', 'Fruit', 'Vegetables',
            'Cereal', 'Pasta', 'Rice', 'Snacks', 'Juice',
        ],
        'Household' => [
            'Toilet Roll', 'Kitchen Roll', 'Bin Bags', 'Washing Up Liquid',
            'Laundry Detergent', 'Cleaning Spray',
        ],
        'Baby Care' => [
            'Nappies', 'Baby Wipes', 'Sudocrem', 'Hand Soap',
        ],
        'Amazon / Online' => [
            'Toys', 'Books', 'Crafts', 'Storage', 'Equipment',
        ],
        'Kosher Store' => [
            'Kosher Meat', 'Chicken', 'Fish', 'Challah', 'Kosher Dairy', 'Kosher Snacks',
        ],
    ];

    /**
     * These pre-existing starter rows keep the earlier project-overview workflow compatible.
     */
    private const LEGACY_COMPATIBILITY_ITEMS = [
        ['name' => 'ASDA shopping', 'category' => 'ASDA', 'supplier' => 'ASDA'],
        ['name' => 'Amazon order', 'category' => 'Amazon', 'supplier' => 'Amazon'],
        ['name' => 'Cleaning supplies', 'category' => 'Cleaning', 'supplier' => null],
        ['name' => 'Food and kitchen', 'category' => 'Food & Kitchen', 'supplier' => null],
        ['name' => 'Toiletries and care', 'category' => 'Toiletries', 'supplier' => null],
        ['name' => 'Learning resources', 'category' => 'Learning', 'supplier' => null],
    ];

    public static function sourceItems(): array
    {
        $items = [];

        foreach (self::SOURCE_CATEGORIES as $category => $names) {
            foreach ($names as $name) {
                $items[] = [
                    'name' => $name,
                    'category' => $category,
                    'supplier' => $category === 'Amazon / Online' ? 'Amazon / Online' : null,
                ];
            }
        }

        return $items;
    }

    public static function ensureForNursery(int $nurseryId): void
    {
        if (LowStockCatalogItem::where('nursery_id', $nurseryId)->exists()) {
            return;
        }

        foreach (array_merge(self::sourceItems(), self::LEGACY_COMPATIBILITY_ITEMS) as $item) {
            LowStockCatalogItem::create(array_merge($item, ['nursery_id' => $nurseryId]));
        }
    }
}
