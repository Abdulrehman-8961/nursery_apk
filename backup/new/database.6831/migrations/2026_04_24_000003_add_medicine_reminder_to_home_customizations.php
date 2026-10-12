<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $medicalKeys = ['health', 'temperature', 'medicine', 'vaccine', 'doctor_visit', 'height', 'weight', 'head_size', 'teething'];

        DB::table('home_customizations')->orderBy('id')->get()->each(function ($row) use ($medicalKeys) {
            $enabled = json_decode($row->enabled_actions ?? '[]', true);
            $order = json_decode($row->action_order ?? '[]', true);

            if (!is_array($enabled) || !collect($enabled)->intersect($medicalKeys)->isNotEmpty() || in_array('medicine_reminder', $enabled, true)) {
                return;
            }

            $enabled[] = 'medicine_reminder';

            if (is_array($order) && !in_array('medicine_reminder', $order, true)) {
                $order[] = 'medicine_reminder';
            }

            DB::table('home_customizations')
                ->where('id', $row->id)
                ->update([
                    'enabled_actions' => json_encode(array_values($enabled)),
                    'action_order' => json_encode(is_array($order) ? array_values($order) : []),
                ]);
        });
    }

    public function down(): void
    {
        DB::table('home_customizations')->orderBy('id')->get()->each(function ($row) {
            $enabled = json_decode($row->enabled_actions ?? '[]', true);
            $order = json_decode($row->action_order ?? '[]', true);

            $enabled = is_array($enabled) ? array_values(array_filter($enabled, fn ($key) => $key !== 'medicine_reminder')) : [];
            $order = is_array($order) ? array_values(array_filter($order, fn ($key) => $key !== 'medicine_reminder')) : [];

            DB::table('home_customizations')
                ->where('id', $row->id)
                ->update([
                    'enabled_actions' => json_encode($enabled),
                    'action_order' => json_encode($order),
                ]);
        });
    }
};
