-- Run in MySQL Workbench after php artisan migrate:fresh --seed
USE movie_discovery;

-- Expected local counts: roles 2, users 7, genres 6, movies 10,
-- movie_genre 20, reviews 30, watchlist_items 18, watch_history 12.
SELECT 'roles' AS table_name, COUNT(*) AS row_count FROM roles
UNION ALL SELECT 'users', COUNT(*) FROM users
UNION ALL SELECT 'genres', COUNT(*) FROM genres
UNION ALL SELECT 'movies', COUNT(*) FROM movies
UNION ALL SELECT 'movie_genre', COUNT(*) FROM movie_genre
UNION ALL SELECT 'reviews', COUNT(*) FROM reviews
UNION ALL SELECT 'watchlist_items', COUNT(*) FROM watchlist_items
UNION ALL SELECT 'watch_history', COUNT(*) FROM watch_history;

-- Check that users have roles and reviews point to the correct movies.
SELECT u.name AS user_name, r.name AS role_name
FROM users AS u
JOIN roles AS r ON r.id = u.role_id
ORDER BY u.id;

SELECT m.title AS movie_title, u.name AS reviewer, rev.rating
FROM reviews AS rev
JOIN movies AS m ON m.id = rev.movie_id
JOIN users AS u ON u.id = rev.user_id
ORDER BY m.id, u.id
LIMIT 12;
