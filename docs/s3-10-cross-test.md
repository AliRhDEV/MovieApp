# S3-10 — Independent cross-test of Ahmad's Sprint 3 work

Owner: Hussein HEJAZI · Baseline: `dev` · Checks S3-03, S3-12, S3-13 and S3-14 · 29 November 2026

This branch contains tests and test materials only. The PHPUnit test uses an isolated SQLite database; the Postman collection is for a **local demo database only**. No production member data should be created or deleted for this task.

## 1. Cross-feature PHPUnit test

Ran `php artisan test --filter=Sprint3AhmadCrossFeatureTest` on 29 November 2026 (Hussein's Windows checkout): **PASS — 3 tests, 63 assertions, 6.01 seconds**. Console output was supplied by the tester; attach the pipeline run or screenshot to the Azure task if required.

| Journey | Expected evidence | Result |
|---|---|---|
| Privacy | A follower initially sees reviews and a public list on the profile and feed. Making the profile private hides both and shows the private notice. Making the profile public while activity is off reveals the bio and follower count, while the review and list stay hidden. | Pass — PHPUnit |
| Account deletion | Wrong password leaves the account, review and participation intact. Correct password removes the member, review, list, follows, participation and message and signs out the session. Another member's review, night and room remain. | Pass — PHPUnit |
| Discussion moderation | A member gets 403 from admin pages and cannot hide a message. An admin hides the message and closes the room. The member sees the moderator placeholder and cannot post. Restore and reopen work. | Pass — PHPUnit |

Full regression: `php artisan test` on Hussein's Windows checkout on 29 November 2026: **785 passed (3955 assertions), 2 incomplete, 0 failed; 142.85 seconds**. The incomplete cases in `Sprint3HusseinCrossFeatureTest` are explicitly labeled open defects for S3-07 FR-4 (invitee response after confirmation) and S3-08 BR-2 (declined member's vote still counts). This is a passing test command with two outstanding product defects, not an all-green suite. Tests use isolated SQLite and do not call TMDB or touch Supabase.

## 2. Postman collection

File: `postman/MovieApplication — Sprint 3 Privacy and Moderation.postman_collection.json`.

1. Start a **local** app on `http://127.0.0.1:8000`. Seed local demo users and discussions with `php artisan db:seed --class=Sprint2DemoSeeder` and `php artisan db:seed --class=Sprint3DemoSeeder` only when `.env` points to a disposable local database. **Never seed or run this collection against shared Supabase, staging or production.**
2. The current app requires two-factor authentication for admins outside automated tests. On this local disposable app only, set `SECURITY_ADMIN_TWO_FACTOR=false` in `.env`, then run `php artisan config:clear`. Restore it afterward. This leaves member/admin role checks active; PHPUnit verifies them independently.
3. Import the collection. Set `baseUrl` to your local server and the demo credentials if they differ from `demo-admin@example.test`, `demo-user-02@example.test`, and `password`. Clear Postman's cookies for `127.0.0.1` and clear its `tempEmail` collection variable before each rerun. Use Collection Runner so the saved CSRF, room, message and member IDs flow to later requests.
4. It registers a disposable member, checks a rejected privacy setting and a private profile, checks a member's admin 403, hides/restores a demo message, closes/reopens its room, and deletes **only** the disposable account. The first local run on 29 November 2026 reported **37 passed, 1 failed, 0 errors** because a test expected particular English words in HTML validation feedback. The collection now checks the JSON 422 response and `errors.is_profile_public` instead. The local rerun at 21:37 Beirut time reported **38 passed, 0 failed, 0 skipped, 0 errors** (one iteration; 6.14 seconds). The screenshot showed the invalid privacy request returning 422 and both related assertions passing.

The mutation requests disable automatic redirects so the collection can check Laravel's 302 responses. If a request fails, record its name, response status, expected status and body without copying session cookies or passwords into a Bug.

## 3. S3-14 browser suite

The latest project includes five Playwright journeys under `e2e/` and `playwright.config.ts`. It runs on isolated `database/e2e.sqlite`, prepared by `e2e/prepare.php`. Its README says the sixth admin review/discussion moderation journey is pending; this is a **coverage gap to report to Ahmad** if it remains absent when S3-14 is ready for review.

Ran locally from a checkout with PHP, Node and Chromium installed:

```bash
npm ci
npx playwright install chromium
npm run e2e
npm run e2e
npm run e2e
```

All three local runs passed all five tests without retries. The first run was supplied as a terminal screenshot; runs 2 and 3 were supplied as terminal text. Check the Azure PR/pipeline Playwright job for the same commit. Its run link and result are **pending**.

| Run | Commit | Passed | Failed | Retried/flaky | Evidence |
|---|---|---:|---:|---|---|
| Local 1 | Not supplied | 5 | 0 | 0 | Terminal screenshot, 1.2 minutes |
| Local 2 | Not supplied | 5 | 0 | 0 | Terminal text, 36.2 seconds |
| Local 3 | Not supplied | 5 | 0 | 0 | Terminal text, 35.0 seconds |
| Pipeline | | | | | |

## 4. Staging, production and rollback rehearsal

Use throwaway staging members only. Do not perform account deletion or moderation on production. Current URLs from the project README:

- Staging: `https://movieapp-g5-staging-bqgfdbh4f9fygshe.spaincentral-01.azurewebsites.net`
- Production: `https://movieapp-g5-prod-bqgtgwd4emcfdthn.spaincentral-01.azurewebsites.net`

These URLs could not be reached from this review environment, so the live checks below remain **pending**. Record response status, date/time and screenshot or pipeline run link for each. Check desktop and 390 px layouts for login, profile privacy and discussion moderation on staging.

| Check | Expected | Staging | Production |
|---|---|---|---|
| `GET /up` | 200 | Pending | Pending |
| Login page and throwaway member login | Page loads and login succeeds | Pending | Login page only; no production test member |
| TMDB movie page (for example `/movies/27205`) | Movie details load when signed in | Pending | Pending |
| Google sign-in | Safe return to the app with a throwaway staging account | Pending | Not exercised |
| Unknown URL with `APP_DEBUG=false` | 404; no stack trace or environment secrets | Pending | Pending |
| Admin hides a message, closes a room; member checks | Placeholder and forbidden post | Pending | Not exercised |
| Staging rollback rehearsal | Previous green `dev` deployment ZIP restored, `/up` healthy, current build redeployed | Pending | Not applicable |

The README's rollback procedure redeploys a previous pipeline application's ZIP. It **does not reverse migrations**: check schema compatibility first. Rehearse on staging with the deployment owner, then redeploy the intended current build. Record both Azure pipeline run IDs and `/up` results. Do not roll back production for this cross-test.

## 5. Defects and completion

If a check fails, create one Azure Bug linked to S3-03, S3-12, S3-13 or S3-14. Include the commit, environment, exact steps, expected/actual result, safe evidence and pipeline link. Record it here; do not edit Ahmad's application code on this test branch.

| Ticket | Bug ID | Reproduction / evidence | Owner | State |
|---|---|---|---|---|
| S3-14 | Pending triage | README says admin moderation E2E journey is pending in the supplied snapshot. Confirm on current `dev` and link a Bug if still absent. | Ahmad | Open check |

**Completion gate:** cross-feature PHPUnit green; local Postman collection green; E2E run three times and verified in CI; staging/production checks documented; staging rollback rehearsed; each failure linked to a Bug. These manual and external steps have not yet been claimed as passed.
