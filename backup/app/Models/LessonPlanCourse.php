<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LessonPlanCourse extends Model
{
    use HasFactory;

    protected $fillable = [
        'lesson_plan_id',
        'title',
        'description',
        'sort_order',
    ];

    public function lessonPlan()
    {
        return $this->belongsTo(LessonPlan::class);
    }
}

