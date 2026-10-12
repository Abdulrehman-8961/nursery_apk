@extends('layouts.app')
@section('page_heading','Edit Fire Drill')
@section('content')
<div class="container">
    <div class="page-hero"><div><span class="hero-tag">Fire Safety</span><h1 class="display-6 fw-bold mb-2">Edit fire drill</h1><p class="text-muted mb-0">Update the saved record and its follow-up action.</p></div></div>
    @include('fire_safety._nav')
    @include('fire_safety._drill_form', ['action' => route('fire-safety.drills.update',$drill), 'method' => 'PUT', 'cancelUrl' => route('fire-safety.drills.show',$drill)])
</div>
@endsection
