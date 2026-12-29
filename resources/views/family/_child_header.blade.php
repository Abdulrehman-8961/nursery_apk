{{-- The child's photo, name and room at the top of each family page. --}}
<div class="fam-card fam-child">
    @php($photo = $child->photo_path ? \App\Support\Uploads::url($child->photo_path) : null)
    @if ($photo)
        <img class="fam-avatar" src="{{ $photo }}" alt="">
    @else
        <span class="fam-avatar" aria-hidden="true">{{ $child->initials ?? mb_substr($child->name, 0, 1) }}</span>
    @endif
    <div class="min-w-0">
        <div class="fw-bold fs-5 text-truncate">{{ $child->name }}</div>
        <div class="text-muted small">{{ $child->room?->name }}</div>
    </div>
    {{ $slot ?? '' }}
</div>
