<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Nursery extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'operation',
        'address',
        'country',
        'state',
        'city',
        'postal_code',
        'phone',
        'timezone',
        'logo_path',
        'opening_days',
        'opening_times',
        'billing_enabled',
        'billing_monthly_amount',
        'billing_currency',
        'payment_gateway',
        'gateway_customer_id',
        'gateway_payment_method_id',
        'gateway_subscription_id',
        'gateway_status',
        'current_period_start',
        'current_period_end',
        'past_due_since',
        'locked_at',
        'last_gateway_payment_id',
        'last_gateway_transaction_id',
        'last_payment_amount',
        'last_payment_currency',
        'last_payment_method_last4',
        'last_payment_method_brand',
        'last_payment_at',
        'due_notice_sent_at',
        'disabled_at',
        'disabled_reason',
    ];

    protected $casts = [
        'opening_days' => 'array',
        'opening_times' => 'array',
        'billing_enabled' => 'boolean',
        'current_period_start' => 'datetime',
        'current_period_end' => 'datetime',
        'past_due_since' => 'datetime',
        'locked_at' => 'datetime',
        'last_payment_at' => 'datetime',
        'due_notice_sent_at' => 'datetime',
        'disabled_at' => 'datetime',
    ];

    public function owner()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function rooms()
    {
        return $this->hasMany(Room::class);
    }

    public function staffMembers()
    {
        return $this->hasMany(User::class);
    }

    public function children()
    {
        return $this->hasMany(Child::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function subscriptionGraceEndsAt()
    {
        if (!$this->current_period_end) {
            return null;
        }

        return $this->current_period_end->copy()->addDays(7);
    }

    public function isSubscriptionActive()
    {
        if (!$this->current_period_end || !$this->gateway_status) {
            return false;
        }

        if ($this->gateway_status === 'active') {
            return now()->lte($this->current_period_end);
        }

        if ($this->gateway_status === 'past_due') {
            $graceEndsAt = $this->subscriptionGraceEndsAt();
            return $graceEndsAt ? now()->lte($graceEndsAt) : false;
        }

        return false;
    }

    public function isSubscriptionLocked()
    {
        if ($this->locked_at) {
            return true;
        }

        $graceEndsAt = $this->subscriptionGraceEndsAt();
        if ($graceEndsAt && now()->gt($graceEndsAt)) {
            return true;
        }

        return in_array($this->gateway_status, ['unpaid', 'canceled', 'cancelled', 'failed', 'incomplete_expired'], true);
    }
}
