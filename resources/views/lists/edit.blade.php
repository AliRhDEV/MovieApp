<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit {{ $list->title }} | MovieApplication</title>
    @include('lists.partials.styles')
</head>
<body>
<div class="container">
    @include('partials.account-nav')
    <a class="back" href="{{ route('lists.show', $list) }}">&larr; Back to the list</a>
    <h1>Edit list</h1>

    <form class="panel" method="POST" action="{{ route('lists.update', $list) }}">
        @method('PUT')
        @include('lists.partials.form')
        <div class="actions">
            <button class="button" type="submit">Save changes</button>
            <a class="button secondary" href="{{ route('lists.show', $list) }}">Cancel</a>
        </div>
    </form>

    <footer>This product uses the TMDB API but is not endorsed or certified by TMDB.</footer>
</div>
</body>
</html>
