# AI log

## 1. The app's own AI calls during Part B

Every model call and every confirmed action is one row of `ai_requests`. Export after the Part B tries:

| Time | Type | Input tokens | Output tokens | Duration (ms) | Status |
| --- | --- | --- | --- | --- | --- |
| | assistant_act | | | | ok |
| | action_add_to_watchlist | 0 | 0 | 0 | ok |

Total tokens: <sum>. Calls refused by a limit: <count of status = limited>.

## 2. How AI tools were used while building

<Write here what the team used, for which part, and what you checked yourselves — or delete this
section if the doctor only asked for part 1.>
To fill part 1, this query lists the rows (run it with php artisan tinker):
App\Models\AiRequest::whereDate('created_at', today())->orderBy('id')->get(['created_at', 'type', 'input_tokens', 'output_tokens', 'duration_ms', 'status']);
