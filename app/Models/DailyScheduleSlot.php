<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DailyScheduleSlot extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'daily_schedule_id',
        'start_time',
        'end_time',
        'title',
        'notes',
        'sort_order',
    ];

    protected $casts = [];

    public function schedule()
    {
        return $this->belongsTo(DailySchedule::class, 'daily_schedule_id');
    }

    public function staff()
    {
        return $this->belongsToMany(User::class, 'daily_schedule_slot_user')->withTimestamps();
    }
}

