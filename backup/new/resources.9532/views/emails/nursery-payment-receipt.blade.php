@component('mail::message')
@slot('header')
@component('mail::header', ['url' => config('app.url')])
@if (!empty($nursery?->logo_path))
<img src="{{ asset('public/' . $nursery->logo_path) }}" alt="Nursery logo" style="max-height:44px; max-width:180px; object-fit:contain; display:block; margin: 0 auto;">
@else
{{ config('app.name') }}
@endif
@endcomponent
@endslot
# Payment received

Hi {{ $nursery->name }},

We received your nursery subscription payment. Here are the details:

@component('mail::panel')
Amount: {{ $details['amount_formatted'] ?? '50.00 GBP' }}  
Date: {{ optional($details['paid_at'] ?? null)->format('M d, Y h:i A') ?? now()->format('M d, Y h:i A') }}  
Card: {{ $details['card_label'] ?? 'Card on file' }}  
Transaction ID: {{ $details['transaction_id'] ?? $details['payment_intent_id'] ?? 'N/A' }}
@endcomponent

If you have any questions, reply to this email and we will help.

Thanks,  
{{ config('app.name') }}
@endcomponent
