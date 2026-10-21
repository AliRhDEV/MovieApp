<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Admin dashboard | MovieApplication</title>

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
    </style>
</head>
<body>
    <main>
        @include('partials.account-nav')

        <h1>Admin dashboard</h1>

        <p>
            Welcome, {{ auth()->user()->name }}.
            You are signed in as an administrator.
        </p>

        <p>
            Use the Movies link to search and discover movies.
        </p>
    </main>
</body>
</html>
