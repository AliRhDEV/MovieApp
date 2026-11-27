@extends('layouts.auth')

@section('title', __('Weekly email'))

@section('content')
    <p class="alert alert-success" role="status">{{ __('You will no longer receive the weekly email.') }}</p>
    <p><a href="{{ url('/') }}">{{ __('Open :app', ['app' => config('app.name')]) }}</a></p>
@endsection
