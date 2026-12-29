<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * A parent invoice for one child and one period. Money is in pence.
 * Status is stored as draft / sent / paid / void; "overdue" is a sent invoice past its due date with money owed.
 */
class Invoice extends Model
{
    public const METHODS = [
        'card' => 'Card (Square)',
        'direct_debit' => 'Direct Debit (GoCardless)',
        'cash' => 'Cash',
        'bank_transfer' => 'Bank transfer',
        'childcare_voucher' => 'Childcare voucher / Tax-Free Childcare',
        'other' => 'Other',
    ];

    protected $fillable = [
        'nursery_id', 'child_id', 'number', 'period_start', 'period_end', 'issue_date', 'due_date', 'status',
        'subtotal', 'funding', 'total', 'amount_paid', 'public_token', 'notes', 'created_by',
        'square_payment_link_id', 'square_order_id', 'square_payment_url', 'sent_at', 'last_reminder_at', 'reminder_count',
        'gocardless_payment_id', 'dd_status',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'issue_date' => 'date',
        'due_date' => 'date',
        'sent_at' => 'datetime',
        'last_reminder_at' => 'datetime',
        'subtotal' => 'integer',
        'funding' => 'integer',
        'total' => 'integer',
        'amount_paid' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (Invoice $invoice) {
            $invoice->public_token ??= Str::random(48);
        });
    }

    public function nursery()
    {
        return $this->belongsTo(Nursery::class);
    }

    public function child()
    {
        return $this->belongsTo(Child::class);
    }

    public function lines()
    {
        return $this->hasMany(InvoiceLine::class)->orderBy('sort')->orderBy('id');
    }

    public function payments()
    {
        return $this->hasMany(InvoicePayment::class)->orderBy('paid_at')->orderBy('id');
    }

    public function balance(): int
    {
        return max(0, $this->total - $this->amount_paid);
    }

    public function isOverdue(): bool
    {
        return $this->status === 'sent' && $this->balance() > 0 && $this->due_date && $this->due_date->lt(today());
    }

    /** draft, sent, overdue, paid or void: what the lists show. */
    public function displayStatus(): string
    {
        return $this->isOverdue() ? 'overdue' : $this->status;
    }

    public function statusBadge(): string
    {
        return match ($this->displayStatus()) {
            'paid' => 'bg-success',
            'sent' => 'bg-primary',
            'overdue' => 'bg-danger',
            'void' => 'bg-secondary',
            default => 'bg-warning text-dark',
        };
    }

    public function isEditable(): bool
    {
        return $this->status === 'draft';
    }

    public function scopeOverdue($query)
    {
        return $query->where('status', 'sent')->whereColumn('amount_paid', '<', 'total')->whereDate('due_date', '<', today());
    }

    public function publicUrl(): string
    {
        return route('parent-invoices.public', $this->public_token);
    }

    public function parentEmail(): ?string
    {
        $email = trim((string) ($this->child?->parent_email ?? ''));

        return $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
    }

    public static function money(int $pence): string
    {
        return ($pence < 0 ? '-' : '') . '£' . number_format(abs($pence) / 100, 2);
    }

    /** Totals from the lines, and paid when the payments cover the total. */
    public function recalculate(): self
    {
        $lines = $this->lines()->get();
        $this->subtotal = (int) $lines->where('kind', '!=', 'funding')->sum('amount');
        $this->funding = (int) -$lines->where('kind', 'funding')->sum('amount');
        $this->total = max(0, $this->subtotal - $this->funding);
        $this->amount_paid = (int) $this->payments()->sum('amount');

        if ($this->status !== 'void' && $this->status !== 'draft') {
            $this->status = $this->amount_paid >= $this->total ? 'paid' : 'sent';
        }
        $this->save();

        return $this;
    }
}
