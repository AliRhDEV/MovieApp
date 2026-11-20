# Sprint 3 database ERD

![Sprint 3 application ERD](erd-sprint3.png)

All 26 application tables and all 45 declared foreign keys after `2026_11_16_000014_sprint3_schema.php` are shown below. The image labels new Sprint 3 columns and the `discussion_room_members` table. Laravel framework tables (sessions, jobs, cache and password reset tokens) are omitted.

```mermaid
erDiagram
    roles o|--o{ users : role_id
    users ||--o{ social_accounts : user_id
    users ||--o{ user_genre_preferences : user_id
    genres ||--o{ user_genre_preferences : genre_id
    users ||--o{ user_person_preferences : user_id
    people ||--o{ user_person_preferences : person_id
    movies ||--o{ movie_credits : movie_id
    people ||--o{ movie_credits : person_id
    movies ||--o{ movie_genre : movie_id
    genres ||--o{ movie_genre : genre_id
    users ||--o{ movie_lists : user_id
    movie_lists ||--o{ movie_list_items : movie_list_id
    movies ||--o{ movie_list_items : movie_id
    users ||--o{ reviews : user_id
    movies ||--o{ reviews : movie_id
    users o|--o{ reviews : moderated_by
    users ||--o{ user_follows : follower_id
    users ||--o{ user_follows : following_id
    users ||--o{ watchlist_items : user_id
    movies ||--o{ watchlist_items : movie_id
    users ||--o{ watch_history : user_id
    movies ||--o{ watch_history : movie_id
    users ||--o{ review_likes : user_id
    reviews ||--o{ review_likes : review_id
    users ||--o{ movie_nights : host_user_id
    movies o|--o{ movie_nights : selected_movie_id
    movie_nights ||--o{ movie_night_participants : movie_night_id
    users ||--o{ movie_night_participants : user_id
    movie_nights ||--o{ movie_night_candidates : movie_night_id
    movies ||--o{ movie_night_candidates : movie_id
    users o|--o{ movie_night_candidates : proposed_by
    movie_night_participants ||--o| movie_night_votes : movie_night_participant_id
    movie_night_candidates ||--o{ movie_night_votes : movie_night_candidate_id
    users o|--o{ discussion_rooms : created_by
    movies o|--o{ discussion_rooms : movie_id
    discussion_rooms ||--o{ discussion_messages : discussion_room_id
    users ||--o{ discussion_messages : user_id
    users ||--o{ calendar_sync_events : user_id
    movies o|--o{ calendar_sync_events : movie_id
    movie_nights o|--o{ calendar_sync_events : movie_night_id
    users o|--o{ movie_night_participants : invited_by
    users o|--o{ discussion_rooms : closed_by
    users o|--o{ discussion_messages : hidden_by
    users ||--o{ discussion_room_members : user_id
    discussion_rooms ||--o{ discussion_room_members : discussion_room_id
```

The `notifications` recipient is a polymorphic pair (`notifiable_type`, `notifiable_id`), so it has no database foreign key.

## S3-06 changes

- `movie_nights`: optional description, cancellation and vote closing dates; index on status and start.
- `movie_night_participants`: nullable inviter (delete user → set null); index on user and response.
- `discussion_rooms`: closure, closer and latest message date; movie/public/last-message index.
- `discussion_room_members`: unique room/member pair, both FKs cascade.
- `discussion_messages`: hidden flag, hider and hide date; deleting hider sets the FK to null.
- `users`: preferences completion date; `calendar_sync_events`: sequence default 0.
- `reviews`: new indexes on `(user_id, created_at)` and `(movie_id, is_hidden, sentiment)`.

The existing movie night `status`, participant `response` and review `sentiment` columns are reused. Spoiler flags and reports belong to optional S3-29 and S3-35 and are not part of this migration.
