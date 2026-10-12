<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CalendarEvent extends Model
{
    use HasFactory;

    protected $fillable = ['nursery_id', 'created_by', 'title', 'starts_on', 'ends_on', 'priority', 'category', 'description', 'link_url', 'reminder_days_before', 'completed_at'];

    protected $casts = ['starts_on' => 'date', 'ends_on' => 'date', 'completed_at' => 'datetime'];

    public function nursery() { return $this->belongsTo(Nursery::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
}
