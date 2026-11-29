# MovieApplication REST API v1 (S4-06)

A JSON API for your own scripts and apps: read movies, your watchlist, reviews, lists and feed,
and add to the watchlist or write reviews. Every call acts as **you**: a token can never read or
change another member's private data.

Base URL: `https://<site>/api/v1`, for example
`https://movieapp-g5-staging-bqgfdbh4f9fygshe.spaincentral-01.azurewebsites.net/api/v1`.
Locally: `http://127.0.0.1:8000/api/v1`.

## Authentication

1. Sign in, open **Edit profile → API tokens** (`/profile/api-tokens`) and create a token.
   - **Read only**: everything under «read» below.
   - **Read and write**: also the «write» calls.
2. Copy the token right away. It is shown **once**; only a SHA-256 hash is stored.
3. Send it with every call:

```bash
export API=https://<site>/api/v1
export TOKEN='12|movieapp_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx'

curl -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" $API/me
```

You can have up to 5 tokens. Revoking one on the same page stops it at once (the next call
gets 401). Deleting your account deletes all your tokens. A blocked account's tokens get 403.

## Limits

- **60 requests a minute per token.** Call 61 answers `429` with a `Retry-After` header
  (seconds to wait).
- The token page itself allows 10 requests a minute.
- Lists are paginated, 15 items a page: add `?page=2`.

## Errors

Every error is JSON with a `message`, and validation errors add `errors`:

```json
{ "message": "The rating field must be between 1 and 5.", "errors": { "rating": ["The rating field must be between 1 and 5."] } }
```

| Status | When |
|---|---|
| 401 | No token, or a revoked token: `{"message": "Unauthenticated."}` |
| 403 | The token has no `write` ability, the review is not yours, or the account is blocked |
| 404 | Unknown movie, review, watchlist movie or route: `{"message": "Not found."}` |
| 409 | Already in your watchlist, or you already reviewed this movie |
| 422 | Validation failed |
| 429 | More than 60 requests a minute |
| 503 | TMDB (the movie database) is not answering; try again later |

## Pagination

Paginated answers look like this:

```json
{
  "data": [ ... ],
  "links": { "first": ".../api/v1/me/reviews?page=1", "last": "...?page=3", "prev": null, "next": "...?page=2" },
  "meta": { "current_page": 1, "last_page": 3, "per_page": 15, "total": 41, "from": 1, "to": 15, "path": "...", "links": [ ... ] }
}
```

## Endpoints

| Method | Path | Ability | Success |
|---|---|---|---|
| GET | `/me` | read | 200 |
| GET | `/movies?query=&page=` | read | 200 |
| GET | `/movies/{tmdbId}` | read | 200 |
| GET | `/movies/{tmdbId}/reviews` | read | 200, paginated |
| GET | `/me/watchlist` | read | 200, paginated |
| POST | `/me/watchlist` | write | 201 |
| DELETE | `/me/watchlist/{tmdbId}` | write | 204 |
| GET | `/me/reviews` | read | 200, paginated |
| POST | `/movies/{tmdbId}/reviews` | write | 201 |
| PUT | `/reviews/{id}` | write | 200 |
| DELETE | `/reviews/{id}` | write | 204 |
| GET | `/me/lists` | read | 200, paginated |
| GET | `/me/feed` | read | 200, paginated |

Movies are identified by their **TMDB id** (27205 is Inception, 157336 is Interstellar).

### GET /me

```bash
curl -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" $API/me
```

```json
{
  "data": {
    "id": 7, "name": "Ali Rahal", "avatarUrl": null, "profileUrl": "https://<site>/users/7",
    "email": "ali@example.com", "bio": "Sci-fi first.", "isProfilePublic": true, "showActivity": true,
    "memberSince": "2026-10-21T09:12:00+00:00"
  },
  "meta": { "tokenAbilities": ["read", "write"] }
}
```

`email`, `bio` and the privacy settings appear only here, never on other members.

### GET /movies?query=&page=

Title search through TMDB. `query` is required (1 to 100 characters), `page` is 1 to 500.

```bash
curl -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" "$API/movies?query=interstellar"
```

```json
{
  "data": [
    { "tmdbId": 157336, "title": "Interstellar", "releaseDate": "2014-11-05", "posterPath": "/gEU2Q.jpg",
      "voteAverage": 8.4, "overview": "The adventures of a group of explorers...", "posterUrl": "https://image.tmdb.org/t/p/w342/gEU2Q.jpg" }
  ],
  "meta": { "page": 1, "totalPages": 1, "totalResults": 3 }
}
```

### GET /movies/{tmdbId}

TMDB details plus the ratings of our members (visible reviews only).

```bash
curl -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" $API/movies/27205
```

```json
{
  "data": {
    "tmdbId": 27205, "title": "Inception", "releaseDate": "2010-07-15", "posterPath": "/oYuLE.jpg", "voteAverage": 8.4,
    "overview": "Cobb, a skilled thief...", "runtime": 148, "genres": ["Action", "Science Fiction", "Adventure"],
    "url": "https://<site>/movies/27205", "posterUrl": "https://image.tmdb.org/t/p/w342/oYuLE.jpg"
  },
  "meta": { "membersRatingsCount": 12, "membersAverageRating": 4.3 }
}
```

### GET /movies/{tmdbId}/reviews

Visible reviews of a movie, newest first. Reviews hidden by a moderator are never returned. A
movie nobody has reviewed returns an empty list.

```bash
curl -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" $API/movies/27205/reviews
```

```json
{
  "data": [
    { "id": 31, "rating": 5, "body": "Still the best heist movie.", "hasSpoilers": false, "sentiment": "positive",
      "movie": { "tmdbId": 27205, "title": "Inception", "...": "..." },
      "author": { "id": 9, "name": "Sara", "avatarUrl": null, "profileUrl": "https://<site>/users/9" },
      "createdAt": "2026-11-12T10:03:00+00:00", "updatedAt": "2026-11-12T10:03:00+00:00" }
  ],
  "links": { "...": "..." },
  "meta": { "current_page": 1, "total": 1, "...": "..." }
}
```

### GET /me/watchlist

```bash
curl -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" $API/me/watchlist
```

```json
{
  "data": [
    { "tmdbId": 27205, "title": "Inception", "addedAt": "2026-11-12T10:03:00+00:00",
      "movie": { "tmdbId": 27205, "title": "Inception", "releaseDate": "2010-07-15", "posterUrl": "https://image.tmdb.org/t/p/w342/oYuLE.jpg", "...": "..." } }
  ],
  "links": { "...": "..." },
  "meta": { "current_page": 1, "total": 1, "...": "..." }
}
```

### POST /me/watchlist (write)

```bash
curl -X POST -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" \
     -H "Content-Type: application/json" -d '{"tmdb_id": 157336}' $API/me/watchlist
```

`201` with the new item (same shape as above). Calling it again answers
`409 {"message": "\"Interstellar\" is already in your watchlist."}`; an unknown TMDB id answers `404`.
The movie appears on the web watchlist page straight away.

### DELETE /me/watchlist/{tmdbId} (write)

```bash
curl -X DELETE -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" $API/me/watchlist/157336
```

`204` with no body, or `404 {"message": "This movie was not in your watchlist."}`.

### GET /me/reviews

Your own reviews, newest first. Each one has `isHidden`, so you can see if a moderator hid it.

```bash
curl -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" $API/me/reviews
```

### POST /movies/{tmdbId}/reviews (write)

Body: `rating` (required, 1 to 5), `body` (optional, up to 5,000 characters), `has_spoilers`
(optional, true or false). The same rules as the form on the movie page: one review per movie,
the sentiment is filled in automatically and badges are awarded.

```bash
curl -X POST -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" \
     -H "Content-Type: application/json" \
     -d '{"rating": 5, "body": "A brilliant film.", "has_spoilers": false}' $API/movies/27205/reviews
```

```json
{
  "data": { "id": 58, "rating": 5, "body": "A brilliant film.", "hasSpoilers": false, "sentiment": "positive",
            "movie": { "tmdbId": 27205, "title": "Inception", "...": "..." }, "isHidden": false,
            "createdAt": "2026-11-29T12:40:00+00:00", "updatedAt": "2026-11-29T12:40:00+00:00" }
}
```

A second review of the same movie answers `409 {"message": "You have already reviewed this movie."}`.

### PUT /reviews/{id} (write)

Same body as above; replaces the rating, text and spoiler flag. `200` with the review, or `403`
when the review is not yours.

```bash
curl -X PUT -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" \
     -H "Content-Type: application/json" -d '{"rating": 4, "body": "Better on a second watch."}' $API/reviews/58
```

### DELETE /reviews/{id} (write)

```bash
curl -X DELETE -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" $API/reviews/58
```

`204`, or `403` when the review is not yours.

### GET /me/lists

The lists you own, newest first.

```json
{
  "data": [
    { "id": 4, "title": "Sunday classics", "description": "Old favourites.", "isPublic": false, "moviesCount": 6,
      "url": "https://<site>/lists/4", "createdAt": "2026-11-02T18:00:00+00:00", "updatedAt": "2026-11-20T09:30:00+00:00" }
  ],
  "links": { "...": "..." },
  "meta": { "current_page": 1, "total": 1, "...": "..." }
}
```

### GET /me/feed

The same activity as the Feed page: reviews and public lists of the members you follow, newest
first, with the same privacy rules (blocked members, private profiles, hidden activity and hidden
reviews never appear).

```json
{
  "data": [
    { "type": "review", "at": "2026-11-28T20:15:00+00:00", "review": { "id": 61, "rating": 4, "author": { "id": 9, "name": "Sara", "...": "..." }, "...": "..." } },
    { "type": "list", "at": "2026-11-27T17:02:00+00:00", "list": { "id": 12, "title": "Best of 2026", "owner": { "...": "..." }, "...": "..." } }
  ],
  "links": { "...": "..." },
  "meta": { "current_page": 1, "total": 2, "...": "..." }
}
```

## Demo (60 seconds)

1. Create a **Read and write** token on `/profile/api-tokens` and copy it.
2. Add Interstellar to the watchlist:
   `curl -X POST -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" -H "Content-Type: application/json" -d '{"tmdb_id": 157336}' $API/me/watchlist`
3. Refresh the watchlist page in the browser: Interstellar is there.
4. Revoke the token and run the same call again: `401 {"message": "Unauthenticated."}`.

## For developers

- Routes: `routes/api.php` (`auth:sanctum`, `api.not-blocked`, `throttle:api-token`, then `abilities:read` or `abilities:write`).
- Controllers: `app/Http/Controllers/Api/V1`; resources: `app/Http/Resources`.
- Writes use the same services and policies as the web pages (`LocalMovieService`, `ReviewPolicy`,
  the review observer); the feed uses `ActivityFeedService`, shared with the Feed page.
- Tests: `tests/Feature/Api` (`php artisan test tests/Feature/Api`). They use
  `Sanctum::actingAs($user, ['read'])` or real tokens, and always fake TMDB.
- After pulling this change: `composer install` and `php artisan migrate` (new table
  `personal_access_tokens`).
