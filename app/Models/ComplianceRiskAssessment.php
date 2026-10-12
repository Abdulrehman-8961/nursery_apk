<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ComplianceRiskAssessment extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id', 'frequency', 'template_key', 'title', 'context',
        'assessed_on', 'status', 'notes', 'created_by', 'completed_by', 'completed_at',
    ];

    protected $casts = [
        'assessed_on' => 'date',
        'completed_at' => 'datetime',
    ];

    public function items()
    {
        return $this->hasMany(ComplianceRiskAssessmentItem::class)->orderBy('sort_order');
    }

    public function completedBy()
    {
        return $this->belongsTo(User::class, 'completed_by');
    }
}
