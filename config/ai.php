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

    'api_key' => env('AI_API_KEY', $provider === 'gemini' ? env('GEMINI_API_KEY') : env('OPENAI_API_KEY')),

    // A small, fast model for every call (NFR-3). Any model name of the chosen provider works here.
    'model' => env('AI_MODEL', $provider === 'gemini' ? 'gemini-flash-latest' : 'gpt-4.1-mini'),

    'base_url' => env('AI_BASE_URL', $provider === 'gemini'
        ? 'https://generativelanguage.googleapis.com/v1beta'
        : 'https://api.openai.com/v1'),

    'timeout' => (int) env('AI_TIMEOUT', 15),

    // Output tokens per call (NFR-3).
    'max_output_tokens' => 800,

    'limits' => [
        // Assistant questions («Ask» and «Show me something else») per member per day (FR-8).
        'per_member_daily' => (int) env('AI_MEMBER_DAILY_LIMIT', 20),
        // Model calls per day for the whole app, summaries included (FR-8).
        'app_daily' => (int) env('AI_APP_DAILY_LIMIT', 200),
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
