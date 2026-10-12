<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompliancePolicy extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id', 'category', 'title', 'slug', 'content', 'version',
        'effective_date', 'last_reviewed_at', 'next_review_at', 'status',
        'is_applicable', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'content' => 'array',
        'effective_date' => 'date',
        'last_reviewed_at' => 'date',
        'next_review_at' => 'date',
        'is_applicable' => 'boolean',
    ];

    public function nursery()
    {
        return $this->belongsTo(Nursery::class);
    }

    public function versions()
    {
        return $this->hasMany(CompliancePolicyVersion::class)->latest('id');
    }
}
