<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'name',
        'capacity',
        'age_group',
        'short_description',
        'ratio_type',
        'ratio_teachers',
        'ratio_children',
        'ratio_time_from',
        'ratio_time_to',
        'ratio_time_teachers',
        'ratio_time_children',
        'notes',
    ];

    public function nursery()
    {
        return $this->belongsTo(Nursery::class);
    }

    public function staff()
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    public function children()
    {
        return $this->hasMany(Child::class);
    }
}
