<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RiskAssessmentCheck extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'risk_assessment_item_id',
        'week_start_date',
        'mon',
        'tue',
        'wed',
        'thu',
        'fri',
        'action_taken',
        'updated_by',
    ];

    protected $casts = [
        'week_start_date' => 'date',
        'mon' => 'boolean',
        'tue' => 'boolean',
        'wed' => 'boolean',
        'thu' => 'boolean',
        'fri' => 'boolean',
    ];

    public function item()
    {
        return $this->belongsTo(RiskAssessmentItem::class, 'risk_assessment_item_id');
    }
}

