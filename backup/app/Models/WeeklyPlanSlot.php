<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WeeklyPlanSlot extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'weekly_plan_id',
        'day_of_week',
        'start_time',
        'end_time',
        'title',
        'notes',
        'sort_order',
    ];

    public function plan()
    {
        return $this->belongsTo(WeeklyPlan::class, 'weekly_plan_id');
    }

    public function staff()
    {
        return $this->belongsToMany(User::class, 'weekly_plan_slot_user')->withTimestamps();
    }
}

