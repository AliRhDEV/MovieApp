{{-- Language switcher (S3-31 UI-1): each language is written in its own script. --}}
<form method="POST" action="{{ route('locale.update') }}" class="locale-switcher">
    @csrf
    <span class="locale-switcher-label">{{ __('Language') }}</span>
    @foreach(config('localization.locales') as $code => $language)
        <button type="submit" name="locale" value="{{ $code }}" lang="{{ $code }}"
                @if(app()->getLocale() === $code) aria-current="true" disabled @endif>
            {{ $language['name'] }}
        </button>
    @endforeach
</form>
