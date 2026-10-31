USE movie_discovery;

SELECT 'users' AS table_name, COUNT(*) AS rows_found FROM users
UNION ALL SELECT 'blocked_users', COUNT(*) FROM users WHERE is_blocked = 1
UNION ALL SELECT 'real_tmdb_movies', COUNT(*) FROM movies WHERE tmdb_id IN
  (550, 27205, 155, 238, 680, 13, 603, 157336, 597, 98, 105,
   120, 121, 122, 11, 1891, 1892, 24428, 299534, 284054)
UNION ALL SELECT 'reviews', COUNT(*) FROM reviews
UNION ALL SELECT 'watchlist_items', COUNT(*) FROM watchlist_items
UNION ALL SELECT 'public_lists', COUNT(*) FROM movie_lists WHERE is_public = 1
UNION ALL SELECT 'private_lists', COUNT(*) FROM movie_lists WHERE is_public = 0
UNION ALL SELECT 'list_items', COUNT(*) FROM movie_list_items
UNION ALL SELECT 'follows', COUNT(*) FROM user_follows
UNION ALL SELECT 'review_likes', COUNT(*) FROM review_likes
UNION ALL SELECT 'notifications', COUNT(*) FROM notifications;
