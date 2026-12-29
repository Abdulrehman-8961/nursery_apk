<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A parent's Direct Debit for one child's fees, through the nursery's GoCardless account.
 * status: pending (set-up started), then GoCardless's mandate status (pending_submission, submitted,
 * active, cancelled, failed, expired).
 */
class DirectDebitMandate extends Model
{
    protected $fillable = ['nursery_id', 'child_id', 'billing_request_id', 'mandate_id', 'status', 'account_name'];

    public function child()
    {
        return $this->belongsTo(Child::class);
    }

    public function isUsable(): bool
    {
        return $this->mandate_id && in_array($this->status, ['active', 'submitted', 'pending_submission'], true);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'active' => 'Active',
            'submitted', 'pending_submission' => 'Being set up',
            'pending' => 'Waiting for the parent',
            'cancelled' => 'Cancelled',
            'failed' => 'Failed',
            'expired' => 'Expired',
            default => ucfirst(str_replace('_', ' ', $this->status)),
        };
    }
}
