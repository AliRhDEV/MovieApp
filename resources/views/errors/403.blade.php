@extends('errors.layout')

@section('code', '403')
@section('title', __('You don’t have access to this'))
@section('message', __('This page is private or belongs to another member. If someone shared it with you, ask them to make it public.'))
