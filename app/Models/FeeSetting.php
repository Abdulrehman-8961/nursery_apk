<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A nursery's parent fee settings: session prices (pence), funded hour value, due days and its own Square account. */
class FeeSetting extends Model
{
    public const SESSIONS = [
        'full_day' => 'Full day',
        'morning' => 'Morning',
        'afternoon' => 'Afternoon',
    ];

    protected $fillable = [
        'nursery_id',
        'full_day_price', 'full_day_hours',
        'morning_price', 'morning_hours',
        'afternoon_price', 'afternoon_hours',
        'funded_hour_value', 'due_days', 'reminder_every_days', 'invoice_prefix', 'payment_instructions',
        'square_access_token', 'square_location_id', 'square_environment', 'square_webhook_signature_key',
        'gocardless_access_token', 'gocardless_environment', 'gocardless_webhook_secret', 'dd_auto_collect',
    ];

    protected $hidden = ['square_access_token', 'square_webhook_signature_key', 'gocardless_access_token', 'gocardless_webhook_secret'];

    protected $casts = [
        'full_day_price' => 'integer',
        'morning_price' => 'integer',
        'afternoon_price' => 'integer',
        'full_day_hours' => 'float',
        'morning_hours' => 'float',
        'afternoon_hours' => 'float',
        'funded_hour_value' => 'integer',
        'due_days' => 'integer',
        'reminder_every_days' => 'integer',
        'square_access_token' => 'encrypted',
        'square_webhook_signature_key' => 'encrypted',
        'gocardless_access_token' => 'encrypted',
        'gocardless_webhook_secret' => 'encrypted',
        'dd_auto_collect' => 'boolean',
    ];

    public static function forNursery(Nursery|int $nursery): self
    {
        $id = $nursery instanceof Nursery ? $nursery->id : $nursery;

        return self::firstOrNew(['nursery_id' => $id]);
    }

    public function nursery()
    {
        return $this->belongsTo(Nursery::class);
    }

    public function priceFor(string $session): int
    {
        return (int) ($this->{$session . '_price'} ?? 0);
    }

    public function hoursFor(string $session): float
    {
        return (float) ($this->{$session . '_hours'} ?? 0);
    }

    /** What one funded hour takes off the bill: the set value, or the full day price per hour. */
    public function fundedHourValue(): int
    {
        if ($this->funded_hour_value !== null) {
            return (int) $this->funded_hour_value;
        }
        $hours = $this->hoursFor('full_day');

        return $hours > 0 ? (int) round($this->priceFor('full_day') / $hours) : 0;
    }

    public function hasPrices(): bool
    {
        return $this->full_day_price > 0 || $this->morning_price > 0 || $this->afternoon_price > 0;
    }

    /** Direct Debit through the nursery's own GoCardless account. */
    public function directDebitReady(): bool
    {
        return filled($this->gocardless_access_token);
    }

    public function squareReady(): bool
    {
        return filled($this->square_access_token) && filled($this->square_location_id);
    }
}
