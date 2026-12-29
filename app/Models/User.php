<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'nursery_id',
        'payment_link_id',
        'name',
        'email',
        'password',
        'role',
        'profile_image_path',
        'dbs_expiry_date',
        'training_certificate_expiry_date',
        'staff_profile_details',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'dbs_expiry_date' => 'date',
        'training_certificate_expiry_date' => 'date',
        'staff_profile_details' => 'array',
        // Section 8: two-step login. Secret and backup codes are encrypted with APP_KEY.
        'two_factor_secret' => 'encrypted',
        'two_factor_recovery_codes' => 'encrypted:array',
        'two_factor_confirmed_at' => 'datetime',
    ];

    /** Section 8: two-step login is on once the first authenticator code has been confirmed. */
    public function hasTwoFactorEnabled(): bool
    {
        return !empty($this->two_factor_secret) && $this->two_factor_confirmed_at !== null;
    }

    /** Section 7: names are capitalised when saved ("sara khan" -> "Sara Khan"). */
    public function setNameAttribute($value): void
    {
        $this->attributes['name'] = \App\Support\PersonName::tidy($value);
    }

    public function nursery()
    {
        return $this->belongsTo(Nursery::class);
    }

    public function ownedNursery()
    {
        return $this->hasOne(Nursery::class, 'user_id');
    }

    public function paymentLink()
    {
        return $this->belongsTo(PaymentLink::class);
    }

    public function rooms()
    {
        return $this->belongsToMany(Room::class)->withTimestamps();
    }

    /** For parent accounts: the children they can see in the family area. */
    public function parentChildren()
    {
        return $this->belongsToMany(Child::class, 'child_parent')->withTimestamps();
    }

    public function isParent(): bool
    {
        return ($this->role ?? null) === 'parent';
    }

    public function staffDocuments()
    {
        return $this->hasMany(StaffDocument::class, 'staff_id');
    }

    public function staffContract()
    {
        return $this->hasOne(StaffContract::class, 'staff_id');
    }

    public function staffReferences()
    {
        return $this->hasMany(StaffReference::class, 'staff_id');
    }

    public function deviceTokens()
    {
        return $this->hasMany(DeviceToken::class);
    }
}
