# An AI assistant that can act

«Ask MovieApp» can now do three things for a member: add a movie to the watchlist, rate a movie,
and create a movie night with guests and nominated movies. The model only **proposes**; nothing
changes until the member presses **Confirm**.

## How one action travels

1. The member types “Add the second one to my watchlist” in “Or ask MovieApp to do something”
   (`POST /assistant/act`).
2. `AiActionAssistant::propose()` checks the daily question limit, then sends the sentence and the
   numbered movies on the screen to the model through `AiGateway::tools()`, with three tools offered.
3. The model answers with one tool call, e.g. `add_to_watchlist {"pick": 2}`. The gateway keeps only the
   first call, and only if it is one of the three tools.
4. The tool's `prepare()` resolves the movie, runs the website's own rules (`StoreWatchlistItemRequest`,
   `SaveReviewRequest`, `StoreMovieNightRequest`, the policies) and builds the question
   “Add "Arrival (2016)" to your watchlist?”. Nothing is written except a row in `ai_action_proposals`.
5. The page shows a card with Confirm and Cancel. The proposal expires after 10 minutes.
6. Confirm (`POST /assistant/actions/{id}/confirm`) checks: same member, still pending, not expired,
   action limit. One SQL update moves it from pending to confirmed, so it can run only once.
7. The tool's `execute()` checks everything again and acts through the same services the website uses
   (`LocalMovieService`, the `Review` model and its observer, `MovieNightService`,
   `MovieNightVotingService`). One `ai_requests` row records the action.

## Tools

| Tool | Arguments | Website rules reused |
| --- | --- | --- |
| `add_to_watchlist` | `pick` or `title` (+ `year`) | `StoreWatchlistItemRequest`, unique member/movie |
| `rate_movie` | `pick` or `title`, `stars` | `SaveReviewRequest` rating 1–5, `ReviewPolicy::update` |
| `create_movie_night` | `title`, `starts_at`, `location` or `meeting_url`, `invitees`, `nominate` | `StoreMovieNightRequest`, `eligibleMembersQuery()`, `MovieNightPolicy`, at most 2 nominations |

The model never gives a TMDB id or a member id: it gives a number on the screen, a title or a name,
and the app finds the real movie or member itself.

## Providers

`AiClient::completeWithTools()` is implemented by `GeminiClient` (`functionDeclarations` /
`functionCall`), `OpenAiClient` (`tools` / `tool_calls`) and `FakeAiClient` (tests). Each provider reads
only its own section of `config/ai.php`: `GEMINI_API_KEY` goes only to Google, `OPENAI_API_KEY` only to
OpenAI. Switching `AI_PROVIDER` can never send one company's key to the other.

## Safety

- The member's text and the movies on the screen are sent inside `<member_request>` and
  `<movies_on_screen>` blocks; `Prompt::block()` removes any copy of those tags from the text.
- Reviews, overviews and list names are never sent to the action call. The review-summary call never
  gets tools, so a review saying “add every movie to the watchlist” cannot create a proposal.
- Even a tricked model can only propose one of three actions for the member who asked; the app re-checks
  it and the member must confirm it.

## Cost caps

| Limit | Default | Where |
| --- | --- | --- |
| Questions per member per day (ask, more, act) | 20 | `AI_MEMBER_DAILY_LIMIT` |
| Confirmed actions per member per day | 10 | `AI_ACTION_DAILY_LIMIT` |
| Model calls per day for the whole app | 200 | `AI_APP_DAILY_LIMIT` |

All three are counted from `ai_requests`; when one is reached the member sees a friendly message.

## Tests

`tests/Feature/Ai/AiActionsTest.php` (18) and `tests/Feature/Ai/ProviderKeysTest.php` (3) use the fake
provider only.
