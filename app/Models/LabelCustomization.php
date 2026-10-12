<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LabelCustomization extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'room_id',
        'action_key',
        'title',
        'labels',
    ];

    protected $casts = [
        'labels' => 'array',
    ];

    public function room()
    {
        return $this->belongsTo(Room::class);
    }
}

