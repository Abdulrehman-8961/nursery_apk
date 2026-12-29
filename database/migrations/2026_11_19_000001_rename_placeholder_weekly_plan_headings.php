<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Section 7: weeks that still have the untouched placeholder headings "Heading 1" to "Heading 5"
 * get the default headings instead. Headings a nursery has renamed are left alone.
 */
return new class extends Migration
{
    private const TITLES = [
        'Heading 1' => 'Activity',
        'Heading 2' => 'Area of learning',
        'Heading 3' => 'Resources',
        'Heading 4' => 'Staff',
        'Heading 5' => 'Notes',
    ];

    public function up(): void
    {
        foreach (self::TITLES as $old => $new) {
            DB::table('weekly_plan_categories')->where('title', $old)->update(['title' => $new]);
        }
    }

    public function down(): void
    {
        // Not reversed: the old titles were only placeholders.
    }
};
