@extends('layouts.app')

@section('page_heading', 'Menu Template')

@push('styles')
    <style>
        .meal-menu-shell { max-width: 1500px; }
        .template-days { display: flex; flex-wrap: wrap; gap: 8px; }
        .template-days .btn { min-width: 108px; }
        .template-columns { display: grid; gap: 8px; max-width: 560px; }
        .template-column { display: flex; gap: 8px; align-items: center; }
        .template-column .handle { width: 26px; text-align: center; color: var(--nursery-muted); font-weight: 700; }
        .meal-menu-table th, .meal-menu-table td { vertical-align: top; }
        .meal-menu-table th:not(:first-child), .meal-menu-table td:not(:first-child) { min-width: 180px; }
        .meal-menu-table textarea { min-height: 84px; resize: vertical; }
        .meal-menu-day { white-space: nowrap; min-width: 120px; }
    </style>
@endpush

@section('content')
    @php
        $exists = $template->exists;
        $layout = old('layout', $grid['layout']);
        $cells = old('meals', $grid['cells']);
    @endphp

    <div class="container meal-menu-shell">
        <div class="page-hero">
            <div>
                <span class="hero-tag">Weekly Menu / Menu templates</span>
                <h1 class="display-6 fw-bold mb-2">{{ $exists ? 'Edit menu template' : 'New menu template' }}</h1>
                <p class="text-muted mb-0">Choose the days and meal columns, fill in the food, and reuse this chart for any week.</p>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2 mb-3">
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('meal-menus.index') }}#menu-templates"><i class="fa-solid fa-arrow-left me-1"></i>Back to Weekly Menu</a>
            @if ($exists)
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('meal-menus.templates.pdf', $template) }}"><i class="fa-solid fa-print me-1"></i>Print template</a>
            @endif
        </div>

        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif

        <form method="POST" id="template-form" action="{{ $exists ? route('meal-menus.templates.update', $template) : route('meal-menus.templates.store') }}">
            @csrf
            @if ($exists)
                @method('PUT')
            @endif

            <div class="section-card mb-4">
                <div class="section-header">
                    <div>
                        <h2 class="section-title">Chart layout</h2>
                        <p class="section-subtitle">Pick the days and name the meal columns. Rename "Tea" to "Dinner", add "Supper", or remove what you do not serve.</p>
                    </div>
                </div>

                <div class="mb-3" style="max-width: 560px;">
                    <label class="form-label fw-semibold" for="template-name">Template name *</label>
                    <input id="template-name" class="form-control @error('name') is-invalid @enderror" name="name" required
                        value="{{ old('name', $template->name) }}" placeholder="e.g. Summer menu, Winter menu, Week A">
                </div>

                <label class="form-label fw-semibold">Days</label>
                <div class="template-days mb-3" id="template-days">
                    @foreach (\App\Support\MenuLayout::WEEK_DAYS as $day)
                        <input type="checkbox" class="btn-check" name="layout[days][]" value="{{ $day }}" id="day-{{ $day }}"
                            @checked(in_array($day, $layout['days'] ?? [], true))>
                        <label class="btn btn-outline-primary btn-sm" for="day-{{ $day }}">{{ $day }}</label>
                    @endforeach
                </div>

                <label class="form-label fw-semibold">Meal columns</label>
                <div class="template-columns" id="template-columns"></div>
                <button type="button" class="btn btn-outline-primary btn-sm mt-2" id="add-column"><i class="fa-solid fa-plus me-1"></i>Add meal column</button>
                <div class="form-text">Up to {{ \App\Support\MenuLayout::MAX_MEALS }} columns.</div>
            </div>

            <div class="section-card mb-4">
                <div class="section-header">
                    <div>
                        <h2 class="section-title">Menu</h2>
                        <p class="section-subtitle">Fill in the food for each day. Leave a meal blank when it is not served.</p>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered align-middle meal-menu-table" id="template-grid"></table>
                </div>

                <div class="mt-3">
                    <label class="form-label" for="template-notes">Comments or changes</label>
                    <textarea id="template-notes" class="form-control" name="notes" rows="3" placeholder="Add allergy notes, substitutions, or changes...">{{ old('notes', $template->notes) }}</textarea>
                </div>

                <div class="d-flex flex-wrap gap-2 mt-3">
                    <button class="btn btn-primary" type="submit">Save template</button>
                    <a class="btn btn-outline-secondary" href="{{ route('meal-menus.index') }}#menu-templates">Cancel</a>
                </div>
            </div>
        </form>

        @if ($exists)
            <div class="section-card">
                <div class="section-header">
                    <div>
                        <h2 class="section-title">Use this template</h2>
                        <p class="section-subtitle">Copy this chart into a week's menu. That week can then be changed without changing the template.</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('meal-menus.templates.apply', $template) }}" class="d-flex flex-wrap gap-2 align-items-end"
                    onsubmit="return confirm('Any menu already saved for that week will be replaced. Continue?')">
                    @csrf
                    <div>
                        <label class="form-label" for="apply-week">Week starting</label>
                        <input id="apply-week" type="date" class="form-control" name="week_start" required value="{{ now($template->nursery?->timezone ?: config('app.timezone'))->startOfWeek()->format('Y-m-d') }}">
                    </div>
                    <button class="btn btn-outline-primary" type="submit"><i class="fa-solid fa-file-import me-1"></i>Use for this week</button>
                </form>
            </div>
        @endif
    </div>

    <script>
        (function () {
            const maxColumns = @json(\App\Support\MenuLayout::MAX_MEALS);
            const weekDays = @json(\App\Support\MenuLayout::WEEK_DAYS);
            const columnsBox = document.getElementById('template-columns');
            const grid = document.getElementById('template-grid');
            const addButton = document.getElementById('add-column');
            const form = document.getElementById('template-form');

            // Each column keeps an id, so renaming or removing one moves its food with it.
            let nextId = 0;
            let columns = (@json(array_values($layout['meals'] ?? []))).map((name) => ({ id: nextId++, name }));
            const values = {};
            const initialCells = @json($cells ?? []);
            columns.forEach((column, index) => {
                weekDays.forEach((day) => {
                    const text = initialCells?.[day]?.[index];
                    if (text) values[day + '|' + column.id] = text;
                });
            });

            const selectedDays = () => weekDays.filter((day) => document.getElementById('day-' + day).checked);

            function rememberValues() {
                grid.querySelectorAll('textarea[data-key]').forEach((area) => { values[area.dataset.key] = area.value; });
            }

            function renderColumns() {
                columnsBox.innerHTML = '';
                columns.forEach((column, index) => {
                    const row = document.createElement('div');
                    row.className = 'template-column';
                    row.innerHTML = '<span class="handle">' + (index + 1) + '</span>';
                    const input = document.createElement('input');
                    input.className = 'form-control';
                    input.name = 'layout[meals][]';
                    input.value = column.name;
                    input.required = true;
                    input.maxLength = 60;
                    input.placeholder = 'Meal name';
                    input.addEventListener('input', () => { column.name = input.value; renderGrid(); });
                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'btn btn-outline-danger btn-sm';
                    remove.title = 'Remove column';
                    remove.innerHTML = '<i class="fa-solid fa-xmark"></i>';
                    remove.disabled = columns.length === 1;
                    remove.addEventListener('click', () => {
                        rememberValues();
                        columns = columns.filter((c) => c !== column);
                        renderColumns();
                        renderGrid();
                    });
                    row.append(input, remove);
                    columnsBox.append(row);
                });
                addButton.disabled = columns.length >= maxColumns;
            }

            function renderGrid() {
                rememberValues();
                const days = selectedDays();
                const head = '<thead class="table-light"><tr><th>Day</th>' +
                    columns.map((c) => '<th></th>').join('') + '</tr></thead>';
                grid.innerHTML = head + '<tbody></tbody>';
                grid.querySelectorAll('thead th').forEach((th, i) => { if (i > 0) th.textContent = columns[i - 1].name || 'Meal ' + i; });
                const body = grid.querySelector('tbody');
                if (!days.length) {
                    body.innerHTML = '<tr><td colspan="' + (columns.length + 1) + '" class="text-muted">Choose at least one day.</td></tr>';
                    return;
                }
                days.forEach((day) => {
                    const tr = document.createElement('tr');
                    const th = document.createElement('th');
                    th.className = 'meal-menu-day';
                    th.textContent = day;
                    tr.append(th);
                    columns.forEach((column, index) => {
                        const td = document.createElement('td');
                        const area = document.createElement('textarea');
                        area.className = 'form-control';
                        area.rows = 3;
                        area.name = 'meals[' + day + '][' + index + ']';
                        area.dataset.key = day + '|' + column.id;
                        area.value = values[area.dataset.key] || '';
                        area.setAttribute('aria-label', day + ' ' + (column.name || 'meal'));
                        td.append(area);
                        tr.append(td);
                    });
                    body.append(tr);
                });
            }

            addButton.addEventListener('click', () => {
                if (columns.length >= maxColumns) return;
                rememberValues();
                columns.push({ id: nextId++, name: '' });
                renderColumns();
                renderGrid();
                columnsBox.querySelector('.template-column:last-child input').focus();
            });
            document.querySelectorAll('#template-days input').forEach((box) => box.addEventListener('change', renderGrid));
            form.addEventListener('submit', (event) => {
                if (!selectedDays().length) {
                    event.preventDefault();
                    alert('Choose at least one day.');
                }
            });

            renderColumns();
            renderGrid();
        })();
    </script>
@endsection
