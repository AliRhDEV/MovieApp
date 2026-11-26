# S3-20 — Cross-test of Ali's Sprint 3 work

Owner: Mohamadmehdi CHAMAS (Mahdi) · Tickets checked: S3-01 (watchlist), S3-02 (movie nights), S3-04 (README/release notes), S3-11 (discussion rooms) · Branch: `MAHDI/S3-20-cross-test-ali`

This report follows the ticket's test plan: a PHPUnit cross-feature test, a Postman collection, a manual two-browser chat check, and a README quick-start run on a clean clone. Steps that need a second machine are marked **pending** until done.

## 1. Feature test — `tests/Feature/Sprint3AliCrossFeatureTest.php`

**Result: 3/3 passed, 54 assertions** (`php artisan test --filter=Sprint3AliCrossFeatureTest`). No defects found.

| # | Step | Expected | Actual |
|---|---|---|---|
| 1 | Add Inception from the movie page, add Dune: Part Two from search, re-add Inception | Each appears once on `/watchlist`; the repeat add is a no-op | Matched |
| 2 | Mark Inception watched, then view `/history` | Inception leaves the watchlist and appears in history | Matched |
| 3 | Remove Dune: Part Two by movie id | Watchlist is empty; the `movies` row is kept | Matched |
| 4 | Host creates and edits a movie night | Night exists with the edited title; status stays `planning` | Matched |
| 5 | A stranger opens, edits, cancels the night | 403 on all three; night unchanged | Matched |
| 6 | Host cancels the night | Status `cancelled`, `cancelled_at` set, moves from Hosting to the Past tab | Matched |
| 7 | Create a public and a private discussion room on Inception | Both created; the private one has only its creator as a member | Matched |
| 8 | A non-member opens / polls the private room | 403 on both | Matched |
| 9 | Two members post in the private room, then poll `?after=0` | Both messages returned, oldest first | Matched |
| 10 | A non-author tries to delete another member's message | 403; the author can delete their own | Matched |
| 11 | Close the room, a member tries to post | 403 | Matched |

Full regression from the same branch: 572 passed, 3 pre-existing incomplete (unrelated). Pint: 5 pre-existing style issues, none in files this branch touches.

## 2. Postman — `postman/MovieApplication — Sprint 3 Watchlist, Nights and Discussions.postman_collection.json`

**Result: 52/52 passed, 0 errors** (Postman Collection Runner against `php artisan serve` with the demo seed loaded). No application defects found; two bugs were in the collection itself and are fixed in this branch (see Notes).

Covers `watchlist.store`/`watchlist.remove`, `movie-nights.*` and `discussions.*` (including the `GET /discussions/{room}/messages?after=` polling endpoint, reading the last seen id from the previous response) using the ticket's example members (`demo-user-05` host, `demo-user-06` follower, `demo-user-07` stranger) and Inception (27205). Includes the negative cases from AC-1/AC-2: unknown tmdb id, a stranger on someone else's night, a non-member on a private room, an unknown night id.

Run with the Postman Collection Runner (or `newman run "postman/MovieApplication — Sprint 3 Watchlist, Nights and Discussions.postman_collection.json"`) against `http://127.0.0.1:8000`, after seeding:
```
php artisan db:seed --class=Sprint2DemoSeeder
php artisan db:seed --class=Sprint3DemoSeeder
```

**Notes (collection fixes, not app defects):**
- An early run surfaced that Laravel regenerates the CSRF token right after login; a POST immediately after re-logging in as the host needs a prior page view to pick up the fresh token (added before "Host cancels the night").
- `DiscussionRoomPolicy::post` correctly requires room membership even for a public room — the follower must `POST .../join` before posting, which the collection was missing.
- The collection's first request now logs out whatever session Postman's cookie jar carried over from a previous run, so reruns don't silently continue as a stale user. On top of that, clearing cookies for `127.0.0.1` in Postman before a run is good practice for this collection, since it's a stateful, cookie-session API.

## 3. Manual two-browser chat check (FR-3)

| Check | Expected | Actual |
|---|---|---|
| Post a message in browser A, watch browser B | Appears within 5 s via polling | _pending_ |
| Type `<img src=x onerror=alert(1)>` as a message body | Shown as plain text, not executed (the client writes it with `textContent`) | _pending_ |
| Switch away from the tab for 30 s, then back | Polling stops while hidden and resumes on return (check the Network tab) | _pending_ |
| Re-run at 390 px width | Chat layout and the injection-string check both hold | _pending_ |

## 4. README quick start on a clean clone (FR-4)

**Blocked for now**: S3-04 ("Final README, user guide and release notes") is still `To Do` on the board, assigned to Ali — there is no updated README to run yet. This step will run once S3-04 merges into `dev`, timed end to end on a second machine, and any broken step reported here with a linked bug.

| Step | Time | Broken step (if any) |
|---|---|---|
| _pending S3-04_ | | |

## 5. Bugs filed

None — every journey in the feature test and the Postman collection passed against Ali's code as merged into `dev`. No defects found in S3-01, S3-02 or S3-11.

## Scope note

Per BR-1, only tests, the Postman collection and this doc change in `MAHDI/S3-20-cross-test-ali` — no fixes to Ali's code. Any defect found gets a linked Bug for Ali, not a patch here.
