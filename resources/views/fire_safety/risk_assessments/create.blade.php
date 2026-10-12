@extends('layouts.app')
@section('page_heading','New Fire Risk Assessment')
@section('content')
<div class="container"><div class="page-hero"><div><span class="hero-tag">Fire Safety</span><h1 class="display-6 fw-bold mb-2">New fire plan risk assessment</h1><p class="text-muted mb-0">Review and adapt every control to the actual premises.</p></div></div>@include('fire_safety._nav')@include('fire_safety.risk_assessments._form',['items'=>$templateItems,'action'=>route('fire-safety.risk-assessments.store'),'method'=>'POST','cancelUrl'=>route('fire-safety.risk-assessments.index')])</div>
@endsection
