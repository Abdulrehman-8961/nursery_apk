@php
    $child = null;
    $children = collect();
@endphp
@extends('layouts.family')

@section('title', __('Family'))

@section('content')
    <div class="fam-card fam-empty mx-auto" style="max-width: 520px">
        <div class="fam-empty-icon"><i class="fa-solid fa-child-reaching" aria-hidden="true"></i></div>
        <strong>{{ __('No children are linked to your account yet') }}</strong>
        {{ __('Ask the nursery to send you an invitation for your child. Once you accept it, your child\'s day appears here.') }}
    </div>
@endsection
