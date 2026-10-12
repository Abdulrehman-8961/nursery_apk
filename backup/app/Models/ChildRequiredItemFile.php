<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChildRequiredItemFile extends Model
{
    use HasFactory;

    protected $fillable = [
        'child_required_item_id',
        'file_path',
        'original_name',
    ];

    public function requiredItem()
    {
        return $this->belongsTo(ChildRequiredItem::class, 'child_required_item_id');
    }
}
