<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompliancePolicyVersion extends Model
{
    use HasFactory;

    protected $fillable = [
        'compliance_policy_id', 'version', 'content', 'effective_date',
        'reviewed_at', 'change_summary', 'created_by',
    ];

    protected $casts = [
        'content' => 'array',
        'effective_date' => 'date',
        'reviewed_at' => 'date',
    ];

    public function policy()
    {
        return $this->belongsTo(CompliancePolicy::class, 'compliance_policy_id');
    }
}
