<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NurseryMenu extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'title',
        'week_start',
        'notes',
        'layout',
        'meals',
    ];

    protected $casts = [
        'week_start' => 'date',
        // Only set for a week with custom days / meal columns (see App\Support\MenuLayout).
        'layout' => 'array',
        'meals' => 'array',
    ];

    public function nursery()
    {
        return $this->belongsTo(Nursery::class);
    }

    public function days()
    {
        return $this->hasMany(NurseryMenuDay::class);
    }
}
