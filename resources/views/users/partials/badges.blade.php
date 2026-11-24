<section class="card" aria-labelledby="badges-heading" style="margin:1.5rem 0;">
    <h2 id="badges-heading">Badges</h2>
    @if($badges->isEmpty())
        <p class="muted">No badges earned yet.</p>
    @else
        <div style="display:flex;flex-wrap:wrap;gap:.75rem;">
            @foreach($badges as $badge)
                <span class="btn btn-secondary" title="{{ $badge->description }} · earned {{ $badge->pivot->awarded_at->format('Y-m-d') }}">
                    @include('partials.icon', ['name' => $badge->icon])
                    {{ $badge->name }}
                </span>
            @endforeach
        </div>
    @endif
    <p><a href="{{ route('users.badges', ['user' => $profileUser->id]) }}">View all badges</a></p>
</section>
