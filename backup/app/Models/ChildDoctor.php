<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChildDoctor extends Model
{
    use HasFactory;

    protected $fillable = [
        'child_id',
        'name',
        'phone',
        'address',
    ];

    public function child()
    {
        return $this->belongsTo(Child::class);
    }
}
