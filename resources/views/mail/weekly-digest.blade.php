@php($plain = fn (?string $text) => \App\Mail\WeeklyDigestMail::plain($text))
<x-mail::message>
# {{ __('Your week at :app', ['app' => config('app.name')]) }}

{!! __('Hello :name,', ['name' => $plain($user->name)]) !!}

@if($sections['releases'] !== [])
## {{ __('Upcoming releases in your favourite genres') }}

@foreach($sections['releases'] as $movie)
- [{!! $plain($movie['title'] ?? '') !!}]({{ route('movies.show', ['id' => $movie['id']]) }}) — {{ \Illuminate\Support\Carbon::parse($movie['release_date'])->translatedFormat('j M Y') }}
@endforeach

@endif
@if($sections['reviews']->isNotEmpty())
## {{ __('Reviews from people you follow') }}

@foreach($sections['reviews'] as $review)
**[{!! $plain($review->movie->title) !!}]({{ route('movies.show', ['id' => $review->movie->tmdb_id]) }})** — {!! $plain($review->user->name) !!}, {{ $review->rating }}/5

@if($review->has_spoilers)
{{ __('Contains spoilers') }}
@elseif(filled($review->body))
“{!! $plain(\Illuminate\Support\Str::limit($review->body, 160)) !!}”
@endif

@endforeach
@endif
@if($sections['nights']->isNotEmpty())
## {{ __('Your movie nights this week') }}

@foreach($sections['nights'] as $night)
- [{!! $plain($night->title) !!}]({{ route('movie-nights.show', ['night' => $night->id]) }}) — {{ $night->starts_at->timezone(config('app.timezone'))->translatedFormat('D j M, H:i') }}
@endforeach

@endif
@if($sections['unread'] > 0)
## {{ __('Notifications') }}

[{{ $sections['unread'] === 1 ? __('You have 1 unread notification.') : __('You have :count unread notifications.', ['count' => $sections['unread']]) }}]({{ route('notifications.index') }})

@endif
<x-mail::button :url="route('movies.index')">
{{ __('Open :app', ['app' => config('app.name')]) }}
</x-mail::button>

<x-slot:subcopy>
{{ __('You get this email because the weekly email is turned on in your profile.') }}
[{{ __('Unsubscribe') }}]({!! $unsubscribeUrl !!})
</x-slot:subcopy>
</x-mail::message>
