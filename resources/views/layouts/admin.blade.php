<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>@yield('title', 'Admin') | MovieApplication</title>

    <style>
        body {
            margin: 0;
            background: #111827;
            color: #f9fafb;
            font: 16px Arial, sans-serif;
        }

        main {
            max-width: 1100px;
            margin: auto;
            padding: 32px 20px;
        }

        p {
            color: #d1d5db;
            line-height: 1.6;
        }

        .admin-nav {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 24px;
            padding: 16px;
            border: 1px solid #374151;
            border-radius: 8px;
        }

        .admin-nav a {
            color: #fca5a5;
        }

        .admin-nav a[aria-current="page"] {
            color: white;
            font-weight: bold;
        }

        .admin-nav span {
            color: #9ca3af;
        }

        .status {
            padding: 12px;
            background: #064e3b;
            border-radius: 6px;
        }

        .errors {
            padding: 12px;
            background: #7f1d1d;
            border-radius: 6px;
        }
    </style>

    @stack('styles')
</head>
<body>
    <main>
        @include('partials.account-nav')

        <nav class="admin-nav" aria-label="Administration">
            <a
                href="{{ route('admin.dashboard') }}"
                @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif
            >
                Dashboard
            </a>

            @foreach ([
                'admin.users.index' => 'Users',
                'admin.reviews.index' => 'Reviews',
                'admin.movies.index' => 'Movies',
            ] as $routeName => $label)
                @if (\Illuminate\Support\Facades\Route::has($routeName))
                    <a
                        href="{{ route($routeName) }}"
                        @if(request()->routeIs(str_replace('.index', '.*', $routeName))) aria-current="page" @endif
                    >
                        {{ $label }}
                    </a>
                @else
                    <span>{{ $label }} (coming soon)</span>
                @endif
            @endforeach
        </nav>

        @if (session('status'))
            <p class="status" role="status">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <div class="errors" role="alert">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    @stack('scripts')
</body>
</html>