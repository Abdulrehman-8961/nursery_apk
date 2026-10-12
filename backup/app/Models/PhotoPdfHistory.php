<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PhotoPdfHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'user_id',
        'file_name',
        'pdf_path',
        'item_count',
    ];

    public function nursery()
    {
        return $this->belongsTo(Nursery::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
