<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RiskAssessmentDailyEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'risk_assessment_daily_log_id',
        'risk_assessment_item_id',
        'ticked',
        'note',
        'completed_by_user_id',
        'completed_at',
    ];

    protected $casts = [
        'ticked' => 'boolean',
        'completed_at' => 'datetime',
    ];

    public function log()
    {
        return $this->belongsTo(RiskAssessmentDailyLog::class, 'risk_assessment_daily_log_id');
    }

    public function item()
    {
        return $this->belongsTo(RiskAssessmentItem::class, 'risk_assessment_item_id');
    }

    public function completedBy()
    {
        return $this->belongsTo(User::class, 'completed_by_user_id');
    }
}

