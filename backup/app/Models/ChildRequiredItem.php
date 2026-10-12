<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChildRequiredItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'child_id',
        'name',
        'file_path',
        'is_primary',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
    ];

    public function child()
    {
        return $this->belongsTo(Child::class);
    }

    public function files()
    {
        return $this->hasMany(ChildRequiredItemFile::class);
    }
}
