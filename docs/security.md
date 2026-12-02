# Security (S3-34)

This page covers how MovieApplication protects accounts and pages: two-factor login, security headers, session timeout, and a review of every route's middleware, throttle and policy.

## 1. Two-factor login (TOTP)

**What it is.** Members can turn on a 6-digit code from an authenticator app (Google Authenticator, Microsoft Authenticator, and similar). Admins have to use it. Google and GitHub logins don't get the code step, because those providers run their own two-factor (FR-2).

**Package decision (NFR-1).** We use `pragmarx/google2fa` 8.0.3 for TOTP and `bacon/bacon-qr-code` 3.1.1 for the SVG QR code. Both versions are pinned in `composer.json`. We did not use Laravel Fortify: the app already has its own `AuthController`, and Fortify would replace the login, register and reset flows.

**Pieces.**

| Piece | Job |
|---|---|
| `App\Services\TwoFactorService` | Makes the secret, the `otpauth://` link and the QR SVG; checks codes; creates and uses up recovery codes |
| `TwoFactorController` | The profile card actions: enable, confirm, disable, regenerate codes |
| `TwoFactorChallengeController` | The code step at login (`/two-factor-challenge`) |
| `RequireAdminTwoFactor` middleware (`admin.two-factor`) | Sends admins without two-factor from every `/admin/*` page to the setup card |
| Migration `2026_11_20_000020_add_two_factor_to_users` | `two_factor_secret`, `two_factor_recovery_codes`, `two_factor_confirmed_at`, all nullable |

**Setup (FR-1).**

1. On `/profile/edit#two-factor`, the member clicks **Enable two-factor** and enters their password.
2. A secret is saved, but it isn't active yet. The card shows the QR code (`otpauth://totp/MovieApplication:<email>?secret=…&issuer=MovieApplication`) and the secret as text.
3. The member types a code from the app. If it is right, `two_factor_confirmed_at` is set and 8 recovery codes (`xxxxx-xxxxx`) are shown once.

**Login (FR-2).**

1. `POST /login` checks the email, the password and whether the account is blocked.
2. If two-factor is on, the member is **not** logged in yet. The session keeps `login.id`, `login.remember` and `login.at`, and the member is sent to `/two-factor-challenge`.
3. The challenge accepts a code, or a recovery code behind the "Use a recovery code" toggle (UI-1). On success it calls `Auth::login`, makes a new session ID and redirects.
4. The pending login is only valid for **10 minutes**, so an old session can't finish someone else's half-done login.
5. The code step has its own rate limiter, `two-factor`: **5 tries a minute** for each pending login and IP, and the 6th gets 429 (AC-6). It is a named limiter because a plain `throttle:5,1` shares its counter with `POST /login` for guests (see finding F-1).

**Rules.**

- **BR-1:** The secret is stored with the `encrypted` cast and the recovery codes with `encrypted:array`. Both are in the model's `$hidden`. Recovery codes are only shown right after setup or after regenerating.
- **BR-2:** A code is accepted for the current 30-second window ±1. The last used timestep is kept in the cache for 5 minutes (`two-factor.last-timestep.{id}`), so the same code can't be used twice.
- **FR-3:** Each recovery code works once. It is removed inside a transaction with `lockForUpdate`, so two requests at the same time can't both use it. Regenerating codes and disabling two-factor need the current password.

**Decision: password field instead of `password.confirm`.** The ticket's route contract asks for the `password.confirm` middleware. The app has no password-confirm page, and members who only use Google or GitHub have no password to type. So each action has a password field checked with `current_password:web`. Social-only accounts see a message explaining why the card is not available. The protection is the same: you can't change two-factor without knowing the password. Enabling also asks for the password, so someone at an unlocked computer can't attach their own phone to the account.

**Admins (FR-4).** `admin.two-factor` runs after `admin` on the whole admin group. It redirects to `/profile/edit#two-factor` with "Administrators must enable two-factor login." You can turn it off with `SECURITY_ADMIN_TWO_FACTOR=false` (`config/security.php`). The test suite turns it off in `phpunit.xml` so the older admin tests keep working. `TwoFactorTest` turns it back on to test it. On the shared Supabase Development database, demo-admin has to set up two-factor once, unless your local `.env` sets the flag to `false`.

## 2. Security headers (FR-5)

`App\Http\Middleware\SecurityHeaders` is added to the `web` group in `bootstrap/app.php`. That means every web page, redirect and error page gets these headers:

| Header | Value |
|---|---|
| `Content-Security-Policy` | see below |
| `Strict-Transport-Security` | `max-age=31536000`, **production only** (on HTTP it would lock browsers onto HTTPS for localhost) |
| `X-Frame-Options` | `DENY` |
| `X-Content-Type-Options` | `nosniff` |
| `Referrer-Policy` | `strict-origin-when-cross-origin` |
| `Permissions-Policy` | `camera=(), microphone=(), geolocation=()` |

**Content-Security-Policy.** The hosts come from `config/security.php`.

```
default-src 'self';
script-src 'self' 'nonce-{per request}';
style-src 'self' 'unsafe-inline' https://fonts.googleapis.com;
font-src 'self' https://fonts.gstatic.com;
img-src 'self' data: https://image.tmdb.org;
frame-src https://www.youtube-nocookie.com https://www.youtube.com;
connect-src 'self'; manifest-src 'self'; worker-src 'self';
object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'
```

- **Scripts (BR-3).** Scripts only run if they come from this site or carry the page's nonce. The nonce is made per request with `Vite::useCspNonce()`, and views print it with `Vite::cspNonce()`. The service-worker registration in `partials/head.blade.php` has it.
  - The CSP blocks inline `onsubmit`/`onclick` handlers, so the delete confirmations now use `data-confirm="…"`, handled by `public/js/confirm.js`.
  - The offline page's "Try again" button is now a plain link.
  - `tests/Unit/InlineScriptTest` fails if a view gets a `<script>` without a nonce or an `on…=` handler, and it says how to fix it.
- **Styles.** `'unsafe-inline'` stays in `style-src` because views use `style="…"` attributes (bar widths in charts, small spacing fixes) and nonces don't cover attributes. Inline styles can't run code, so the risk is small. Removing them is listed as F-4.
- **Trailers (AC-7).** YouTube embeds are allowed in `frame-src`.
- **`frame-ancestors 'none'`** together with `X-Frame-Options: DENY` stops other sites from framing our pages (clickjacking).

**NFR-3 (securityheaders.com grade A on production)** has not been measured yet. Check it after the production deploy. The six headers above are the ones the grade looks at.

## 3. Sessions (FR-6)

| Setting | Value | Effect |
|---|---|---|
| `SESSION_LIFETIME` | `120` | A session ends after **2 hours without a request** (idle timeout, not a fixed length) |
| `SESSION_EXPIRE_ON_CLOSE` | `false` | Closing the browser doesn't end the session by itself; the idle timeout does |
| "Remember me" on the login page | checkbox | Sets Laravel's long remember cookie, so a member who ticks it stays logged in after the idle timeout. On shared computers, don't tick it |

Both values are in `.env.example`, with comments. With two-factor on, "Remember me" is kept through the code step (`login.remember`).

## 4. Route review (FR-7)

The table lists every route the app registers, generated from the real router, so it matches the code at the time of this ticket. Framework routes (`/up`, `/storage/*`, `/_…`) are left out.

- **Middleware:** route middleware apart from `web`. All routes are in the `web` group, which gives them CSRF, sessions and the security headers.
- **Throttle:** `requests,minutes`, or the name of a rate limiter.
- **Policy / check:** the policy ability the controller checks. "(SomeRequest)" means the check is in that FormRequest's `authorize()`, and "rule" means it is a custom rule there.
  - "—" on a route with an `{id}` is safe when the controller looks the row up through the logged-in user (`$request->user()->watchlistItems()->findOrFail(...)`), as Watchlist does. Review likes check in a private method (`authorizeVisibleOtherReview`), and discussion messages check in the service (`DiscussionService::postMessage` calls `Gate::authorize('post')`).
  - Admin routes are protected by `admin` + `admin.two-factor` on the group, not per route.

| Method | Path | Middleware | Throttle | Policy / check | Action |
|---|---|---|---|---|---|
| GET | `/` | — | — | — | Closure |
| PATCH | `/admin/comments/{comment}/hide` | auth, admin, admin.two-factor | — | moderate | AdminCommentController@hide |
| PATCH | `/admin/comments/{comment}/restore` | auth, admin, admin.two-factor | — | moderate | AdminCommentController@restore |
| GET | `/admin/dashboard` | auth, admin, admin.two-factor | — | — | AdminDashboardController@index |
| GET | `/admin/discussions` | auth, admin, admin.two-factor | — | — | AdminDiscussionController@index |
| PATCH | `/admin/discussions/messages/{message}/hide` | auth, admin, admin.two-factor | — | — | AdminDiscussionController@hide |
| PATCH | `/admin/discussions/messages/{message}/restore` | auth, admin, admin.two-factor | — | — | AdminDiscussionController@restore |
| GET | `/admin/discussions/{room}` | auth, admin, admin.two-factor | — | — | AdminDiscussionController@show |
| PATCH | `/admin/discussions/{room}/close` | auth, admin, admin.two-factor | — | — | AdminDiscussionController@close |
| PATCH | `/admin/discussions/{room}/reopen` | auth, admin, admin.two-factor | — | — | AdminDiscussionController@reopen |
| GET | `/admin/movies` | auth, admin, admin.two-factor | — | — | AdminMovieController@index |
| DELETE | `/admin/movies/{movie}` | auth, admin, admin.two-factor | — | — | AdminMovieController@destroy |
| PUT | `/admin/movies/{movie}` | auth, admin, admin.two-factor | — | — | AdminMovieController@update |
| GET | `/admin/movies/{movie}/edit` | auth, admin, admin.two-factor | — | — | AdminMovieController@edit |
| GET | `/admin/reviews` | auth, admin, admin.two-factor | — | — | AdminReviewController@index |
| PATCH | `/admin/reviews/{review}/hide` | auth, admin, admin.two-factor | — | — | AdminReviewController@hide |
| PATCH | `/admin/reviews/{review}/restore` | auth, admin, admin.two-factor | — | — | AdminReviewController@restore |
| GET | `/admin/users` | auth, admin, admin.two-factor | — | — | AdminUserController@index |
| DELETE | `/admin/users/{user}` | auth, admin, admin.two-factor | — | check in controller | AdminUserController@destroy |
| PATCH | `/admin/users/{user}/block` | auth, admin, admin.two-factor | — | check in controller | AdminUserController@block |
| PATCH | `/admin/users/{user}/unblock` | auth, admin, admin.two-factor | — | — | AdminUserController@unblock |
| GET | `/auth/github` | guest | — | — | GitHubAuthController@redirect |
| GET | `/auth/github/callback` | guest | — | — | GitHubAuthController@callback |
| GET | `/auth/google` | guest | — | — | GoogleAuthController@redirect |
| GET | `/auth/google/callback` | guest | — | — | GoogleAuthController@callback |
| GET | `/digest/unsubscribe/{user}` | signed | — | — | DigestController@unsubscribe |
| DELETE | `/comments/{comment}` | auth | — | delete | ReviewCommentController@destroy |
| PUT | `/comments/{comment}` | auth | — | update | ReviewCommentController@update |
| GET | `/discussions` | auth | — | — | DiscussionRoomController@index |
| GET | `/discussions/{room}` | auth | — | view, post, manageMembers | DiscussionRoomController@show |
| POST | `/discussions/{room}/join` | auth | — | join | DiscussionRoomController@join |
| DELETE | `/discussions/{room}/leave` | auth | — | leave | DiscussionRoomController@leave |
| POST | `/discussions/{room}/members` | auth | — | manageMembers | DiscussionRoomController@addMembers |
| GET | `/discussions/{room}/messages` | auth | 60,1 | view | DiscussionMessageController@index |
| POST | `/discussions/{room}/messages` | auth | 20,1 | — | DiscussionMessageController@store |
| DELETE | `/discussions/{room}/messages/{message}` | auth | — | deleteMessage | DiscussionMessageController@destroy |
| GET | `/feed` | auth | — | — | FeedController@index |
| GET | `/for-you` | auth | — | — | ForYouController@index |
| GET | `/forgot-password` | guest | — | — | PasswordResetController@requestForm |
| POST | `/forgot-password` | guest | 6,1 | — | PasswordResetController@sendLink |
| GET | `/history` | auth | — | — | WatchHistoryController@index |
| GET | `/leaderboard` | auth | — | — | LeaderboardController@index |
| GET | `/lists` | auth | — | — | MovieListController@index |
| POST | `/lists` | auth | — | — | MovieListController@store |
| GET | `/lists/create` | auth | — | — | MovieListController@create |
| POST | `/lists/movies` | auth | — | update | MovieListItemController@store |
| GET | `/lists/public` | auth | — | — | MovieListController@publicIndex |
| DELETE | `/lists/{list}` | auth | — | manage | MovieListController@destroy |
| GET | `/lists/{list}` | auth | — | view, manage | MovieListController@show |
| PUT | `/lists/{list}` | auth | — | manage | MovieListController@update |
| POST | `/lists/{list}/collaborators` | auth | — | manage (AddCollaboratorsRequest) | ListCollaboratorController@store |
| DELETE | `/lists/{list}/collaborators/{user}` | auth | — | manage | ListCollaboratorController@destroy |
| GET | `/lists/{list}/edit` | auth | — | manage | MovieListController@edit |
| DELETE | `/lists/{list}/leave` | auth | — | leave | ListCollaboratorController@leave |
| DELETE | `/lists/{list}/movies/{movie}` | auth | — | update | MovieListItemController@destroy |
| POST | `/locale` | — | 20,1 | — | LocaleController@update |
| GET | `/login` | guest | — | — | AuthController@showLogin |
| POST | `/login` | guest | 6,1 | — | AuthController@login |
| POST | `/logout` | auth | — | — | AuthController@logout |
| GET | `/me/year/{year?}` | auth | — | — | YearInMoviesController |
| GET | `/movie-nights` | auth | — | — | MovieNightController@index |
| POST | `/movie-nights` | auth | — | — | MovieNightController@store |
| GET | `/movie-nights/create` | auth | — | — | MovieNightController@create |
| GET | `/movie-nights/{night}` | auth | — | view, invite, propose | MovieNightController@show |
| PUT | `/movie-nights/{night}` | auth | — | update | MovieNightController@update |
| GET | `/movie-nights/{night}/calendar.ics` | auth | 30,1 | view | CalendarExportController@night |
| GET | `/movie-nights/{night}/calendar/google` | auth | 30,1 | view | CalendarExportController@nightGoogle |
| POST | `/movie-nights/{night}/cancel` | auth | — | cancel | MovieNightController@cancel |
| POST | `/movie-nights/{night}/candidates` | auth | — | propose (ProposeCandidateRequest) | MovieNightVotingController@propose |
| DELETE | `/movie-nights/{night}/candidates/{candidate}` | auth | — | view | MovieNightVotingController@removeCandidate |
| GET | `/movie-nights/{night}/edit` | auth | — | update | MovieNightController@edit |
| POST | `/movie-nights/{night}/invitations` | auth | 30,1 | invite (InviteMembersRequest) | MovieNightInvitationController@store |
| DELETE | `/movie-nights/{night}/invitations/{participant}` | auth | — | invite | MovieNightInvitationController@destroy |
| POST | `/movie-nights/{night}/respond` | auth | 30,1 | respond (RespondToMovieNightRequest) | MovieNightInvitationController@respond |
| DELETE | `/movie-nights/{night}/votes` | auth | — | vote | MovieNightVotingController@removeVote |
| POST | `/movie-nights/{night}/votes` | auth | — | vote (CastVoteRequest) | MovieNightVotingController@vote |
| POST | `/movie-nights/{night}/voting/close` | auth | — | manageVoting (CloseVotingRequest) | MovieNightVotingController@close |
| POST | `/movie-nights/{night}/voting/open` | auth | — | manageVoting (OpenVotingRequest) | MovieNightVotingController@open |
| GET | `/movies` | auth | — | — | MovieController@index |
| GET | `/movies/upcoming` | auth | — | — | MovieController@upcoming |
| GET | `/movies/{id}` | auth | — | — | MovieController@show |
| GET | `/movies/{id}/calendar.ics` | auth | 30,1 | — | CalendarExportController@movieRelease |
| POST | `/movies/{id}/discussions` | auth | — | — | DiscussionRoomController@store |
| POST | `/movies/{id}/reviews` | auth | — | — | ReviewController@store |
| GET | `/notifications` | auth | — | — | NotificationController@index |
| POST | `/notifications/read-all` | auth | — | — | NotificationController@markAllRead |
| GET | `/notifications/{notification}/open` | auth | — | check in controller | NotificationController@open |
| GET | `/offline` | — | — | — | ViewController |
| GET | `/people-to-follow` | auth | — | — | FollowSuggestionController |
| GET | `/people/{id}` | auth | — | — | PersonController@show |
| DELETE | `/people/{tmdbId}/favorite` | auth | 30,1 | — | FavoritePersonController@destroy |
| POST | `/people/{tmdbId}/favorite` | auth | 30,1 | — | FavoritePersonController@store |
| GET | `/pick` | auth | — | view | RandomPickController@show |
| GET | `/preferences` | auth | — | — | PreferencesController@edit |
| PUT | `/preferences` | auth | — | — | PreferencesController@update |
| POST | `/preferences/skip` | auth | — | — | PreferencesController@skip |
| DELETE | `/profile` | auth | 6,1 | rule (DeleteAccountRequest) | UserProfileController@destroy |
| PATCH | `/profile` | auth | — | — | UserProfileController@update |
| GET | `/profile/edit` | auth | — | — | UserProfileController@edit |
| PATCH | `/profile/notifications` | auth | — | rule (UpdateNotificationSettingsRequest) | UserProfileController@updateNotifications |
| PUT | `/profile/password` | auth | 6,1 | — | UserProfileController@updatePassword |
| PATCH | `/profile/privacy` | auth | — | rule (UpdatePrivacyRequest) | UserProfileController@updatePrivacy |
| DELETE | `/profile/two-factor` | auth | 6,1 | — | TwoFactorController@disable |
| POST | `/profile/two-factor` | auth | 6,1 | — | TwoFactorController@enable |
| POST | `/profile/two-factor/confirm` | auth | 6,1 | — | TwoFactorController@confirm |
| POST | `/profile/two-factor/recovery-codes` | auth | 6,1 | — | TwoFactorController@regenerateRecoveryCodes |
| GET | `/register` | guest | — | — | AuthController@showRegister |
| POST | `/register` | guest | 6,1 | — | AuthController@register |
| POST | `/reset-password` | guest | 6,1 | — | PasswordResetController@reset |
| GET | `/reset-password/{token}` | guest | — | — | PasswordResetController@resetForm |
| DELETE | `/reviews/{review}` | auth | — | delete | ReviewController@destroy |
| PUT | `/reviews/{review}` | auth | — | update | ReviewController@update |
| GET | `/reviews/{review}/edit` | auth | — | update | ReviewController@edit |
| DELETE | `/reviews/{review}/likes` | auth | — | — | ReviewLikeController@destroy |
| POST | `/reviews/{review}/likes` | auth | — | — | ReviewLikeController@store |
| GET | `/reviews/{review}/comments` | auth | — | check in controller (hidden review → 404) | ReviewCommentController@index |
| POST | `/reviews/{review}/comments` | auth | review-comments | rule (StoreCommentRequest) + hidden review → 404 | ReviewCommentController@store |
| GET | `/two-factor-challenge` | guest | — | — | TwoFactorChallengeController@show |
| POST | `/two-factor-challenge` | guest | two-factor | — | TwoFactorChallengeController@store |
| GET | `/users/{user}` | auth | — | — | UserProfileController@show |
| GET | `/users/{user}/badges` | auth | — | check in controller | UserBadgesController@show |
| DELETE | `/users/{user}/follow` | auth | 30,1 | — | FollowController@destroy |
| POST | `/users/{user}/follow` | auth | 30,1 | check in controller | FollowController@store |
| GET | `/users/{user}/followers` | auth | — | — | UserConnectionsController@followers |
| GET | `/users/{user}/following` | auth | — | — | UserConnectionsController@following |
| GET | `/watchlist` | auth | — | — | WatchlistController@index |
| POST | `/watchlist` | auth | 30,1 | — | WatchlistController@store |
| DELETE | `/watchlist/movies/{tmdbId}` | auth | 30,1 | — | WatchlistController@removeByMovie |
| DELETE | `/watchlist/{item}` | auth | — | — | WatchlistController@destroy |
| POST | `/watchlist/{item}/watched` | auth | — | — | WatchlistController@watched |

<!-- 124 routes -->

## 5. Findings

| ID | Finding | Risk | What we did / next step |
|---|---|---|---|
| F-1 | For guests, `throttle:x,y` without a name counts per domain + IP, **shared by all routes with the same numbers**. So `POST /login`, `/register`, `/forgot-password` and `/reset-password` share one 6-a-minute counter. | Low. Stricter than needed, not weaker | The two-factor step got its own named limiter (`two-factor`). Moving login and register to named limiters is a follow-up |
| F-2 | `composer audit` lists 15 advisories in 7 packages: `laravel/framework` (1, low), `symfony/http-foundation` (5), `symfony/routing` (3), `symfony/http-kernel` (2), `symfony/mailer` (2), `symfony/yaml` (1), `phpseclib/phpseclib` (1). None of them come from the two new packages | Mostly trusted-proxy and host-header issues, which matter only behind a misconfigured proxy | Run `composer update` for these packages in a separate PR, so the whole team tests it together |
| F-3 | `POST /locale` has no `auth` (on purpose: guests can switch language) and is throttled at 20 a minute | Low | Kept |
| F-4 | `style-src` still allows `'unsafe-inline'` because of `style="…"` attributes | Low (styles can't run code) | Move those styles to classes, then remove `'unsafe-inline'` |
| F-5 | HSTS is sent by the app only in production; the HTTPS redirect is S3-03's job | — | Check with securityheaders.com after deploy (NFR-3) |
| F-6 | Two-factor secrets are encrypted with `APP_KEY`; changing the key makes them unreadable | Medium if the key is rotated | Don't rotate `APP_KEY` on production without turning two-factor off for members first, or keep the old key in `APP_PREVIOUS_KEYS` |

## 6. Tests

- `tests/Feature/TwoFactorTest.php` (11 tests): setup and the QR code, wrong code, encrypted storage, login challenge, code reuse refused, recovery code used once, 6th code gets 429, 10-minute expiry, "Remember me", disable and regenerate need the password, admin enforcement, blocked members.
- `tests/Feature/SecurityHeadersTest.php` (4 tests): the six headers, HSTS only in production, CSP hosts, the nonce matches the script and changes on each request.
- `tests/Unit/InlineScriptTest.php`: no inline script without a nonce and no inline handlers in any view.
- **Manual:** set up with a real authenticator app, log in with a code and with a recovery code, and check the headers in the browser dev tools. After deploy, run securityheaders.com on production.
