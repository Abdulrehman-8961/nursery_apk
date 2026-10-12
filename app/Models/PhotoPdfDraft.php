<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PhotoPdfDraft extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'user_id',
        'name',
        'image_path',
        'sort_order',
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
