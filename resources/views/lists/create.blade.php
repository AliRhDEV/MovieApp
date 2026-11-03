<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>New List | MovieApplication</title>
    @include('lists.partials.styles')
</head>
<body>
<div class="container">
    @include('partials.account-nav')
    <a class="back" href="{{ route('lists.index') }}">&larr; Back to my lists</a>
    <h1>New list</h1>
    <p class="subtitle">You can add movies to it from any movie's details page.</p>

    <form class="panel" method="POST" action="{{ route('lists.store') }}">
        @include('lists.partials.form')
        <div class="actions">
            <button class="button" type="submit">Create list</button>
            <a class="button secondary" href="{{ route('lists.index') }}">Cancel</a>
        </div>
    </form>

    <footer>This product uses the TMDB API but is not endorsed or certified by TMDB.</footer>
</div>
</body>
</html>
