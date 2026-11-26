{{-- "Tell us what you like" banner, shown until preferences are chosen or skipped once (S3-16, FR-5). --}}
@if(auth()->user()->preferences_completed_at === null)
    <div class="alert alert-info banner-dismissible" role="status">
        <div>
            <strong>{{ __('Tell us what you like') }}</strong>
            <p>{{ __('Pick a few favourite genres and people, and get suggestions made for you.') }}</p>
        </div>
        <div class="banner-actions">
            <a class="btn btn-primary btn-sm" href="{{ route('preferences.edit') }}">{{ __('Choose') }}</a>
            <form method="POST" action="{{ route('preferences.skip') }}">
                @csrf
                <button class="btn btn-ghost btn-sm" type="submit">{{ __('Skip') }}</button>
            </form>
        </div>
    </div>
@endif
