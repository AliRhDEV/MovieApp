<section class="card s-card profile-badges" aria-labelledby="badges-heading">
    <div class="s-card-head">
        <h2 id="badges-heading">{{ __('Badges') }}</h2>
        <a href="{{ route('users.badges', ['user' => $profileUser->id]) }}">{{ __('View all badges') }}</a>
    </div>
    @if($badges->isEmpty())
        <p class="muted">{{ __('No badges earned yet.') }}</p>
    @else
        <ul class="badge-pills">
            @foreach($badges as $badge)
                <li class="badge-pill" title="{{ __(':description · earned :date', ['description' => __($badge->description), 'date' => $badge->pivot->awarded_at->format('Y-m-d')]) }}">
                    <span class="badge-pill-icon">@include('partials.icon', ['name' => $badge->icon])</span>
                    {{ __($badge->name) }}
                </li>
            @endforeach
        </ul>
    @endif
</section>
