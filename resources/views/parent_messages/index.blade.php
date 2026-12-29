@extends('layouts.app')

@section('page_heading', __('Parent messages'))

@section('content')
<div class="container">
    <div class="section-card">
        <div class="section-header align-items-start">
            <div>
                <h2 class="section-title">{{ __('Parent messages') }}</h2>
                <p class="section-subtitle mb-0">{{ __('Messages from parents in the family area and app. Invite parents from each child\'s page (Edit child > Parent access).') }}</p>
            </div>
            @if ($children->isNotEmpty())
                <form method="GET" class="d-flex gap-2" onsubmit="if(this.child.value){window.location=this.child.value;} return false;">
                    <select name="child" class="form-select form-select-sm" aria-label="{{ __('Write to the parents of') }}">
                        <option value="">{{ __('Write to the parents of…') }}</option>
                        @foreach ($children as $option)
                            <option value="{{ route('parent-messages.show', $option->id) }}">{{ $option->name }}</option>
                        @endforeach
                    </select>
                    <button class="btn btn-sm btn-primary" type="submit">{{ __('Open') }}</button>
                </form>
            @endif
        </div>

        @forelse ($threads as $thread)
            <a class="d-flex align-items-center gap-3 border-bottom py-3 text-decoration-none text-reset" href="{{ route('parent-messages.show', $thread['child']) }}">
                <div class="flex-grow-1" style="min-width: 0">
                    <div class="fw-semibold">{{ $thread['child']->name }}</div>
                    <div class="small text-muted text-truncate">
                        {{ $thread['last']?->from_parent ? ($thread['last']->user?->name ?? __('Parent')) : __('Nursery') }}: {{ \Illuminate\Support\Str::limit($thread['last']?->body, 90) }}
                    </div>
                </div>
                <div class="text-end small text-muted text-nowrap">
                    {{ $thread['last']?->created_at?->format('d/m/Y H:i') }}
                    @if ($thread['unread'] > 0)
                        <div><span class="badge bg-danger">{{ trans_choice(':count new|:count new', $thread['unread'], ['count' => $thread['unread']]) }}</span></div>
                    @endif
                </div>
            </a>
        @empty
            <div class="placeholder-box">
                <p class="mb-1">{{ __('No messages yet.') }}</p>
                <span class="text-muted small">{{ __('When a parent writes from the family area, it shows here.') }}</span>
            </div>
        @endforelse
    </div>
</div>
@endsection
