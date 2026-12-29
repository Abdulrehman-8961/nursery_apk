<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HomeCustomization extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'room_id',
        'user_id',
        'enabled_actions',
        'action_order',
    ];

    protected $casts = [
        'enabled_actions' => 'array',
        'action_order' => 'array',
    ];

    /**
     * The quick actions a user has switched on for a room, or null when nothing is saved
     * (every action shows). A room without its own setting uses the user's "All rooms"
     * setting (room_id null). An empty list means every action was switched off.
     */
    public static function enabledActionsFor(int $nurseryId, int $userId, ?int $roomId): ?array
    {
        $row = static::settingFor($nurseryId, $userId, $roomId);

        return $row && is_array($row->enabled_actions) ? array_values($row->enabled_actions) : null;
    }

    /** The saved row that applies to a room: the room's own, else the "All rooms" one. */
    public static function settingFor(int $nurseryId, int $userId, ?int $roomId): ?self
    {
        $rows = static::where('nursery_id', $nurseryId)
            ->where('user_id', $userId)
            ->where(function ($query) use ($roomId) {
                $query->whereNull('room_id');
                if ($roomId) {
                    $query->orWhere('room_id', $roomId);
                }
            })
            ->get();

        return ($roomId ? $rows->firstWhere('room_id', $roomId) : null)
            ?? $rows->first(fn (self $row) => $row->room_id === null);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

