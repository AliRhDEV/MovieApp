# S3-20 — Cross-test of Ali's Sprint 3 work

Owner: Mohamadmehdi CHAMAS (Mahdi) · Tickets checked: S3-01 (watchlist), S3-02 (movie nights), S3-04 (README/release notes), S3-11 (discussion rooms) · Branch: `MAHDI/S3-20-cross-test-ali`

This report follows the ticket's test plan: a PHPUnit cross-feature test, a Postman collection, a manual two-browser chat check, and a README quick-start run on a clean clone. Each row below will be filled in as that step is run; steps that need a live server or a second machine are marked **pending** until done.

## 1. Feature test — `tests/Feature/Sprint3AliCrossFeatureTest.php`

| # | Step | Expected | Actual | Evidence |
|---|---|---|---|---|
| 1 | Add Inception from the movie page, add Dune: Part Two from search, re-add Inception | Each appears once on `/watchlist`; the repeat add is a no-op | _pending PHPUnit run_ | |
| 2 | Mark Inception watched, then view `/history` | Inception leaves the watchlist and appears in history | _pending_ | |
| 3 | Remove Dune: Part Two by movie id | Watchlist is empty; the `movies` row is kept | _pending_ | |
| 4 | Host creates and edits a movie night | Night exists with the edited title; status stays `planning` | _pending_ | |
| 5 | A stranger opens, edits, cancels the night | 403 on all three; night unchanged | _pending_ | |
| 6 | Host cancels the night | Status `cancelled`, `cancelled_at` set, moves from Hosting to the Past tab | _pending_ | |
| 7 | Create a public and a private discussion room on Inception | Both created; the private one has only its creator as a member | _pending_ | |
| 8 | A non-member opens / polls the private room | 403 on both | _pending_ | |
| 9 | Two members post in the private room, then poll `?after=0` | Both messages returned, oldest first | _pending_ | |
| 10 | A non-author tries to delete another member's message | 403; the author can delete their own | _pending_ | |
| 11 | Close the room, a member tries to post | 403 | _pending_ | |

Run with: `php artisan test --filter=Sprint3AliCrossFeatureTest`

## 2. Postman — `postman/MovieApplication — Sprint 3 Watchlist, Nights and Discussions.postman_collection.json`

Covers `watchlist.store`/`watchlist.remove`, `movie-nights.*` and `discussions.*` (including the `GET /discussions/{room}/messages?after=` polling endpoint, reading the last seen id from the previous response) against a running `php artisan serve`, using the ticket's example members (`demo-user-05` host, `demo-user-06` follower, `demo-user-07` stranger) and Inception (27205). Includes the negative cases from AC-1/AC-2: unknown tmdb id, a stranger on someone else's night, a non-member on a private room, an unknown night id.

Run with the Postman Collection Runner (or `newman run "postman/MovieApplication — Sprint 3 Watchlist, Nights and Discussions.postman_collection.json"`) against `http://127.0.0.1:8000` with the demo seed loaded.

| Result | Pass / fail | Notes |
|---|---|---|
| _pending run_ | | |

## 3. Manual two-browser chat check (FR-3)

| Check | Expected | Actual |
|---|---|---|
| Post a message in browser A, watch browser B | Appears within 5 s via polling | _pending_ |
| Type `<img src=x onerror=alert(1)>` as a message body | Shown as plain text, not executed (the client writes it with `textContent`) | _pending_ |
| Switch away from the tab for 30 s, then back | Polling stops while hidden and resumes on return (check the Network tab) | _pending_ |
| Re-run at 390 px width | Chat layout and the injection-string check both hold | _pending_ |

## 4. README quick start on a clean clone (FR-4)

**Blocked for now**: S3-04 ("Final README, user guide and release notes") is still `To Do` on the board, assigned to Ali — there is no updated README to run yet. This step will be run once S3-04 merges into `dev`, timed end to end on a second machine, and any broken step reported here with a linked bug.

| Step | Time | Broken step (if any) |
|---|---|---|
| _pending S3-04_ | | |

## 5. Bugs filed

None yet — filed here as `Bug #<id> — <ticket> — <one line>` once the above steps surface a real defect, each linked to its ticket (S3-01 / S3-02 / S3-04 / S3-11) in Azure Boards.

## Scope note

Per BR-1, only tests, the Postman collection and this doc change in `MAHDI/S3-20-cross-test-ali` — no fixes. Any defect found gets a linked Bug for Ali, not a patch here.
