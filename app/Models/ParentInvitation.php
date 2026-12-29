<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** An emailed invitation for a parent to see one child in the family area (website and app). */
class ParentInvitation extends Model
{
    public const VALID_DAYS = 14;

    protected $fillable = ['nursery_id', 'child_id', 'email', 'token', 'invited_by', 'accepted_at', 'expires_at'];

    protected $casts = [
        'accepted_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (ParentInvitation $invitation) {
            $invitation->token ??= Str::random(48);
            $invitation->expires_at ??= now()->addDays(self::VALID_DAYS);
        });
    }

    public function child()
    {
        return $this->belongsTo(Child::class);
    }

    public function nursery()
    {
        return $this->belongsTo(Nursery::class);
    }

    public function isUsable(): bool
    {
        return !$this->accepted_at && $this->expires_at && $this->expires_at->isFuture();
    }

    public function url(): string
    {
        return route('family.invite.show', $this->token);
    }
}
