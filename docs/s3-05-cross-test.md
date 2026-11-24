# S3-05 — Cross-test of Hussein's Sprint 3 work (S3-06 to S3-09)

| | |
|---|---|
| **Tester** | Ali RAHAL |
| **Owner of the tickets** | Hussein HEJAZI |
| **Date** | 24 Nov 2026 |
| **Code tested** | `dev` at `f697e62` (S3-06 PR 49, S3-07 PR 70, S3-08 PR 71, S3-09 PR 51 merged) |
| **Environment** | PHP 8.3, in-memory SQLite (PHPUnit); `php artisan serve` with `migrate:fresh --seed` + `DemoSeeder` (Postman) |

Only tests, the Postman collection and this report were added. No production code was changed (BR-1).

## Summary

| Ticket | PHPUnit journeys | Postman | Manual | Verdict |
|---|---|---|---|---|
| S3-06 Schema, demo data, ERD | ✅ pass | — | ✅ ERD = schema | **Pass** |
| S3-07 Invitations | ✅ pass | ✅ folders 1–2, 4, 7, 10 | to do (see checklist) | **Pass with defects D-1, D-3** |
| S3-08 Candidates and voting | ✅ pass | ✅ folders 3–8 | to do (see checklist) | **Pass with defect D-2** |
| S3-09 Sentiment | ✅ pass | ✅ folder 9 (1 request needs a TMDB token) | to do (see checklist) | **Pass** |

## 1. PHPUnit — `tests/Feature/Sprint3HusseinCrossFeatureTest.php` (FR-1)

Run: `php artisan test --filter=Sprint3HusseinCrossFeatureTest` — **5 passed, 3 incomplete (open defects), 0.7 s** (NFR-1: < 10 s).

| Journey | Result |
|---|---|
| (a) S3-06 columns exist (`movie_nights`, `movie_night_participants`, `discussion_room_members`, `discussion_messages`) | ✅ |
| (a) Demo seed run twice → identical counts (nights, participants, candidates, votes, rooms, messages, reviews, users) | ✅ |
| (b) Host creates a night → invites 02 and 03 («2 members invited.», `invited_by` = host) → member with no follow link refused → 02 accepts, 03 declines → stranger and host cannot answer (403) → Inception proposed twice («already proposed») → declined 03 cannot propose (403) → open with one candidate refused → second candidate → vote opened → 02 changes vote (one row) → 03 cannot vote (403) → 1–1 tie: close without winner refused, tie broken with Interstellar → `confirmed`, `selected_movie_id` = Interstellar → no more votes → events `MemberInvitedToMovieNight` ×2, `MovieNightResponseChanged` ×2, `MovieNightVotingOpened`, `MovieNightConfirmed` | ✅ |
| (b) Removing an invitee deletes their vote; a participant of another night → 404 | ✅ |
| (c) Review created (positive) → edited (negative) → admin hides it → sentiment kept, gone from `?sentiment=negative`; `?sentiment=angry` → validation error | ✅ |
| Defect checks D-1, D-2, D-3 | ⚠️ incomplete — they become normal passing tests once fixed |

## 2. Postman — `postman/MovieApplication — Sprint 3 Movie Nights and Sentiment.postman_collection.json` (FR-2)

10 folders, **73 requests**, same CSRF pattern as Hussein's S2-32 collection (collection script reads `_token` from every HTML page; redirects not followed). No hard-coded ids: the night id comes from the `Location` header, member, participant and candidate ids from the night page. Variables: `baseUrl`, `hostEmail`, `guest02Email`, `strangerEmail`, `password` (NFR-2). Guest POSTs: 1.

Run on 24 Nov 2026 (`migrate:fresh --seed`, `db:seed --class=DemoSeeder`, `php artisan serve`): **72 passed, 0 failed, 1 not run** — «Movie page filtered to positive reviews» needs `TMDB_READ_ACCESS_TOKEN` (the movie page calls TMDB).

Negative cases covered: 403 (host answers own night, pending guest proposes, guest opens/closes the vote, stranger views/answers/votes), 404 (unknown night, unknown participant), validation (unknown member, invalid answer, invalid `tmdb_id`, closing time after the start, candidate of another night, tie without winner, unknown sentiment), double proposal, vote change without a second row, actions after confirmation, guests sent to `/login`.

## 3. ERD vs real schema (FR-5)

`docs/erd-sprint3.dot` compared with the migrated database (`pragma foreign_key_list` on every table, same result as `php artisan db:show`):

| Check | Result |
|---|---|
| Tables in the database but not in the ERD (framework tables excluded) | none |
| Tables in the ERD but not in the database | none |
| Foreign keys in the database but not drawn | none |
| Foreign keys drawn but not in the database | none |
| Foreign keys | **45 = 45** ✅ |

## 4. Manual checklist (desktop and 390 px)

To run in the browser by the tester; screenshot required for each failure (FR-3).

| # | Check | Desktop | 390 px | Date | Tester |
|---|---|---|---|---|---|
| M-1 | Night page: participants grouped Going / Maybe / Invited, no answer / Can't go with coloured pills | to do | to do | | Ali |
| M-2 | Invite form: search box, checkboxes with avatars, «Invite selected» | to do | to do | | Ali |
| M-3 | Answer buttons: three buttons, current one highlighted | to do | to do | | Ali |
| M-4 | Candidates: poster, title, proposer, «n votes (x%)» bar, «Your vote» badge | to do | to do | | Ali |
| M-5 | Tie-break form lists only the tied movies; «We are watching» card links to the movie | to do | to do | | Ali |
| M-6 | Cancelled night: participant list read-only, no forms | to do | to do | | Ali |
| M-7 | Movie page sentiment filter chips and counts (S3-09) | to do | to do | | Ali |

## 5. Defects found (FR-4)

Each defect is reproduced by a test in `Sprint3HusseinCrossFeatureTest` and is to be logged as a Bug linked to its ticket.

### D-1 — S3-07: an invitee cannot change their answer once the night is confirmed
- **Severity:** medium · **Ticket:** S3-07 FR-4 · **Azure Bug:** _to be created_
- **Steps:** host confirms a night (vote closed) → an invitee who answered «Going» presses «Can't go».
- **Expected:** answer changes — FR-4: «it can be changed **until the night starts**».
- **Actual:** refused with «This movie night has started or is no longer open for invitations and replies.» `MovieNightService::respond()` uses `assertOpen()`, which only allows `planning` and `voting`.
- **Test:** `test_defect_s3_07_invitee_cannot_change_answer_after_confirmation`

### D-2 — S3-08: the vote of a member who then answers «Can't go» still counts
- **Severity:** medium · **Ticket:** S3-08 BR-2 · **Azure Bug:** _to be created_
- **Steps:** invitee answers «Going» → votes for a candidate → changes the answer to «Can't go».
- **Expected:** BR-2 — only accepted and maybe participants vote, so the vote should be removed (or not counted).
- **Actual:** the vote row stays and is counted in the results and when the host closes the vote.
- **Test:** `test_defect_s3_08_vote_of_a_member_who_then_declines_still_counts`

### D-3 — S3-07: «1 members invited.»
- **Severity:** low (text) · **Ticket:** S3-07 FR-1 · **Azure Bug:** _to be created_
- **Steps:** invite exactly one member.
- **Expected:** «1 member invited.»
- **Actual:** «1 members invited.»
- **Test:** `test_defect_s3_07_single_invitation_message_grammar`

## 6. Observations (no bug, for the owner to decide)

- **Removing an invitee after confirmation** is refused (`assertOpen`). FR-5 sets no time limit; probably fine, but worth confirming.
- **«1 votes (100%)»** on candidate cards: same plural issue as D-3 in `results.blade.php`.
- **Demo data vs S3-08 §10:** the seeded «Classics Vote» has 2 voters (01 → Inception, 02 → Interstellar, a 1–1 tie); the ticket example has 3 voters and Interstellar winning 2–1.
- **`removeCandidate()`** compares ids with `===` without `(int)` casts, unlike the policy. It works on PHP 8.1+, but the policy (`propose`) would be the more consistent place for this rule.
