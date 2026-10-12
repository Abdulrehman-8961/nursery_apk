@php
    $id = (int) $item->id;
@endphp

<tr data-item-id="{{ $id }}" draggable="true">
    <td class="text-muted" style="cursor: grab;" title="Drag to reorder">::</td>
    <td>{{ $item->item }}</td>
    <td>
        @if (!is_null($item->quantity))
            <span class="badge text-bg-light">{{ $item->quantity }}</span>
        @else
            <span class="text-muted">—</span>
        @endif
    </td>
    <td class="text-end">
        <button type="button" class="btn btn-link btn-sm text-danger text-decoration-none" data-low-stock-delete data-item-id="{{ $id }}" aria-label="Delete" title="Delete">
            <i class="fa-regular fa-trash-can"></i>
        </button>
    </td>
</tr>
