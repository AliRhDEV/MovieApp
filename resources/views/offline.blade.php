{{-- S3-23: shown by the service worker when a page cannot load. Cached on every device, so it holds
     no session data (no CSRF token, no user name) and no links that need the network to look right. --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ config('localization.locales.'.app()->getLocale().'.dir', 'ltr') }}">
<head>
    <meta charset="UTF-8">
    @include('partials.theme-script')
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#07080c">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <style>.offline-mark svg { width: 28px; height: 28px; }</style>
    <title>{{ __('You are offline') }} | MovieApplication</title>
</head>
<body>
    <a class="skip-link" href="#content">{{ __('Skip to content') }}</a>
    <main class="page" id="content" tabindex="-1">
        <div class="container container-tight">
            <div class="empty-state" style="margin-top:12vh;">
                <span class="brand-mark offline-mark" style="width:56px;height:56px;border-radius:16px;margin:0 auto;">@include('partials.icon', ['name' => 'logo'])</span>
                <h1 style="margin:16px 0 4px;color:var(--text);">{{ __('You are offline') }}</h1>
                <p>{{ __('Check your connection and try again.') }}</p>
                <p><button type="button" class="btn btn-primary" onclick="location.reload()">{{ __('Retry') }}</button></p>
            </div>
        </div>
    </main>
</body>
</html>
