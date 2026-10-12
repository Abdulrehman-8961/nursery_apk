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
        'image_paths' => 'array',
    ];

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
