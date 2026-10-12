<div class="mb-3" data-evidence-children="{{ $field }}">
    <label class="form-label">Children</label>
    @if ($children->isEmpty())
        <div class="text-muted small">Add children before recording learning evidence.</div>
    @else
        <div class="border rounded-3 p-2" style="max-height: 180px; overflow-y: auto;">
            @foreach ($children as $child)
                <label class="form-check">
                    <input class="form-check-input" type="checkbox" name="{{ $field }}[]" value="{{ $child->id }}">
                    <span class="form-check-label">{{ $child->name }}@if ($child->room) <span class="text-muted small">· {{ $child->room->name }}</span>@endif</span>
                </label>
            @endforeach
        </div>
    @endif
</div>
