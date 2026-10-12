<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RiskAssessmentItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'title',
        'area',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function nursery()
    {
        return $this->belongsTo(Nursery::class);
    }

    public function checks()
    {
        return $this->hasMany(RiskAssessmentCheck::class, 'risk_assessment_item_id');
    }
}
