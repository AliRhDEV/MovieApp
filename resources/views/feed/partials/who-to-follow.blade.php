{{-- «Who to follow» card on the feed (S3-24): the top 3 suggestions. --}}
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/who-to-follow.css') }}">
@endpush

@if($suggestions->isNotEmpty())
    <section class="card who-to-follow" aria-labelledby="who-to-follow-title">
        <div class="who-to-follow-head">
            <h2 id="who-to-follow-title">@include('partials.icon', ['name' => 'users']) {{ __('Who to follow') }}</h2>
            <a href="{{ route('users.suggestions') }}">{{ __('See more') }}</a>
        </div>
        <div class="stack who-to-follow-list">
            @foreach($suggestions as $suggestion)
                @include('users.partials.suggestion-row', ['suggestion' => $suggestion, 'return' => 'feed'])
            @endforeach
        </div>
    </section>
@endif
