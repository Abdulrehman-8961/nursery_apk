{{-- List of children: a mother / father / guardian mobile, flagged when it does not receive texts. --}}
@php $phone = data_get($child->parent_guardian_details ?? [], $who . '_mobile'); @endphp
<span>{{ $phone ?: '—' }}</span>
@if (filled($phone) && !$child->guardianReceivesTexts($who))
    <span class="badge bg-warning text-dark d-block mt-1"><i class="fa-solid fa-triangle-exclamation me-1"></i>Does not receive texts</span>
@endif
