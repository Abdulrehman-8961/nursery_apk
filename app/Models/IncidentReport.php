<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IncidentReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'room_id',
        'user_id',
        'recorded_at',
        'record_type',
        'duration_minutes',
        'title',
        'notes',
        'place_occurred',
        'how_occurred',
        'injury_description',
        'form_actions_taken',
        'witness_signature',
        'parents_notified_at',
        'parent_signature',
        'practitioner_signature',
        'body_front_notes',
        'body_back_notes',
        'form_status',
        'status',
        'closed_at',
        'closed_by',
        'staff_only',
        'private_notes',
        'image_paths',
    ];

    protected $casts = [
        'recorded_at' => 'datetime',
        'parents_notified_at' => 'datetime',
        'closed_at' => 'datetime',
        'duration_minutes' => 'integer',
        'staff_only' => 'boolean',
        'image_paths' => 'array',
    ];

    public function children()
    {
        return $this->belongsToMany(Child::class, 'incident_report_child');
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function closedBy()
    {
        return $this->belongsTo(User::class, 'closed_by');
    }
}
