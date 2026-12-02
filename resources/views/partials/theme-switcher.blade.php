{{-- Theme switch (S3-32 FR-2, UI-1). A radio group with icons and text.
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
{{-- Dark style: Noir (default) or Midnight. Only in this browser (theme.js, localStorage "palette"),
     so it needs JavaScript and is hidden without it. --}}
<div class="palette-switcher" role="group" aria-label="{{ __('Dark style') }}" data-palette-switcher hidden>
    <span>{{ __('Dark style') }}</span>
    <button type="button" data-palette-set="noir" aria-pressed="true"><i class="sw-noir" aria-hidden="true"></i>{{ __('Noir') }}</button>
    <button type="button" data-palette-set="midnight" aria-pressed="false"><i class="sw-midnight" aria-hidden="true"></i>{{ __('Midnight') }}</button>
</div>
