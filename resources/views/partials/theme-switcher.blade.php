{{-- Theme switch: System · Light · Dark (S3-32 FR-2, UI-1). A radio group with icons and text.
     Members: saved to their account (POST /theme; theme.js saves without reloading).
     Guests: theme.js keeps the choice in this browser only. --}}
@php($currentTheme = auth()->user()?->theme ?? 'system')
<form class="theme-form" method="POST" action="{{ route('theme.update') }}" @auth data-save @endauth>
    @csrf
    <fieldset class="theme-switcher">
        <legend>{{ __('Theme') }}</legend>
        @foreach(['system' => ['monitor', __('System')], 'light' => ['sun', __('Light')], 'dark' => ['moon', __('Dark')]] as $value => [$icon, $label])
            <label>
                <input type="radio" name="theme" value="{{ $value }}" @checked($currentTheme === $value)>
                @include('partials.icon', ['name' => $icon])
                <span>{{ $label }}</span>
            </label>
        @endforeach
        @auth
            <button class="btn btn-secondary theme-save" type="submit">{{ __('Save') }}</button>
        @endauth
    </fieldset>
</form>