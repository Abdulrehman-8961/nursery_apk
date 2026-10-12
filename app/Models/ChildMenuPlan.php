<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChildMenuPlan extends Model
{
    use HasFactory;

    protected $fillable = ['nursery_id', 'child_id', 'title', 'week_start', 'meals', 'notes'];

    protected $casts = ['week_start' => 'date', 'meals' => 'array'];

    public function nursery() { return $this->belongsTo(Nursery::class); }
    public function child() { return $this->belongsTo(Child::class); }
}
