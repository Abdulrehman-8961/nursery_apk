@component('mail::message')
# {{ $reminder ? 'Invoice overdue' : 'New invoice' }}

Dear {{ $invoice->child?->parent_name ?: 'parent' }},

@if ($reminder)
Invoice **{{ $invoice->number }}** for {{ $invoice->child?->name }} was due on {{ $invoice->due_date->format('d/m/Y') }}. The amount still to pay is **{{ \App\Models\Invoice::money($invoice->balance()) }}**.
@else
Here is invoice **{{ $invoice->number }}** for {{ $invoice->child?->name }}, for {{ $invoice->period_start->format('d/m/Y') }} to {{ $invoice->period_end->format('d/m/Y') }}.

**Amount to pay: {{ \App\Models\Invoice::money($invoice->balance()) }}**, due by {{ $invoice->due_date->format('d/m/Y') }}.
@endif

@component('mail::button', ['url' => $invoice->publicUrl()])
View and pay invoice
@endcomponent

If you have already paid, thank you, and please ignore this email.

{{ $nurseryName }}
@endcomponent
