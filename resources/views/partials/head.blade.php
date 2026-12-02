{{-- Shared <head> assets for every layout. --}}
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#0b0b0c" media="(prefers-color-scheme: dark)">
<meta name="theme-color" content="#f4f5f7" media="(prefers-color-scheme: light)">
@include('partials.theme-script')
{{-- Installable app (S3-23): manifest, home-screen icon and the service worker. --}}
<link rel="manifest" href="/manifest.webmanifest">
<link rel="apple-touch-icon" href="{{ asset('images/icons/apple-touch-icon.png') }}">
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {}));
    }
</script>
{{-- Read by scripts that send forms with fetch (S3-11 discussions). --}}
<meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
@if(app()->getLocale() === 'ar')
    {{-- Arabic interface font, loaded only for Arabic (S3-31 NFR-2). --}}
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Noto+Kufi+Arabic:wght@400;500;600;700&display=swap">
@endif
<link rel="stylesheet" href="{{ asset('css/app.css') }}">
{{-- Cinema UI: page styles split by area so they can change independently of the base design system. --}}
<link rel="stylesheet" href="{{ asset('css/ui-movies.css') }}">
<link rel="stylesheet" href="{{ asset('css/ui-social.css') }}">
<link rel="stylesheet" href="{{ asset('css/ui-shell.css') }}">
<script src="{{ asset('js/ui.js') }}" defer></script>
{{-- Confirmation questions for data-confirm forms; inline onsubmit handlers are blocked by the CSP (S3-34). --}}
<script src="{{ asset('js/confirm.js') }}" defer></script>
<script src="{{ asset('js/theme.js') }}" defer></script>
{{-- Submitting state on every form button (S4-18 FR-4); loaded after confirm.js. --}}
<script src="{{ asset('js/forms.js') }}" data-saving="{{ __('Saving…') }}" defer></script>
