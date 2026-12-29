<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/** A planned shift on the staff rota (section 8). Times are the nursery's own clock time. */
class RotaShift extends Model
{
    protected $fillable = ['nursery_id', 'user_id', 'room_id', 'shift_date', 'start_time', 'end_time', 'break_minutes', 'note', 'created_by'];

    protected $casts = [
        'shift_date' => 'date',
        'break_minutes' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    /** Paid hours: end minus start, less the break. */
    public function hours(): float
    {
        $start = Carbon::createFromTimeString($this->start_time);
        $end = Carbon::createFromTimeString($this->end_time);
        $minutes = max(0, $start->diffInMinutes($end, false) - (int) $this->break_minutes);

        return round($minutes / 60, 2);
    }

    public function label(): string
    {
        return substr((string) $this->start_time, 0, 5) . '–' . substr((string) $this->end_time, 0, 5);
    }

    /** Whether the shift covers [time] (H:i). */
    public function covers(string $time): bool
    {
        return substr((string) $this->start_time, 0, 5) <= $time && substr((string) $this->end_time, 0, 5) > $time;
    }
}
