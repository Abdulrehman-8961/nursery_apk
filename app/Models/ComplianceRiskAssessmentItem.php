<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ComplianceRiskAssessmentItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'compliance_risk_assessment_id', 'category', 'checklist_item', 'sort_order',
        'checked', 'action_taken', 'completed_by', 'completed_at',
    ];

    protected $casts = [
        'checked' => 'boolean',
        'completed_at' => 'datetime',
    ];

    public function assessment()
    {
        return $this->belongsTo(ComplianceRiskAssessment::class, 'compliance_risk_assessment_id');
    }
}
