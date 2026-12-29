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
        'trial_available',
        'trial_ends_at',
        'trial_canceled_at',
        'billing_paused_at',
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
        'trial_available' => 'boolean',
        'trial_ends_at' => 'datetime',
        'trial_canceled_at' => 'datetime',
        'billing_paused_at' => 'datetime',
        'current_period_start' => 'datetime',
        'current_period_end' => 'datetime',
        'past_due_since' => 'datetime',
        'locked_at' => 'datetime',
        'last_payment_at' => 'datetime',
        'due_notice_sent_at' => 'datetime',
        'disabled_at' => 'datetime',
    ];

    protected static function booted()
    {
        // Every nursery created from now on has billing on (50.00 a month unless the Super Admin
        // or a payment link sets another amount) and one month free trial (card saved, charged after).
        static::creating(function (Nursery $nursery) {
            if (!array_key_exists('billing_enabled', $nursery->getAttributes())) {
                $nursery->billing_enabled = true;
                $nursery->billing_monthly_amount ??= 5000;
                $nursery->billing_currency ??= strtolower((string) config('services.square.currency', 'GBP'));
            }

            if (!array_key_exists('trial_available', $nursery->getAttributes())
                && \Illuminate\Support\Facades\Schema::hasColumn('nurseries', 'trial_available')) {
                $nursery->trial_available = true;
            }
        });

        // Spam sign-ups (client fix list 6): email the Super Admin about every new nursery,
        // from the website or the app. Sent after the sign-up is saved; a mail problem never
        // stops the sign-up.
        static::created(function (Nursery $nursery) {
            \Illuminate\Support\Facades\DB::afterCommit(function () use ($nursery) {
                try {
                    $to = User::where('role', 'super_admin')->pluck('email')->filter()->all();
                    if ($to === [] || app()->runningInConsole()) {
                        return;
                    }
                    \Illuminate\Support\Facades\Mail::to($to)->send(
                        new \App\Mail\NewNurserySignupMail($nursery, User::find($nursery->user_id))
                    );
                } catch (\Throwable $e) {
                    report($e);
                }
            });
        });
    }

    public function canStartTrial(): bool
    {
        return (bool) $this->trial_available
            && !$this->trial_ends_at
            && !$this->last_payment_at
            && !in_array($this->gateway_status, ['active', 'past_due'], true);
    }

    public function isOnTrial(): bool
    {
        return $this->gateway_status === 'trialing'
            && $this->trial_ends_at
            && now()->lte($this->trial_ends_at);
    }

    public function isTrialCanceled(): bool
    {
        return $this->gateway_status === 'trial_canceled';
    }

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

        // A cancelled trial has no saved card, so there is no grace period after it ends.
        if ($this->gateway_status === 'trial_canceled') {
            return $this->current_period_end->copy();
        }

        return $this->current_period_end->copy()->addDays(7);
    }

    /** Super Admin paused charging: no payments are taken and the nursery keeps working. */
    public function isBillingPaused(): bool
    {
        return (bool) $this->billing_paused_at;
    }

    public function isSubscriptionActive()
    {
        if ($this->isBillingPaused()) {
            return true;
        }

        if (!$this->current_period_end || !$this->gateway_status) {
            return false;
        }

        // A trial (or a cancelled trial) keeps access until the trial end date.
        if (in_array($this->gateway_status, ['active', 'trialing', 'trial_canceled'], true)) {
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
        if ($this->isBillingPaused()) {
            return false;
        }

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
