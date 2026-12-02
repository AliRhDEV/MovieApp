@extends('layouts.app')

@section('title', $title)
@section('container', 'container-narrow')

@section('content')
    <article class="card legal-page">
        <h1>{{ $title }}</h1>

        @if($updatedAt)
            <p class="legal-updated">
                {{ __('Last updated: :date', ['date' => $updatedAt->translatedFormat('j F Y')]) }}
            </p>
        @endif

        @if($sections !== [])
            <nav class="legal-toc" aria-labelledby="legal-toc-title">
                <h2 id="legal-toc-title">{{ __('On this page') }}</h2>
                <ul>
                    @foreach($sections as $id => $heading)
                        <li><a href="#{{ $id }}">{{ $heading }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endif

        {{-- Rendered from our own Markdown files in safe mode (PageController). --}}
        {!! $html !!}
    </article>
@endsection
