<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DailySchedule extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'schedule_date',
        'share_token',
    ];

    protected $casts = [
        'schedule_date' => 'date',
    ];

    public function nursery()
    {
        return $this->belongsTo(Nursery::class);
    }

    public function slots()
    {
        return $this->hasMany(DailyScheduleSlot::class, 'daily_schedule_id')->orderBy('sort_order')->orderBy('start_time');
    }
}

