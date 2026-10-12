@extends('layouts.app')

@section('page_heading', 'Menu Plans')

@section('content')
@php
    $plan = $editPlan;
    $mealLabels = [
        'breakfast' => 'Breakfast',
        'morning_snack' => 'Morning snack',
        'lunch' => 'Lunch',
        'afternoon_snack' => 'Afternoon snack',
        'tea' => 'Tea',
    ];
@endphp
<div class="container">
    <div class="page-hero">
        <div>
            <span class="hero-tag">Children / Menu plan</span>
            <h1 class="display-6 fw-bold mb-2">{{ $child->name }} menu plans</h1>
            <p class="text-muted mb-0">Create the Monday–Friday weekly chart from the supplied reference, then download a printable copy.</p>
        </div>
        <a class="btn btn-outline-secondary" href="{{ route('children.edit', $child) }}">Back to child</a>
    </div>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <div class="section-card mb-4">
        <div class="section-header">
            <div>
                <h2 class="section-title">{{ $plan ? 'Edit menu plan' : 'New menu plan' }}</h2>
                <p class="section-subtitle">All rows and meals are editable. Leave unused cells blank.</p>
            </div>
        </div>
        <form method="POST" action="{{ $plan ? route('children.menu-plans.update', $plan) : route('children.menu-plans.store', $child) }}">
            @csrf
            @if ($plan) @method('PUT') @endif
            <div class="row g-3 mb-3">
                <div class="col-md-8">
                    <label class="form-label">Chart title</label>
                    <input class="form-control @error('title') is-invalid @enderror" name="title" value="{{ old('title', $plan?->title ?? 'Weekly Menu Plan') }}" required>
                    @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label">Week starting</label>
                    <input class="form-control" type="date" name="week_start" value="{{ old('week_start', optional($plan?->week_start)->format('Y-m-d')) }}">
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered align-middle">
                    <thead class="table-light"><tr><th style="min-width:120px">Day</th>@foreach($mealLabels as $label)<th style="min-width:180px">{{ $label }}</th>@endforeach</tr></thead>
                    <tbody>
                        @foreach ($days as $day)
                            <tr>
                                <th>{{ $day }}</th>
                                @foreach ($mealTypes as $mealType)
                                    <td><textarea class="form-control" rows="2" name="meals[{{ $day }}][{{ $mealType }}]">{{ old("meals.$day.$mealType", data_get($plan?->meals ?? [], "$day.$mealType")) }}</textarea></td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <label class="form-label">Comments or changes</label>
            <textarea class="form-control" name="notes" rows="3">{{ old('notes', $plan?->notes) }}</textarea>
            <div class="d-flex flex-wrap gap-2 mt-3">
                <button class="btn btn-primary" type="submit">{{ $plan ? 'Save changes' : 'Create plan' }}</button>
                @if ($plan)<a class="btn btn-outline-secondary" href="{{ route('children.menu-plans.index', $child) }}">Cancel</a>@endif
            </div>
        </form>
    </div>

    <div class="section-card">
        <div class="section-header"><div><h2 class="section-title">Saved plans</h2><p class="section-subtitle">Open, print, or remove an earlier chart.</p></div></div>
        @if ($plans->isEmpty())
            <div class="placeholder-box">No menu plans saved yet.</div>
        @else
            <div class="table-responsive"><table class="table align-middle mb-0">
                <thead><tr><th>Title</th><th>Week starting</th><th>Updated</th><th class="text-end">Actions</th></tr></thead>
                <tbody>@foreach($plans as $savedPlan)<tr>
                    <td class="fw-semibold">{{ $savedPlan->title }}</td>
                    <td>{{ optional($savedPlan->week_start)->format('d M Y') ?: 'Reusable template' }}</td>
                    <td>{{ $savedPlan->updated_at->format('d M Y') }}</td>
                    <td class="text-end"><div class="d-flex justify-content-end flex-wrap gap-2">
                        <a class="btn btn-outline-primary btn-sm" href="{{ route('children.menu-plans.edit', $savedPlan) }}">Edit</a>
                        <a class="btn btn-outline-secondary btn-sm" href="{{ route('children.menu-plans.download', $savedPlan) }}">Print PDF</a>
                        <form method="POST" action="{{ route('children.menu-plans.destroy', $savedPlan) }}" onsubmit="return confirm('Remove this menu plan?')">@csrf @method('DELETE')<button class="btn btn-outline-danger btn-sm">Remove</button></form>
                    </div></td>
                </tr>@endforeach</tbody>
            </table></div>
        @endif
    </div>
</div>
@endsection
