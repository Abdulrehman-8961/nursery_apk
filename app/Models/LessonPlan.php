<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LessonPlan extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'user_id',
        'name',
        'description',
        'learning_framework',
        'learning_areas',
        'uploaded_files',
        'sort_order',
    ];

    protected $casts = [
        'learning_areas' => 'array',
        'uploaded_files' => 'array',
    ];

    public function nursery()
    {
        return $this->belongsTo(Nursery::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function rooms()
    {
        return $this->belongsToMany(Room::class, 'lesson_plan_room')->withTimestamps();
    }

    public function courses()
    {
        return $this->hasMany(LessonPlanCourse::class)->orderBy('sort_order')->orderBy('id');
    }
}
