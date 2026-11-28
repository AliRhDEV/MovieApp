<?php

/*
| Movie search options, kept in ONE place.
| The validation rules in MovieController and the dropdowns on the movies page
| both read from here, so they can never disagree.
|
| Genre ids are TMDB's own (GET /genre/movie/list). They have been stable for years,
| so they are stored locally instead of being fetched on every request.
*/

return [

    'genres' => [
        28 => 'Action',
        12 => 'Adventure',
        16 => 'Animation',
        35 => 'Comedy',
        80 => 'Crime',
        99 => 'Documentary',
        18 => 'Drama',
        10751 => 'Family',
        14 => 'Fantasy',
        36 => 'History',
        27 => 'Horror',
        10402 => 'Music',
        9648 => 'Mystery',
        10749 => 'Romance',
        878 => 'Science Fiction',
        53 => 'Thriller',
        10752 => 'War',
        37 => 'Western',
        10770 => 'TV Movie',
    ],

    // ISO 639-1 codes for the "Original language" filter.
    'languages' => [
        'en' => 'English',
        'fr' => 'French',
        'ar' => 'Arabic',
        'es' => 'Spanish',
        'ja' => 'Japanese',
        'ko' => 'Korean',
        'hi' => 'Hindi',
    ],

    // TMDB sort_by values for the "Sort by" filter.
    'sorts' => [
        'popularity.desc' => 'Most popular',
        'vote_average.desc' => 'Highest rated',
        'primary_release_date.desc' => 'Newest first',
        'primary_release_date.asc' => 'Oldest first',
    ],

    // Minimum TMDB rating choices.
    'ratings' => [5, 6, 7, 8, 9],

    // How long (seconds) a successful TMDB response is cached, by endpoint prefix.
    // 'upcoming' is not a real TMDB path: it is an override key for upcomingMovies(),
    // which otherwise shares discoverMovies()'s 'discover/movie' path (S3-40, FR-2).
    'cache_ttl' => [
        'movie/' => 60 * 60 * 24,   // 24h: details
        'person/' => 60 * 60 * 24,  // 24h
        'search/' => 60 * 10,       // 10 min
        'discover/' => 60 * 30,     // 30 min
        'upcoming' => 60 * 60,      // 1h
        'trending/' => 60 * 60 * 6, // 6h: guest landing page strip (S4-17)
    ],

    // How many days a successful TMDB response is kept as a stale fallback after its
    // normal cache entry expires, so a TMDB outage can still show old data (S3-40, FR-4).
    'stale_ttl_days' => 7,

    // Regions TMDB can return watch-provider data for (S3-37). One source for the
    // request validation and the "Country" select (BR-2); LB is the default.
    'regions' => [
        'LB' => 'Lebanon',
        'FR' => 'France',
        'US' => 'United States',
        'AE' => 'United Arab Emirates',
        'SA' => 'Saudi Arabia',
        'GB' => 'United Kingdom',
    ],

];
