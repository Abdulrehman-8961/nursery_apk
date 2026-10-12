@extends('layouts.app')
@section('page_heading','New accident / incident form')
@section('content')<div class="container" style="max-width:1050px"><div class="page-hero"><div><span class="hero-tag">New child safety record</span><h1 class="display-6 fw-bold mb-2">Accident / Incident / Existing Injury</h1><p class="text-muted mb-0">Complete online or save a draft for parent and witness sign-off.</p></div></div><form method="POST" action="{{ route('compliance.incidents.store') }}">@csrf @include('compliance.incidents._form')</form></div>@endsection
