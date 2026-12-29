@extends('layouts.app')

@section('page_heading', 'Rooms')

@section('content')
<div class="container">
    <div class="page-hero">
        <div class="page-hero-main">
            <span class="hero-tag">Rooms</span>
            <h1 class="page-title">Rooms</h1>
            <p class="page-subtitle">Create the rooms or classes that children belong to.</p>
        </div>
    </div>

    <div class="onboarding-shell p-4 p-lg-5">
            @if (session('status'))
                <div class="alert alert-success">{{ session('status') }}</div>
            @endif
            @error('room')
                <div class="alert alert-danger">{{ $message }}</div>
            @enderror

            <div class="row g-4">
                <div class="col-12">
                        <div class="section-header">
                            <div>
                                <h2 class="section-title">Basic info</h2>
                                <p class="section-subtitle">Set the room details used on registers and reports.</p>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('rooms.store') }}" data-room-form>
                            @csrf
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Name of room</label>
                                    <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" required minlength="2" maxlength="60" placeholder="e.g. Baby Room">
                                    @error('name')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Add capacity</label>
                                    <div class="input-group">
                                        <input type="number" name="capacity" class="form-control @error('capacity') is-invalid @enderror" value="{{ old('capacity') }}" min="1">
                                        <span class="input-group-text">children</span>
                                        @error('capacity')
                                            <span class="invalid-feedback">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Short description</label>
                                    <input type="text" name="short_description" class="form-control @error('short_description') is-invalid @enderror" value="{{ old('short_description') }}">
                                    @error('short_description')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                                <div class="col-12">
                                    <input type="hidden" name="is_visible" value="0">
                                    <label class="form-check"><input class="form-check-input" type="checkbox" name="is_visible" value="1" @checked(old('is_visible', true))><span class="form-check-label">Visible across nursery records and selectors</span></label>
                                </div>
                            </div>
                </div>

                <div class="col-12">
                    <div class="d-flex flex-column flex-sm-row gap-2 align-items-start">
                        <button class="btn btn-primary btn-lg" type="submit">Add room</button>
                        <a class="btn btn-outline-secondary btn-lg" href="{{ route('home') }}">Finish setup</a>
                    </div>
                    </form>
                </div>
            </div>

            <div class="mt-4">
                <div class="section-header">
                    <div>
                        <h2 class="section-title">Current rooms</h2>
                        <p class="section-subtitle">You can edit these later.</p>
                    </div>
                </div>
                @if ($nursery->rooms->isEmpty())
                    <div class="placeholder-box" id="roomEmpty">
                        <p class="mb-2">No rooms added yet.</p>
                        <span class="text-muted small">Create your first room to get started.</span>
                    </div>
                @else
                    <div class="room-list" id="roomList" data-room-edit-base="{{ url('/rooms') }}" data-child-create-base="{{ route('children.create') }}" data-can-delete="{{ auth()->user()?->role === 'nursery' ? '1' : '0' }}">
                        @foreach ($nursery->rooms as $room)
                            <div class="room-item">
                                <div>
                                    <strong>{{ $room->name }}</strong>
                                    <span>{{ $room->short_description ?: 'No description yet' }} &middot; {{ $room->is_visible ? 'Visible' : 'Hidden' }}</span>
                                </div>
                                <div class="room-actions">
                                    <span class="room-capacity">{{ $room->capacity ? $room->capacity . ' children' : 'Capacity open' }}</span>
                                    <a class="room-edit" href="{{ route('rooms.edit', $room) }}">Edit</a>
                                    <button class="room-add-child" type="button" data-room-id="{{ $room->id }}">Add child</button>
                                    @if (auth()->user()?->role === 'nursery')
                                        {{-- Deleting is blocked while children are in the room. --}}
                                        @if ($room->children_count > 0)
                                            <button class="room-delete" type="button" disabled
                                                title="Move the {{ $room->children_count }} {{ \Illuminate\Support\Str::plural('child', $room->children_count) }} to another room first">Delete</button>
                                        @else
                                            <form method="POST" action="{{ route('rooms.destroy', $room) }}" class="d-inline"
                                                onsubmit="return confirm('Delete {{ addslashes($room->name) }}? This cannot be undone.');">
                                                @csrf
                                                @method('DELETE')
                                                <button class="room-delete" type="submit">Delete</button>
                                            </form>
                                        @endif
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
    </div>

    <script>
                document.addEventListener('DOMContentLoaded', () => {
                    const form = document.querySelector('[data-room-form]');
                    if (!form) {
                        return;
                    }

                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                    let roomList = document.getElementById('roomList');
                    const roomEmpty = document.getElementById('roomEmpty');
                    const toastStack = document.querySelector('.toast-stack');

                    const showToast = (message, variant = 'success') => {
                        if (!toastStack) {
                            return;
                        }
                        const toast = document.createElement('div');
                        toast.className = `toast-card toast-${variant}`;
                        toast.innerHTML = `
                            <div class="toast-body">
                                <span>${message}</span>
                                <button type="button" class="toast-close" aria-label="Close">x</button>
                            </div>
                        `;
                        toastStack.appendChild(toast);
                        const closeButton = toast.querySelector('.toast-close');
                        if (closeButton) {
                            closeButton.addEventListener('click', () => toast.remove());
                        }
                        setTimeout(() => {
                            toast.classList.add('toast-hide');
                            setTimeout(() => toast.remove(), 300);
                        }, 3500);
                    };

                    const clearErrors = () => {
                        form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
                        form.querySelectorAll('.invalid-feedback').forEach((el) => {
                            if (el.dataset.dynamic === 'true') {
                                el.remove();
                            }
                        });
                    };

                    const showErrors = (errors) => {
                        Object.keys(errors).forEach((field) => {
                            const message = errors[field]?.[0];
                            const input = form.querySelector(`[name="${field}"]`);
                            if (!input || !message) {
                                return;
                            }
                            input.classList.add('is-invalid');
                            const feedback = document.createElement('span');
                            feedback.className = 'invalid-feedback';
                            feedback.dataset.dynamic = 'true';
                            feedback.textContent = message;
                            input.parentElement.appendChild(feedback);
                        });
                    };

                    const roomItemHtml = (room) => {
                        const description = room.short_description ? room.short_description : 'No description yet';
                        const capacity = room.capacity ? `${room.capacity} children` : 'Capacity open';
                        const visibility = room.is_visible ? 'Visible' : 'Hidden';
                        const editBase = roomList?.dataset.roomEditBase || '{{ url('/rooms') }}';
                        const childBase = roomList?.dataset.childCreateBase || '{{ route('children.create') }}';
                        return `
                            <div class="room-item">
                                <div>
                                    <strong>${room.name}</strong>
                                    <span>${description} &middot; ${visibility}</span>
                                </div>
                                <div class="room-actions">
                                    <span class="room-capacity">${capacity}</span>
                                    <a class="room-edit" href="${editBase}/${room.id}/edit">Edit</a>
                                    <button class="room-add-child" type="button" data-room-id="${room.id}">Add child</button>
                                    ${roomList?.dataset.canDelete === '1' ? `
                                    <form method="POST" action="${editBase}/${room.id}" class="d-inline"
                                        onsubmit="return confirm('Delete this room? This cannot be undone.');">
                                        <input type="hidden" name="_token" value="${token}">
                                        <input type="hidden" name="_method" value="DELETE">
                                        <button class="room-delete" type="submit">Delete</button>
                                    </form>` : ''}
                                </div>
                            </div>
                        `;
                    };

                    const handleRoomListClicks = (event) => {
                        const target = event.target.closest('.room-add-child');
                        if (!target || !roomList) {
                            return;
                        }
                        const roomId = target.dataset.roomId;
                        if (!roomId) {
                            return;
                        }
                        const childBase = roomList.dataset.childCreateBase || '{{ route('children.create') }}';
                        window.location.href = `${childBase}?room_id=${roomId}`;
                    };

                    if (roomList) {
                        roomList.addEventListener('click', handleRoomListClicks);
                    }

                    form.addEventListener('submit', async (event) => {
                        event.preventDefault();
                        clearErrors();

                        const formData = new FormData(form);
                        try {
                            const response = await fetch(form.action, {
                                method: 'POST',
                                headers: {
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': token,
                                },
                                body: formData,
                            });

                            if (response.status === 422) {
                                const data = await response.json();
                                showErrors(data.errors || {});
                                showToast('Please fix the highlighted fields.', 'error');
                                return;
                            }

                            if (!response.ok) {
                                showToast('Room could not be saved. Try again.', 'error');
                                return;
                            }

                            const data = await response.json();
                            if (roomEmpty) {
                                roomEmpty.remove();
                            }
                            if (!roomList) {
                                const list = document.createElement('div');
                                list.className = 'room-list';
                                list.id = 'roomList';
                                list.dataset.roomEditBase = '{{ url('/rooms') }}';
                                list.dataset.childCreateBase = '{{ route('children.create') }}';
                                list.dataset.canDelete = '{{ auth()->user()?->role === 'nursery' ? '1' : '0' }}';
                                document.querySelector('.section-card.mt-4')?.appendChild(list);
                                roomList = list;
                                list.insertAdjacentHTML('beforeend', roomItemHtml(data.room));
                            } else {
                                roomList.insertAdjacentHTML('beforeend', roomItemHtml(data.room));
                            }

                            form.reset();
                            showToast(data.message || 'Room added successfully.', 'success');
                        } catch (error) {
                            showToast('Network error. Please try again.', 'error');
                        }
                    });

                });
            </script>
</div>
@endsection
