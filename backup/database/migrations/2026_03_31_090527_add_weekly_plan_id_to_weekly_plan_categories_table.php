<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('weekly_plan_categories', function (Blueprint $table) {
            $table->unsignedBigInteger('weekly_plan_id')->nullable()->after('nursery_id');
            $table->index(['weekly_plan_id', 'sort_order'], 'wpc_plan_sort_idx');
            $table->foreign('weekly_plan_id', 'wpc_plan_fk')->references('id')->on('weekly_plans')->onDelete('cascade');
        });

        // Backfill: attach existing headings to the most recent plan for that nursery.
        $rows = DB::table('weekly_plan_categories')
            ->select('id', 'nursery_id')
            ->whereNull('weekly_plan_id')
            ->get();

        foreach ($rows as $row) {
            $planId = DB::table('weekly_plans')
                ->where('nursery_id', $row->nursery_id)
                ->orderBy('week_start_date', 'desc')
                ->value('id');

            if ($planId) {
                DB::table('weekly_plan_categories')->where('id', $row->id)->update(['weekly_plan_id' => $planId]);
            }
        }

        // Drop old unique (nursery_id + title) so the same heading can exist across weeks.
        Schema::table('weekly_plan_categories', function (Blueprint $table) {
            $table->dropUnique('wpc_nursery_title_uniq');
        });

        Schema::table('weekly_plan_categories', function (Blueprint $table) {
            $table->unique(['weekly_plan_id', 'title'], 'wpc_plan_title_uniq');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('weekly_plan_categories', function (Blueprint $table) {
            $table->dropUnique('wpc_plan_title_uniq');
            $table->unique(['nursery_id', 'title'], 'wpc_nursery_title_uniq');
        });

        Schema::table('weekly_plan_categories', function (Blueprint $table) {
            $table->dropForeign('wpc_plan_fk');
            $table->dropIndex('wpc_plan_sort_idx');
            $table->dropColumn('weekly_plan_id');
        });
    }
};
