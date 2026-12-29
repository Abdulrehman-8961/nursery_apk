{{-- "Receives text messages" Yes/No for one contact; No shows a warning so the contact gets printed copies instead. --}}
@php $receives = (bool) $checked; @endphp
<input type="hidden" name="{{ $name }}" value="0">
<div class="form-check mt-2 text-message-toggle">
    <input class="form-check-input" type="checkbox" id="{{ $id }}" name="{{ $name }}" value="1" @checked($receives)>
    <label class="form-check-label" for="{{ $id }}">{{ $label ?? 'This contact receives text messages' }}</label>
    <span class="badge bg-warning text-dark ms-1 text-message-flag {{ $receives ? 'd-none' : '' }}">
        <i class="fa-solid fa-triangle-exclamation me-1"></i>No texts - print instead
    </span>
</div>
@once
    <script>
        document.addEventListener('change', (event) => {
            const box = event.target.closest('.text-message-toggle input[type="checkbox"]');
            if (box) box.closest('.text-message-toggle').querySelector('.text-message-flag').classList.toggle('d-none', box.checked);
        });
    </script>
@endonce
