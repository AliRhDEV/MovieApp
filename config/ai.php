<?php

/*
 * AI movie assistant and review summaries (S4-21).
 * The key lives only in .env / the pipeline variables, never in the code (BR-3).
 * With no key the features switch themselves off: the assistant shows a fallback
 * message and the movie page hides the summary card (FR-9).
 */

// openai (OpenAI API), gemini (Google Gemini API) or fake (tests and e2e).
// Adding a provider needs one new AiClient class.
$provider = env('AI_PROVIDER', 'openai');

return [

    'provider' => $provider,

    // Final defense: every provider reads ONLY its own key, model and address.
    // Switching AI_PROVIDER can never send one company's key to the other.
    'providers' => [
        'openai' => [
            'api_key' => env('OPENAI_API_KEY'),
            'model' => env('OPENAI_MODEL', 'gpt-4.1-mini'),
            'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
        ],
        'gemini' => [
            'api_key' => env('GEMINI_API_KEY'),
            'model' => env('GEMINI_MODEL', 'gemini-flash-latest'),
            'base_url' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
        ],
    ],

    'timeout' => (int) env('AI_TIMEOUT', 15),

    // Output tokens per call (NFR-3).
    'max_output_tokens' => 800,

    'limits' => [
        // Assistant questions («Ask», «Show me something else», «Do something») per member per day (FR-8).
        'per_member_daily' => (int) env('AI_MEMBER_DAILY_LIMIT', 20),
        // Confirmed actions (watchlist, rating, movie night) per member per day (final defense).
        'actions_per_member_daily' => (int) env('AI_ACTION_DAILY_LIMIT', 10),
        // Model calls per day for the whole app, summaries included (FR-8). Actions are not model calls.
        'app_daily' => (int) env('AI_APP_DAILY_LIMIT', 200),
    ],

    'actions' => [
        'expires_minutes' => 10, // a proposal must be confirmed within this time
        'max_invitees' => 10,    // names the assistant may invite in one movie night
    ],

    'assistant' => [
        'candidates' => 12, // real TMDB movies the model may choose from (FR-3)
        'picks' => 6,       // movies shown per answer (FR-4)
        'cache_minutes' => 60, // how long «Show me something else» keeps working
    ],

    'summaries' => [
        'min_reviews' => 3,  // fewer visible reviews: no card (FR-6)
        'max_reviews' => 30, // the most liked reviews are summarised (NFR-3)
        'max_words' => 60,
        'max_points' => 3,
    ],

];
