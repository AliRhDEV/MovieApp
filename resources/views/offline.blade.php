{{-- S3-23: shown by the service worker when a page cannot load. Cached on every device, so it holds
     no session data (no CSRF token, no user name) and no links that need the network to look right.
     The service worker only precaches app.css, so this page keeps its own few styles inline. --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ config('localization.locales.'.app()->getLocale().'.dir', 'ltr') }}">
<head>
    <meta charset="UTF-8">
    @include('partials.theme-script')
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b0b0c">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <style>
        .offline-page { position: relative; isolation: isolate; overflow: hidden; display: grid; place-items: center; min-height: 100vh; padding: 48px 16px; text-align: center; }
        .offline-page::before { content: ""; position: absolute; inset: 0; z-index: -1; background: radial-gradient(60% 50% at 50% 0%, var(--accent-soft), transparent 70%), radial-gradient(40% 40% at 50% 100%, rgba(var(--info-rgb), 0.08), transparent 70%); }
        .offline-card { display: grid; justify-items: center; gap: 14px; max-width: 460px; }
        .offline-mark { position: relative; display: grid; place-items: center; width: 84px; height: 84px; border-radius: 24px; background: var(--surface); border: 1px solid var(--border-strong); color: var(--accent); box-shadow: var(--shadow); }
        .offline-mark svg { width: 34px; height: 34px; }
        .offline-mark::after { content: ""; position: absolute; inset-block-start: 50%; inset-inline: 14px; height: 3px; border-radius: 3px; background: var(--danger); transform: rotate(-38deg); box-shadow: 0 0 0 3px var(--surface); }
        .offline-card h1 { margin: 10px 0 0; color: var(--text); font-size: clamp(28px, 2vw + 20px, 40px); }
        .offline-card p { margin: 0; color: var(--text-muted); font-size: 16px; }
        .offline-card .btn { margin-top: 10px; }
        .offline-brand { display: inline-flex; align-items: center; gap: 8px; margin-top: 24px; color: var(--text-faint); font-weight: 800; letter-spacing: -0.03em; }
        .offline-brand .brand-mark { width: 22px; height: 22px; border-radius: 6px; }
        .offline-brand .brand-mark svg { width: 12px; height: 12px; }
    </style>
    <title>{{ __('You are offline') }} | MovieApplication</title>
</head>
<body>
    <a class="skip-link" href="#content">{{ __('Skip to content') }}</a>
    <main class="page offline-page" id="content" tabindex="-1">
        <div class="offline-card">
            <span class="offline-mark" aria-hidden="true">@include('partials.icon', ['name' => 'globe'])</span>
            <h1>{{ __('You are offline') }}</h1>
            <p>{{ __('Check your connection and try again.') }}</p>
            <a class="btn btn-primary btn-lg" href="">{{ __('Retry') }}</a>
            <span class="offline-brand" aria-hidden="true">
                <span class="brand-mark">@include('partials.icon', ['name' => 'play'])</span>
                MovieApp
            </span>
        </div>
    </main>
</body>
</html>
