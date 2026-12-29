<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A customisable menu chart (days + meal columns) that can be reused for any week. */
class NurseryMenuTemplate extends Model
{
    protected $fillable = ['nursery_id', 'name', 'layout', 'meals', 'notes'];

    protected $casts = ['layout' => 'array', 'meals' => 'array'];

    public function nursery()
    {
        return $this->belongsTo(Nursery::class);
    }
}
