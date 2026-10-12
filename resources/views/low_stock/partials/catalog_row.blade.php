@php
    $catalogId = (int) $catalogItem->id;
@endphp

<tr data-catalog-item-id="{{ $catalogId }}">
    <td class="fw-semibold" data-low-stock-catalog-name-cell>{{ $catalogItem->name }}</td>
    <td>{{ $catalogItem->category ?: 'Uncategorised' }}</td>
    <td>{{ $catalogItem->supplier ?: '—' }}</td>
    <td class="text-end">
        <button
            type="button"
            class="btn btn-link btn-sm text-decoration-none px-1"
            data-low-stock-catalog-edit
            data-item-id="{{ $catalogId }}"
            data-item-name="{{ $catalogItem->name }}"
            data-item-category="{{ $catalogItem->category }}"
            data-item-supplier="{{ $catalogItem->supplier }}"
            aria-label="Edit"
            title="Edit"
        >
            <i class="fa-regular fa-pen-to-square"></i>
        </button>
        <button
            type="button"
            class="btn btn-link btn-sm text-danger text-decoration-none px-1"
            data-low-stock-catalog-delete
            data-item-id="{{ $catalogId }}"
            data-item-name="{{ $catalogItem->name }}"
            aria-label="Delete"
            title="Delete"
        >
            <i class="fa-regular fa-trash-can"></i>
        </button>
    </td>
</tr>
