<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SafeguardingConcern extends Model
{
    use HasFactory;
    protected $fillable = ['nursery_id', 'child_id', 'reported_by', 'occurred_at', 'concern_type', 'concern_details', 'body_map', 'immediate_action', 'designated_lead', 'external_referral', 'status', 'follow_up_on', 'confidential'];
    protected $casts = ['occurred_at' => 'datetime', 'follow_up_on' => 'date', 'confidential' => 'boolean', 'body_map' => 'array'];
    public function nursery() { return $this->belongsTo(Nursery::class); }
    public function child() { return $this->belongsTo(Child::class); }
    public function reporter() { return $this->belongsTo(User::class, 'reported_by'); }
}
