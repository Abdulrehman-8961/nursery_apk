<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WeeklyPlanCategory extends Model
{
    use HasFactory;

    /**
     * The headings a new week starts with: times of the day (client request, 27 Nov 2026).
     * Nurseries can rename them with "Edit headings".
     */
    public const DEFAULT_TITLES = ['Morning (8–10am)', 'Late morning (10am–12pm)', 'Lunch (12–1pm)', 'Afternoon (1–3pm)', 'Late afternoon (3–6pm)'];

    protected $fillable = [
        'nursery_id',
        'weekly_plan_id',
        'title',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function nursery()
    {
        return $this->belongsTo(Nursery::class);
    }
}
