<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FireDrill extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id', 'recorded_by', 'drill_date', 'drill_time', 'evacuation_seconds',
        'staff_count', 'child_count', 'assembly_point', 'all_children_accounted_for',
        'alarm_warning_given', 'exit_route_clear', 'assembly_point_reached', 'had_problems',
        'action_needed', 'completed_by_name', 'comments', 'details', 'outcome', 'next_due_on',
        'action_status', 'action_due_on', 'action_completed_at', 'action_completed_by',
    ];

    protected $casts = [
        'drill_date' => 'date',
        'next_due_on' => 'date',
        'all_children_accounted_for' => 'boolean',
        'alarm_warning_given' => 'boolean',
        'exit_route_clear' => 'boolean',
        'assembly_point_reached' => 'boolean',
        'had_problems' => 'boolean',
        'action_due_on' => 'date',
        'action_completed_at' => 'datetime',
    ];

    public function nursery() { return $this->belongsTo(Nursery::class); }
    public function recorder() { return $this->belongsTo(User::class, 'recorded_by'); }
    public function actionCompleter() { return $this->belongsTo(User::class, 'action_completed_by'); }
}
