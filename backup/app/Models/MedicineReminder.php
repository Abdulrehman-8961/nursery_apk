<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MedicineReminder extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'room_id',
        'user_id',
        'reminder_at',
        'is_daily',
        'repeat_interval_minutes',
        'medicine',
        'quantity',
        'unit',
        'note',
        'extra_note',
        'image_paths',
    ];

    protected $casts = [
        'reminder_at' => 'datetime',
        'is_daily' => 'boolean',
        'repeat_interval_minutes' => 'integer',
        'image_paths' => 'array',
    ];

    public function repeatMode(): string
    {
        $interval = (int) ($this->repeat_interval_minutes ?? 0);

        if ($interval === 60) {
            return 'hourly';
        }

        if ($interval === 180) {
            return 'every_3_hours';
        }

        return $this->is_daily ? 'daily' : 'once';
    }

    public function repeatLabel(): string
    {
        return match ($this->repeatMode()) {
            'daily' => 'Daily',
            'hourly' => 'Every hour',
            'every_3_hours' => 'Every 3 hours',
            default => 'One time',
        };
    }

    public function nursery()
    {
        return $this->belongsTo(Nursery::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function children()
    {
        return $this->belongsToMany(Child::class, 'medicine_reminder_child')->withTimestamps();
    }
}
