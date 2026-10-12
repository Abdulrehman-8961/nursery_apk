<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FireEvacuationMapVersion extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id', 'uploaded_by', 'reviewed_by', 'version', 'is_current', 'map_path',
        'original_filename', 'mime_type', 'details', 'uploaded_at', 'review_date',
        'next_review_date', 'review_notes',
    ];

    protected $casts = [
        'is_current' => 'boolean',
        'details' => 'array',
        'uploaded_at' => 'datetime',
        'review_date' => 'date',
        'next_review_date' => 'date',
    ];

    public function nursery()
    {
        return $this->belongsTo(Nursery::class);
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
