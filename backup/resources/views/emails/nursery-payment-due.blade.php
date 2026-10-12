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
# Payment due

Hi {{ $nursery->name }},

Your monthly subscription payment is now due.

@component('mail::panel')
Due date: {{ $dueDate->format('M d, Y') }}  
Grace period ends: {{ $graceEnds->format('M d, Y') }}
@endcomponent

Please make a payment in your dashboard to avoid a pause in access.

Thanks,  
{{ config('app.name') }}
@endcomponent
