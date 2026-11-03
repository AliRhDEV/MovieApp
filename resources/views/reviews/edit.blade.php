<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit review | MovieApplication</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #111827; color: #f9fafb; font: 16px Arial, sans-serif; }
        .container { max-width: 700px; margin: auto; padding: 32px 20px; }
        a { color: #fca5a5; }
        form { background: #1f2937; border-radius: 10px; padding: 20px; }
        label { display: block; margin: 16px 0 6px; }
        select, textarea { width: 100%; padding: 10px; border-radius: 6px; border: 1px solid #6b7280; background: #111827; color: #f9fafb; font: inherit; }
        button { margin-top: 16px; padding: 10px 18px; border: 0; border-radius: 6px; background: #dc2626; color: white; cursor: pointer; }
        .error { color: #fecaca; }
    </style>
</head>
<body>
<div class="container">
    @include('partials.account-nav')
    <a href="{{ route('movies.show', $review->movie->tmdb_id) }}#reviews">&larr; Back to movie</a>

    <h1>Edit your review of {{ $review->movie->title }}</h1>
    <form action="{{ route('reviews.update', $review) }}" method="POST">
        @csrf
        @method('PUT')

        <label for="rating">Rating (1 to 5)</label>
        <select id="rating" name="rating" required>
            @for($rating = 1; $rating <= 5; $rating++)
                <option value="{{ $rating }}" @selected(old('rating', $review->rating) == $rating)>{{ $rating }}</option>
            @endfor
        </select>
        @error('rating') <p class="error" role="alert">{{ $message }}</p> @enderror

        <label for="body">Review (optional)</label>
        <textarea id="body" name="body" rows="6" maxlength="5000">{{ old('body', $review->body) }}</textarea>
        @error('body') <p class="error" role="alert">{{ $message }}</p> @enderror

        <button type="submit">Save changes</button>
    </form>
</div>
</body>
</html>
