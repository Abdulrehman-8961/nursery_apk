@extends('layouts.app')
@section('page_heading','Edit Fire Risk Assessment')
@section('content')
<div class="container"><div class="page-hero"><div><span class="hero-tag">Fire Safety</span><h1 class="display-6 fw-bold mb-2">Edit fire risk assessment</h1><p class="text-muted mb-0">Update site-specific hazards, controls and review dates.</p></div></div>@include('fire_safety._nav')@include('fire_safety.risk_assessments._form',['items'=>$assessment->items,'action'=>route('fire-safety.risk-assessments.update',$assessment),'method'=>'PUT','cancelUrl'=>route('fire-safety.risk-assessments.show',$assessment)])</div>
@endsection
