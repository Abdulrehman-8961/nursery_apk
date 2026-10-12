<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WeeklyPlanCell extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'weekly_plan_id',
        'day_of_week',
        'weekly_plan_category_id',
        'content',
        'learning_areas',
        'activity',
        'custom_activity',
        'responsible_user_id',
        'updated_by_user_id',
        'updated_at_time',
    ];

    protected $casts = [
        'learning_areas' => 'array',
        'updated_at_time' => 'datetime',
    ];

    public function plan()
    {
        return $this->belongsTo(WeeklyPlan::class, 'weekly_plan_id');
    }

    public function category()
    {
        return $this->belongsTo(WeeklyPlanCategory::class, 'weekly_plan_category_id');
    }

    public function responsible()
    {
        return $this->belongsTo(User::class, 'responsible_user_id');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by_user_id');
    }
}
