<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FireRiskAssessmentItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'fire_risk_assessment_id', 'position', 'hazard', 'risk', 'control_measure', 'review_date',
    ];

    protected $casts = ['review_date' => 'date'];

    public function assessment()
    {
        return $this->belongsTo(FireRiskAssessment::class, 'fire_risk_assessment_id');
    }
}
