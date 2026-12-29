<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A child marked absent for a day, with a reason ("Mark remaining children absent"). */
class ChildAbsence extends Model
{
    public const REASONS = [
        'sick' => 'Sick',
        'holiday' => 'Holiday',
        'appointment' => 'Appointment',
        'other' => 'Other',
    ];

    protected $fillable = ['nursery_id', 'child_id', 'absence_date', 'reason', 'note', 'recorded_by_user_id'];

    protected $casts = ['absence_date' => 'date'];

    public function child()
    {
        return $this->belongsTo(Child::class);
    }

    public function reasonLabel(): string
    {
        return self::REASONS[$this->reason] ?? ucfirst((string) $this->reason);
    }
}
