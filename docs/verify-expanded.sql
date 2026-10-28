-- Run in MySQL Workbench after selecting the application's database.
SELECT DATABASE() AS selected_database;

-- All expected project tables. A missing table will not appear in the output.
SELECT table_name
FROM information_schema.tables
WHERE table_schema = DATABASE()
  AND table_name IN (
    'roles', 'users', 'social_accounts', 'movies', 'genres', 'movie_genre',
    'people', 'movie_credits', 'user_genre_preferences',
    'user_person_preferences', 'reviews',
    'watchlist_items', 'watch_history', 'movie_lists', 'movie_list_items',
    'user_follows', 'movie_nights', 'movie_night_participants',
    'movie_night_candidates', 'movie_night_votes', 'discussion_rooms',
    'discussion_messages', 'calendar_sync_events'
  )
ORDER BY table_name;

-- Show new relationships and their delete behavior.
SELECT k.table_name, k.column_name, k.referenced_table_name, r.delete_rule
FROM information_schema.key_column_usage AS k
JOIN information_schema.referential_constraints AS r
  ON r.constraint_schema = k.constraint_schema
 AND r.constraint_name = k.constraint_name
 AND r.table_name = k.table_name
WHERE k.table_schema = DATABASE()
  AND k.referenced_table_name IS NOT NULL
  AND k.table_name IN (
    'social_accounts', 'movie_credits', 'user_genre_preferences',
    'user_person_preferences',
    'movie_lists', 'movie_list_items', 'user_follows', 'movie_nights',
    'movie_night_participants', 'movie_night_candidates', 'movie_night_votes',
    'discussion_rooms', 'discussion_messages', 'calendar_sync_events'
  )
ORDER BY table_name, column_name;

-- New feature tables start empty until their feature flows create records.
SELECT 'people' AS table_name, COUNT(*) AS records FROM people
UNION ALL SELECT 'movie_credits', COUNT(*) FROM movie_credits
UNION ALL SELECT 'social_accounts', COUNT(*) FROM social_accounts
UNION ALL SELECT 'movie_lists', COUNT(*) FROM movie_lists
UNION ALL SELECT 'user_follows', COUNT(*) FROM user_follows
UNION ALL SELECT 'movie_nights', COUNT(*) FROM movie_nights
UNION ALL SELECT 'discussion_rooms', COUNT(*) FROM discussion_rooms
UNION ALL SELECT 'calendar_sync_events', COUNT(*) FROM calendar_sync_events;
