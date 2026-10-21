# Sprint 1 database ERD draft

This is the first team-review draft for the movie discovery platform. Sprint 1 covers authentication roles, cached movie data, genres, reviews, watchlists, and watch history. The team should confirm this scope and the rating scale before migrations are written.

![Sprint 1 ERD](erd-sprint1.png)

```mermaid
erDiagram
    roles ||--o{ users : assigns
    users ||--o{ reviews : writes
    movies ||--o{ reviews : receives
    users ||--o{ watchlist_items : saves
    movies ||--o{ watchlist_items : appears_in
    users ||--o{ watch_history : watches
    movies ||--o{ watch_history : is_watched
    movies ||--o{ movie_genre : has
    genres ||--o{ movie_genre : classifies

    roles {
        bigint id PK
        string name UK
    }
    users {
        bigint id PK
        bigint role_id FK
        string name
        string email UK
        string password
    }
    movies {
        bigint id PK
        bigint tmdb_id UK
        string title
        text overview
        date release_date
        int runtime
        string poster_path
        decimal tmdb_vote_average
    }
    genres {
        bigint id PK
        bigint tmdb_id UK
        string name
    }
    movie_genre {
        bigint movie_id PK, FK
        bigint genre_id PK, FK
    }
    reviews {
        bigint id PK
        bigint user_id FK
        bigint movie_id FK
        tinyint rating
        text body
    }
    watchlist_items {
        bigint id PK
        bigint user_id FK
        bigint movie_id FK
    }
    watch_history {
        bigint id PK
        bigint user_id FK
        bigint movie_id FK
        datetime watched_at
    }
```

## Key rules

- `users.role_id` references `roles.id`. A user has one role; a role may belong to many users. Seed `user` and `admin` roles.
- `movies.tmdb_id` identifies a movie imported from TMDB. The local `movies.id` is the key used by reviews, lists, and history. TMDB's vote average is stored separately from the average of users' review ratings.
- `movie_genre` has the composite primary key (`movie_id`, `genre_id`), preventing duplicate genre assignments.
- `reviews` has a unique constraint on (`user_id`, `movie_id`): one editable review per user per movie. Proposed rating scale: integers 1 to 5.
- `watchlist_items` has a unique constraint on (`user_id`, `movie_id`). Removing a movie from the watchlist does not erase its entries in `watch_history`.
- `watch_history` records a new row each time a user marks a movie watched; the same movie may appear more than once. `watched_at` is required.
- Foreign keys from reviews, watchlists, and history to users and movies use cascade delete. Movie and genre pivot records use cascade delete. Deleting a role with assigned users is restricted.
- All main tables have Laravel timestamps. The existing Laravel password reset, sessions, cache, and jobs tables remain framework tables; they are omitted from this application ERD.

## Planned later tables

Custom lists and their movie items, follows, movie-night invitations, candidates, and votes belong to later social feature work in the project brief. Their migrations and ERD additions should be agreed with the team before implementation. Recommendations derived from ratings and watch history need no table in this first draft.
