{{-- The staff file tabs: Profile, Certificates & documents, Contract and References. Each tab opens its own page.
     A staff member on their own file ("My Profile") gets the same tabs except the confidential references. --}}
@php
    $staffFileSelf = auth()->user()?->role === 'staff' && (int) auth()->id() === (int) $staff->id;
    $staffTabs = [
        'profile' => ['Profile', $staffFileSelf ? route('staff.my-profile') : route('staff.edit', $staff)],
        'documents' => ['Certificates & documents', route('staff.documents.index', $staff)],
        'contract' => ['Contract', route('staff.contract', $staff)],
    ];
    if (!$staffFileSelf) {
        $staffTabs['references'] = ['References', route('staff.references', $staff)];
    }
@endphp
<div class="staff-file-tabs mb-3">
    <div class="small text-muted mb-1">{{ $staffFileSelf ? 'My staff file' : 'Staff file' }}: <strong>{{ $staff->name }}</strong></div>
    <ul class="nav nav-tabs flex-nowrap staff-file-tabs-list">
        @foreach ($staffTabs as $key => [$label, $url])
            <li class="nav-item"><a class="nav-link text-nowrap{{ $active === $key ? ' active' : '' }}"{!! $active === $key ? ' aria-current="page"' : '' !!} href="{{ $url }}">{{ $label }}</a></li>
        @endforeach
    </ul>
</div>
