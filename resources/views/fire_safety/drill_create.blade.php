@extends('layouts.app')
@section('page_heading','New Fire Drill')
@section('content')
<div class="container">
    <div class="page-hero"><div><span class="hero-tag">Fire Safety</span><h1 class="display-6 fw-bold mb-2">New fire drill record</h1><p class="text-muted mb-0">Complete, save and automatically add this drill to the historical log.</p></div></div>
    @include('fire_safety._nav')
    @include('fire_safety._drill_form', ['action' => route('fire-safety.drills.store'), 'method' => 'POST', 'cancelUrl' => route('fire-safety.drills.index')])
</div>
@endsection
