@extends('layouts.admin')

@section('title', 'Admin dashboard')

@section('content')
    <h1>Admin dashboard</h1>

    <p>
        Welcome, {{ auth()->user()->name }}.
        You are signed in as an administrator.
    </p>

    <p>
        Use the Movies link to search and discover movies.
    </p>
@endsection