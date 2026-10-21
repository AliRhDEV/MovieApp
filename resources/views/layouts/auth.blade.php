<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>@yield('title') | MovieApplication</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #111827;
            color: #f9fafb;
            font: 16px Arial, sans-serif;
        }

        main {
            width: min(440px, calc(100% - 32px));
            margin: 64px auto;
            background: #1f2937;
            padding: 28px;
            border-radius: 12px;
        }

        h1 {
            margin-top: 0;
        }

        label {
            display: block;
            margin: 18px 0 7px;
        }

        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #9ca3af;
            border-radius: 6px;
            font: inherit;
        }

        button {
            width: 100%;
            margin-top: 24px;
            padding: 12px;
            border: 0;
            border-radius: 6px;
            background: #dc2626;
            color: white;
            font: inherit;
            cursor: pointer;
        }

        button:hover {
            background: #b91c1c;
        }

        a {
            color: #fca5a5;
        }

        .error {
            color: #fecaca;
            line-height: 1.5;
        }

        .status {
            color: #a7f3d0;
        }
    </style>
</head>
<body>
    <main>
        <h1>@yield('title')</h1>

        @if(session('status'))
            <p class="status" role="status">
                {{ session('status') }}
            </p>
        @endif

        @if($errors->any())
            <div class="error" role="alert">
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>