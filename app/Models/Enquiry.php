<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A family's enquiry for a place (section 8): from the public enquiry form or entered by staff. */
class Enquiry extends Model
{
    public const STATUSES = [
        'new' => 'New',
        'contacted' => 'Contacted',
        'visit_booked' => 'Visit booked',
        'waiting' => 'Waiting list',
        'offered' => 'Place offered',
        'enrolled' => 'Enrolled',
        'lost' => 'Lost',
    ];

    public const SESSIONS = [
        'full_day' => 'Full days',
        'morning' => 'Mornings',
        'afternoon' => 'Afternoons',
    ];

    public const DAYS = ['mon' => 'Mon', 'tue' => 'Tue', 'wed' => 'Wed', 'thu' => 'Thu', 'fri' => 'Fri'];

    public const SOURCES = [
        'web_form' => 'Enquiry form',
        'staff' => 'Phone / in person',
        'referral' => 'Recommendation',
        'other' => 'Other',
    ];

    protected $fillable = [
        'nursery_id', 'child_name', 'child_date_of_birth', 'parent_name', 'parent_email', 'parent_phone',
        'preferred_start_date', 'room_id', 'session_type', 'days', 'funding', 'source', 'message', 'notes',
        'status', 'visit_at', 'lost_reason', 'child_id', 'created_by',
    ];

    protected $casts = [
        'child_date_of_birth' => 'date',
        'preferred_start_date' => 'date',
        'visit_at' => 'datetime',
        'days' => 'array',
    ];

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function child()
    {
        return $this->belongsTo(Child::class);
    }

    public function nursery()
    {
        return $this->belongsTo(Nursery::class);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function statusBadge(): string
    {
        return match ($this->status) {
            'new' => 'bg-primary',
            'contacted' => 'bg-info text-dark',
            'visit_booked' => 'bg-warning text-dark',
            'waiting' => 'bg-secondary',
            'offered' => 'bg-success',
            'enrolled' => 'bg-success',
            default => 'bg-light text-dark border',
        };
    }

    /** "Full days: Mon, Wed" */
    public function sessionsText(): string
    {
        $days = collect((array) $this->days)->map(fn ($d) => self::DAYS[$d] ?? $d)->implode(', ');

        return (self::SESSIONS[$this->session_type] ?? $this->session_type) . ($days !== '' ? ': ' . $days : '');
    }

    public function isOpen(): bool
    {
        return !in_array($this->status, ['enrolled', 'lost'], true);
    }
}
