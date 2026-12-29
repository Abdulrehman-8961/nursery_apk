<?php

use App\Models\WeeklyPlanCategory;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Weekly plan columns become times of the day (client request, 27 Nov 2026).
 * Only weeks that still have the untouched default headings are changed
 * (exactly "Activity, Area of learning, Resources, Staff, Notes" or "Heading 1" to "Heading 5").
 * Weeks a nursery has renamed are left alone. Cells stay linked to the same columns.
 */
return new class extends Migration
{
    private const OLD_SETS = [
        ['Activity', 'Area of learning', 'Resources', 'Staff', 'Notes'],
        ['Heading 1', 'Heading 2', 'Heading 3', 'Heading 4', 'Heading 5'],
    ];

    public function up(): void
    {
        $planIds = DB::table('weekly_plan_categories')->whereNotNull('weekly_plan_id')->distinct()->pluck('weekly_plan_id');

        foreach ($planIds as $planId) {
            $rows = DB::table('weekly_plan_categories')->where('weekly_plan_id', $planId)->orderBy('sort_order')->orderBy('id')->get(['id', 'title']);
            $titles = $rows->pluck('title')->all();

            if (!in_array($titles, self::OLD_SETS, true)) {
                continue;
            }

            foreach ($rows->values() as $i => $row) {
                DB::table('weekly_plan_categories')->where('id', $row->id)->update(['title' => WeeklyPlanCategory::DEFAULT_TITLES[$i]]);
            }
        }
    }

    public function down(): void
    {
        // Not reversed.
    }
};
