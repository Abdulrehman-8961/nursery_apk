@extends('layouts.auth')

@section('title', config('app.name', 'NurseryOS') . ' | Staff Invitation')
@section('page_title', 'Accept invitation')
@section('page_subtitle', 'Something went wrong')

@section('content')
    <div class="alert alert-danger">
        {{ $message ?? 'We could not load this page due to a server error. Please try again.' }}
    </div>

    <a class="btn btn-primary btn-lg w-100" href="{{ route('login') }}">Go to login</a>
@endsection

