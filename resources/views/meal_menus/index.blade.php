@extends('layouts.app')

@section('page_heading', 'Weekly Menu')

@push('styles')
    <style>
        .meal-menu-shell { max-width: 1500px; }
        .meal-menu-table th,
        .meal-menu-table td { vertical-align: top; }
        .meal-menu-table th:not(:first-child),
        .meal-menu-table td:not(:first-child) { min-width: 190px; }
        .meal-menu-table textarea { min-height: 92px; resize: vertical; }
        .meal-menu-day { white-space: nowrap; min-width: 125px; }
        .meal-menu-history td { vertical-align: middle; }
        @media print {
            .dashboard-sidebar,
            .dashboard-topbar,
            .meal-menu-actions,
            .meal-menu-history,
            .meal-menu-form-actions { display: none !important; }
            .dashboard-main { padding: 0 !important; }
            .meal-menu-shell { max-width: none; }
            .section-card { border: 0 !important; box-shadow: none !important; padding: 0 !important; }
            .meal-menu-table textarea { border: 0; padding: 0; min-height: 0; }
            .meal-menu-table { font-size: 11px; }
            .meal-menu-table th:not(:first-child),
            .meal-menu-table td:not(:first-child) { min-width: 0; }
        }
    </style>
@endpush

@section('content')
    @php
        $mealLabels = [
            'breakfast' => 'Breakfast',
            'morning_snack' => 'Morning snack',
            'lunch' => 'Lunch',
            'afternoon_snack' => 'Afternoon snack',
            'tea' => 'Tea',
        ];
    @endphp

    <div class="container meal-menu-shell">
        <div class="page-hero">
            <div>
                <span class="hero-tag">Nursery / Food planning</span>
                <h1 class="display-6 fw-bold mb-2">Weekly Menu</h1>
                <p class="text-muted mb-0">Plan the nursery meals for Monday to Friday and keep the menu ready for staff and parents.</p>
            </div>
            <div class="meal-menu-actions d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-outline-secondary" onclick="window.print()">Print menu</button>
            </div>
        </div>

        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">Please check the highlighted fields and try again.</div>
        @endif

        <div class="section-card mb-4">
            <div class="section-header">
                <div>
                    <h2 class="section-title">{{ $menu ? 'Edit weekly menu' : 'New weekly menu' }}</h2>
                    <p class="section-subtitle">Use one row for each day. Leave a meal blank when it is not served.</p>
                </div>
                <span class="badge bg-light text-dark border">Week starting {{ $weekStart->format('d M Y') }}</span>
            </div>

            <form method="POST" action="{{ route('meal-menus.save') }}">
                @csrf
                <div class="row g-3 mb-3">
                    <div class="col-md-8">
                        <label class="form-label" for="menu-title">Menu title</label>
                        <input id="menu-title" class="form-control @error('title') is-invalid @enderror" name="title"
                            value="{{ old('title', $menu?->title ?? 'Week 1 Menu') }}" required>
                        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="menu-week-start">Week starting</label>
                        <input id="menu-week-start" class="form-control @error('week_start') is-invalid @enderror" type="date"
                            name="week_start" value="{{ old('week_start', $weekStart->format('Y-m-d')) }}" required>
                        @error('week_start')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">The date will automatically use that week's Monday.</div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered align-middle meal-menu-table">
                        <thead class="table-light">
                            <tr>
                                <th>Day</th>
                                @foreach ($mealTypes as $mealType)
                                    <th>{{ $mealLabels[$mealType] }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($days as $day)
                                <tr>
                                    <th class="meal-menu-day">{{ $day }}</th>
                                    @foreach ($mealTypes as $mealType)
                                        <td>
                                            <textarea class="form-control" rows="3" name="meals[{{ $day }}][{{ $mealType }}]">{{ old("meals.$day.$mealType", data_get($menuDays->get($day), $mealType)) }}</textarea>
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    <label class="form-label" for="menu-notes">Comments or changes</label>
                    <textarea id="menu-notes" class="form-control" name="notes" rows="3" placeholder="Add allergy notes, substitutions, or changes...">{{ old('notes', $menu?->notes) }}</textarea>
                </div>

                <div class="meal-menu-form-actions d-flex flex-wrap gap-2 mt-3">
                    <button class="btn btn-primary" type="submit">Save weekly menu</button>
                    <a class="btn btn-outline-secondary" href="{{ route('meal-menus.index') }}">Start new week</a>
                </div>
            </form>
        </div>

        <div class="section-card meal-menu-history">
            <div class="section-header">
                <div>
                    <h2 class="section-title">Saved menus</h2>
                    <p class="section-subtitle">Open an earlier menu to review or update it.</p>
                </div>
            </div>

            @if ($menus->isEmpty())
                <div class="placeholder-box">No weekly menus saved yet.</div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Week starting</th>
                                <th>Updated</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($menus as $savedMenu)
                                <tr>
                                    <td class="fw-semibold">{{ $savedMenu->title }}</td>
                                    <td>{{ optional($savedMenu->week_start)->format('d M Y') }}</td>
                                    <td>{{ optional($savedMenu->updated_at)->format('d M Y') }}</td>
                                    <td class="text-end">
                                        <div class="d-flex justify-content-end flex-wrap gap-2">
                                            <a class="btn btn-outline-primary btn-sm" href="{{ route('meal-menus.index', ['week_start' => optional($savedMenu->week_start)->toDateString()]) }}">Open</a>
                                            <form method="POST" action="{{ route('meal-menus.destroy', $savedMenu) }}" onsubmit="return confirm('Remove this weekly menu?')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn-outline-danger btn-sm" type="submit">Remove</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
