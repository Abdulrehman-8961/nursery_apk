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
    ];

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
