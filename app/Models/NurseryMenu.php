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
    ];

    protected $casts = [
        'week_start' => 'date',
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
