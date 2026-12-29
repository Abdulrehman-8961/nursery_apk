@extends('layouts.app')

@section('page_heading', 'Message Details')

@section('content')
<div class="section-card">
    <div class="section-header">
        <div>
            <h2 class="section-title">{{ $message->room?->name ?? 'All rooms' }}</h2>
        </div>
    </div>
    <div class="mb-3">
        <strong>Children:</strong>
        {{ $message->children->pluck('name')->implode(', ') ?: 'None' }}
    </div>
    <div class="mb-4">
        <strong>Message:</strong>
        <div class="message-body">
            <span class="message-body-text">{{ $message->body }}</span>
            <button type="button" class="btn btn-link p-0 message-edit-trigger" aria-label="Edit message">
                <i class="fa-solid fa-pen" aria-hidden="true"></i>
            </button>
        </div>
        <form method="POST" action="{{ route('messages.update', $message) }}" class="message-edit-form d-none" data-message-edit-form>
            @csrf
            @method('PUT')
            <div class="message-edit-row">
                <textarea name="message_body" class="form-control" rows="3" required>{{ $message->body }}</textarea>
                <button type="submit" class="btn btn-primary message-edit-save" aria-label="Save message">
                    <i class="fa-solid fa-check" aria-hidden="true"></i>
                </button>
            </div>
        </form>
    </div>

    @if (!empty($message->image_paths))
        <div class="mb-4">
            <strong>Attachments</strong>
            <div class="message-attachment-grid mt-2">
                @foreach ($message->image_paths as $path)
                    <a class="message-attachment-link" href="{{ \App\Support\Uploads::url($path) }}" data-lightbox="message-attachments">
                        <img src="{{ \App\Support\Uploads::url($path) }}" alt="Message attachment">
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <div class="message-card-footer">
        <span>Posted by {{ $message->user?->name ?? 'Unknown' }}</span>
        <span>{{ optional($message->created_at)->format('l, d F, Y g:i A') }}</span>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const editTrigger = document.querySelector('.message-edit-trigger');
        const bodyText = document.querySelector('.message-body-text');
        const editForm = document.querySelector('.message-edit-form');
        if (editTrigger && bodyText && editForm) {
            editTrigger.addEventListener('click', () => {
                bodyText.classList.add('d-none');
                editTrigger.classList.add('d-none');
                editForm.classList.remove('d-none');
                const textarea = editForm.querySelector('textarea');
                if (textarea) {
                    textarea.focus();
                }
            });
        }

        if (editForm) {
            editForm.addEventListener('submit', async (event) => {
                event.preventDefault();
                const formData = new FormData(editForm);
                try {
                    const response = await fetch(editForm.action, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                            'Accept': 'application/json',
                        },
                        body: formData,
                    });
                    if (!response.ok) {
                        return;
                    }
                    const data = await response.json();
                    if (bodyText && data.body !== undefined) {
                        bodyText.textContent = data.body;
                    }
                    bodyText.classList.remove('d-none');
                    editTrigger.classList.remove('d-none');
                    editForm.classList.add('d-none');
                } catch (error) {
                    // No-op: keep form open if request fails.
                }
            });
        }
    });
</script>
@endsection



