<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RiskAssessmentDailyLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'assessed_on',
        'room_id',
    ];

    protected $casts = [
        'assessed_on' => 'date',
    ];

    public function nursery()
    {
        return $this->belongsTo(Nursery::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function entries()
    {
        return $this->hasMany(RiskAssessmentDailyEntry::class, 'risk_assessment_daily_log_id');
    }
}

