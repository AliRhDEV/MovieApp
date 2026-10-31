# Sprint 2 database ERD

![Sprint 2 database ERD](erd-sprint2.png)

This diagram represents the 25 application tables created or updated by migrations through `2026_10_31_000013_complete_sprint2_schema.php`. The image repeats `users`, `movies`, and `movie_nights` across sections for readability. Each arrow points from the referenced table to the table that stores its foreign key. The lines below list all 40 declared foreign keys.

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
```

`notifications` uses Laravel's polymorphic `notifiable_type` and `notifiable_id` pair. It is indexed, but it does not declare a foreign key to `users`, so its dashed association in the image is not counted among the 40 foreign keys.

## Sprint 2 additions

- `users`: nullable password, `avatar`, `is_blocked`, `provider`, `provider_id`; the existing `bio` and `avatar_path` remain.
- `reviews`: `is_hidden`; the existing `moderation_status` and `moderated_by` remain.
- `watchlist_items`: nullable `watched_at`.
- `review_likes`: `user_id` and `review_id` foreign keys and a unique pair.
- `notifications`: UUID primary key, polymorphic recipient, type, data, and optional read date.
- `user_follows`: the existing primary key covers follower and following IDs. S2-03 adds a rule rejecting self-follows.

The diagram omits Laravel framework tables such as sessions, cache, jobs, and password reset tokens. `movie_list_items` corresponds to the backlog's `list_movie`, and `user_follows` corresponds to its `follows`.
