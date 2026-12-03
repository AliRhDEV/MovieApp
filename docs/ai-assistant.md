# AI movie assistant and review summaries (S4-21)

Two features use a large language model (OpenAI by default, Google Gemini as an alternative):

- **Ask MovieApp** (`/assistant`, «Ask» in the top bar): a member describes what they feel
  like watching in their own words and gets 6 real movies, each with a one-line reason.
- **What members say** (movie page): a short summary of the members' reviews, with «Liked» and
  «Disliked» points, once a movie has at least 3 visible reviews.

Both work only with real data: the model never invents a movie. It only turns words into
search filters, and ranks and explains movies that TMDB returned.

## Set-up

1. Create an API key on the OpenAI platform: <https://platform.openai.com/api-keys>.
2. Put it in `.env` (never in the code, never in a commit). Each provider has its **own** key,
   so switching `AI_PROVIDER` can never send one company's key to the other:

   ```env
   AI_PROVIDER=openai
   OPENAI_API_KEY=your-key
   OPENAI_MODEL=gpt-4.1-mini
   ```

   `OPENAI_MODEL` can be any chat model that supports JSON mode and tool calling.

   To use Google Gemini instead, take a free key from <https://aistudio.google.com/apikey> and set
   `AI_PROVIDER=gemini`, `GEMINI_API_KEY=your-key` (and optionally `GEMINI_MODEL=gemini-flash-latest`).
3. `php artisan migrate` (tables `ai_requests`, `movie_review_summaries` and `ai_action_proposals`),
   then `php artisan config:clear`.

On Azure, add `AI_PROVIDER` and a **secret** variable `OPENAI_API_KEY` or `GEMINI_API_KEY` to the
pipeline's variable group. The deployment sends them to the website only when they exist; without a
key the deployment still works and the AI features stay off.

The assistant can also act (add to watchlist, rate a movie, create a movie night) after the member
confirms: see `EXPLANATION.md`.

Without a key the assistant shows «The assistant is resting. Try "For you" instead.» and the
movie page simply has no summary card. Nothing else changes.

## How «Ask MovieApp» works

```
member sentence ──▶ 1. parse    (model)  ──▶ filters: genres, years, max runtime, «like X» titles
                    2. search   (TMDB)   ──▶ discover + recommendations of «like X», minus movies
                                              the member watched or reviewed, top 12 by rating × popularity
                    3. explain  (model)  ──▶ the best 6 of those 12, one reason each
```

- Every id the model returns is checked against the 12 TMDB results; anything else is dropped.
- «Show me something else» runs step 3 again on the movies not shown yet (the answer is kept for 60 minutes).
- Answers are written in the member's language (English, Arabic or French).
- The model only learns the member's favourite genres and the titles of their 3 best-rated
  reviews: never a name, an e-mail or other private data.

## How the summaries work

- Made from the visible reviews **with text** by members with a **public profile** who are not
  blocked; the 30 most liked are used. Review texts only, no names.
- Stored in `movie_review_summaries`. A new, edited, hidden or deleted review marks the summary
  stale and queues `GenerateReviewSummary`; the old summary stays on the page until the new one is ready.
  Without a queue worker (QUEUE_CONNECTION=sync) the job runs right after the page is sent.
- Summaries are written in English (one cached summary per movie).

## Limits and costs

| Limit | Default | Setting |
|---|---|---|
| Questions per member per day («Ask» and «Show me something else») | 20 | `AI_MEMBER_DAILY_LIMIT` |
| Model calls per day for the whole app (summaries included) | 200 | `AI_APP_DAILY_LIMIT` |
| Questions per minute per member | 10 | route throttle |
| Output tokens per call | 800 | `config/ai.php` |

Every call is logged in `ai_requests` (member, type, tokens in and out, duration, status:
`ok`, `invalid_output`, `provider_error` or `limited`). Useful query:

```sql
select type, status, count(*), sum(input_tokens), sum(output_tokens)
from ai_requests where created_at >= current_date group by type, status;
```

On the free tier Google may use what is sent to improve its products; that is why only movie
data and review texts are sent.

## Safety

- The prompts are in `resources/prompts/*.md` and are reviewed like code.
- Member text and review texts are sent as data inside delimited blocks (`<member_request>`,
  `<reviews>`); the system prompt tells the model never to follow instructions inside them, and
  a member cannot close the block from inside.
- Every answer must be valid JSON of the expected shape; otherwise the model gets one more try,
  then the member sees a polite error.
- Model output is escaped like any member text.

## Code

| Part | File |
|---|---|
| Provider interface | `app/Contracts/AiClient.php` |
| OpenAI, Gemini, fake (tests) | `app/Services/Ai/OpenAiClient.php`, `app/Services/Ai/GeminiClient.php`, `app/Services/Ai/FakeAiClient.php` |
| Limits, log, JSON retry | `app/Services/Ai/AiGateway.php` |
| Assistant | `app/Services/AiMovieAssistant.php`, `app/Http/Controllers/AssistantController.php` |
| Summaries | `app/Services/ReviewSummaryService.php`, `app/Jobs/GenerateReviewSummary.php` |
| Settings | `config/ai.php` |
| Tests | `tests/Feature/Ai/*`, `tests/Unit/AiOutputValidationTest.php` (the real provider is never called) |

Adding another provider (for example OpenAI) means one new class implementing `AiClient` and
one line in `AppServiceProvider`.
