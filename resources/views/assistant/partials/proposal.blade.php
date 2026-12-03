{{-- Final defense: the model only proposes; nothing happens until the member confirms. --}}
@php($details = $proposal->details ?? [])
<section class="panel assistant-proposal" data-feature="assistant-proposal" aria-labelledby="proposal-title">
    <h2 id="proposal-title" class="assistant-proposal-title" dir="auto">{{ $proposal->summary }}</h2>

    @if (! empty($details['movies']))
        <ul class="proposal-movies">
            @foreach ($details['movies'] as $movie)
                <li>
                    @if (! empty($movie['poster_path']))
                        <img src="https://image.tmdb.org/t/p/w92{{ $movie['poster_path'] }}" alt="" width="46" height="69" loading="lazy">
                    @endif
                    <span dir="auto">{{ \App\Services\Ai\Tools\MovieResolver::label($movie) }}</span>
                </li>
            @endforeach
        </ul>
    @endif

    @if (! empty($details['guests']))
        <p class="proposal-guests"><strong>{{ __('Guests') }}</strong> <span dir="auto">{{ implode(', ', $details['guests']) }}</span></p>
    @endif

    <div class="proposal-actions">
        <form method="POST" action="{{ route('assistant.actions.confirm', $proposal->id) }}" data-action-form>
            @csrf
            @if (! empty($details['needs_place']))
                <label for="proposal-place">{{ __('Place or meeting link') }}</label>
                <input id="proposal-place" name="place" maxlength="255" required dir="auto">
            @endif
            <button class="btn btn-primary" type="submit" @disabled($actionsLeft === 0)>{{ __('Confirm') }}</button>
        </form>

        <form method="POST" action="{{ route('assistant.actions.cancel', $proposal->id) }}" data-action-form>
            @csrf
            <button class="btn btn-secondary" type="submit">{{ __('Cancel') }}</button>
        </form>
    </div>

    <p class="hint">
        {{ trans_choice('Expires in :count minute.|Expires in :count minutes.', max(1, (int) ceil(now()->diffInMinutes($proposal->expires_at)))) }}
        {{ trans_choice(':count action left today.|:count actions left today.', $actionsLeft) }}
    </p>
</section>
