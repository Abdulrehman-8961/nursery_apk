<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StaffDocument extends Model
{
    use HasFactory;

    public const CATEGORIES = [
        'dbs' => 'DBS record',
        'training_certificate' => 'Training certificate',
        'contract' => 'Contract',
        'reference_1' => 'Reference 1',
        'reference_2' => 'Reference 2',
        'other' => 'Other document',
    ];

    protected $fillable = ['nursery_id', 'staff_id', 'category', 'title', 'document_date', 'expires_at', 'file_path', 'original_name', 'mime_type'];

    protected $casts = ['document_date' => 'date', 'expires_at' => 'date'];

    public function nursery() { return $this->belongsTo(Nursery::class); }
    public function staff() { return $this->belongsTo(User::class, 'staff_id'); }
}
