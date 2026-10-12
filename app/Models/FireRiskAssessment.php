<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FireRiskAssessment extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id', 'completed_by', 'title', 'assessment_date', 'next_review_date',
        'status', 'notes',
    ];

    protected $casts = [
        'assessment_date' => 'date',
        'next_review_date' => 'date',
    ];

    public function nursery()
    {
        return $this->belongsTo(Nursery::class);
    }

    public function completer()
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function items()
    {
        return $this->hasMany(FireRiskAssessmentItem::class)->orderBy('position');
    }
}
