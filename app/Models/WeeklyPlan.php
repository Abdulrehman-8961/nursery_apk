<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WeeklyPlan extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'week_start_date',
        'share_token',
    ];

    protected $casts = [
        'week_start_date' => 'date',
    ];

    public function nursery()
    {
        return $this->belongsTo(Nursery::class);
    }

    public function slots()
    {
        return $this->hasMany(WeeklyPlanSlot::class, 'weekly_plan_id')
            ->orderBy('day_of_week')
            ->orderBy('sort_order')
            ->orderBy('start_time');
    }

    public function cells()
    {
        return $this->hasMany(WeeklyPlanCell::class, 'weekly_plan_id');
    }
}
