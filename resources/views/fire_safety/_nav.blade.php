<div class="d-flex flex-wrap gap-2 mb-4">
    <a class="btn btn-sm {{ request()->routeIs('fire-safety.drills.index', 'fire-safety.drills.show') ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('fire-safety.drills.index') }}">Drill log</a>
    <a class="btn btn-sm {{ request()->routeIs('fire-safety.drills.create') ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('fire-safety.drills.create') }}">New fire drill</a>
    <a class="btn btn-sm {{ request()->routeIs('fire-safety.plan*') ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('fire-safety.plan') }}">Fire plan</a>
    <a class="btn btn-sm {{ request()->routeIs('fire-safety.maps.*') ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('fire-safety.maps.index') }}">Evacuation map</a>
    <a class="btn btn-sm {{ request()->routeIs('fire-safety.risk-assessments.*') ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('fire-safety.risk-assessments.index') }}">Fire risk assessments</a>
</div>
