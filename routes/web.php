<?php

use App\Http\Controllers\AdminCommentController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminDiscussionController;
use App\Http\Controllers\AdminMovieController;
use App\Http\Controllers\AdminReviewController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\ApiTokenController;
use App\Http\Controllers\AssistantActionController;
use App\Http\Controllers\AssistantController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CalendarExportController;
use App\Http\Controllers\ConfirmPasswordController;
use App\Http\Controllers\ConnectionsController;
use App\Http\Controllers\DataExportController;
use App\Http\Controllers\DigestController;
use App\Http\Controllers\DiscussionMessageController;
use App\Http\Controllers\DiscussionRoomController;
use App\Http\Controllers\FavoritePersonController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\FollowController;
use App\Http\Controllers\FollowSuggestionController;
use App\Http\Controllers\ForYouController;
use App\Http\Controllers\GitHubAuthController; // ADDED
use App\Http\Controllers\GoogleAuthController; // ADDED
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LeaderboardController;
use App\Http\Controllers\ListCollaboratorController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MovieController;
use App\Http\Controllers\MovieListController;
use App\Http\Controllers\MovieListItemController;
use App\Http\Controllers\MovieNightController;
use App\Http\Controllers\MovieNightInvitationController;
use App\Http\Controllers\MovieNightVotingController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PersonController;
use App\Http\Controllers\PreferencesController;
use App\Http\Controllers\RandomPickController;
use App\Http\Controllers\ReviewCommentController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\ReviewLikeController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\ThemeController;
use App\Http\Controllers\TwoFactorChallengeController;
use App\Http\Controllers\TwoFactorController;
use App\Http\Controllers\UserBadgesController;
use App\Http\Controllers\UserConnectionsController;
use App\Http\Controllers\UserProfileController;
use App\Http\Controllers\WatchHistoryController;
use App\Http\Controllers\WatchlistController;
use App\Http\Controllers\YearInMoviesController;
use Illuminate\Support\Facades\Route;

// Guest landing page; members are sent on to the app (S4-17).
Route::get('/', LandingController::class)->name('home');

// About, Privacy policy and Terms of use: public, no login (S4-19).
Route::get('/about', [PageController::class, 'show'])->defaults('page', 'about')->name('pages.about');
Route::get('/privacy', [PageController::class, 'show'])->defaults('page', 'privacy')->name('pages.privacy');
Route::get('/terms', [PageController::class, 'show'])->defaults('page', 'terms')->name('pages.terms');

// Installable app (S3-23): public page the service worker shows when the network is down.
Route::view('/offline', 'offline')->name('offline');

// Language switcher for guests and members (S3-31).
Route::post('/locale', [LocaleController::class, 'update'])
    ->middleware('throttle:20,1')
    ->name('locale.update');

// Light / dark / system theme saved on the member's account (S3-32). Guests keep it in the browser.
Route::post('/theme', [ThemeController::class, 'update'])
    ->middleware(['auth', 'throttle:20,1'])
    ->name('theme.update');

// Weekly email unsubscribe (S3-39): no login needed, the signed URL proves where the link came from.
Route::get('/digest/unsubscribe/{user}', [DigestController::class, 'unsubscribe'])
    ->whereNumber('user')
    ->middleware('signed')
    ->name('digest.unsubscribe');

Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])
        ->name('register');

    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle:6,1')
        ->name('register.store');

    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:6,1')
        ->name('login.store');

    // Second login step when two-factor is on (S3-34). 5 tries a minute, the 6th gets 429.
    Route::get('/two-factor-challenge', [TwoFactorChallengeController::class, 'show'])
        ->name('two-factor.challenge');

    Route::post('/two-factor-challenge', [TwoFactorChallengeController::class, 'store'])
        ->middleware('throttle:two-factor')
        ->name('two-factor.verify');
    Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])
        ->name('auth.google');

    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])
        ->name('auth.google.callback');

    Route::get('/auth/github', [GitHubAuthController::class, 'redirect'])
        ->name('auth.github');

    Route::get('/auth/github/callback', [GitHubAuthController::class, 'callback'])
        ->name('auth.github.callback');

    Route::get('/forgot-password', [PasswordResetController::class, 'requestForm'])
        ->name('password.request');

    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])
        ->middleware('throttle:6,1')
        ->name('password.email');

    Route::get('/reset-password/{token}', [PasswordResetController::class, 'resetForm'])
        ->name('password.reset');

    Route::post('/reset-password', [PasswordResetController::class, 'reset'])
        ->middleware('throttle:6,1')
        ->name('password.update');
});

Route::middleware('auth')->group(function () {
    // Actor connections (S4-24): the page, the shortest chain between two people, and one person's co-stars.
    Route::get('/connections', [ConnectionsController::class, 'index'])
        ->name('connections.index');
    Route::get('/connections/path', [ConnectionsController::class, 'path'])
        ->middleware('throttle:10,1')
        ->name('connections.path');
    Route::get('/connections/explore/{tmdbId}', [ConnectionsController::class, 'explore'])
        ->whereNumber('tmdbId')
        ->middleware('throttle:20,1')
        ->name('connections.explore');

    // Global search (S4-16): suggestions for the top bar and the full results page.
    Route::get('/search', [SearchController::class, 'index'])
        ->name('search.index');

    Route::get('/search/suggest', [SearchController::class, 'suggest'])
        ->middleware('throttle:60,1')
        ->name('search.suggest');

    Route::get('/leaderboard', [LeaderboardController::class, 'index'])
        ->name('leaderboard.index');

    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');

    Route::get('/movies', [MovieController::class, 'index'])
        ->name('movies.index');

    Route::get('/movies/upcoming', [MovieController::class, 'upcoming'])
        ->name('movies.upcoming');

    // "Pick for me": a random movie from the watchlist or a list (S3-38).
    Route::get('/pick', [RandomPickController::class, 'show'])
        ->name('pick.show');

    // Personal recommendations (S3-17): genres, people and loved reviews.
    Route::get('/for-you', [ForYouController::class, 'index'])
        ->name('for-you.index');

    // «Ask MovieApp», the AI movie assistant (S4-21). Each question costs model calls: 10 a minute.
    Route::get('/assistant', [AssistantController::class, 'index'])
        ->name('assistant.index');

    Route::post('/assistant', [AssistantController::class, 'ask'])
        ->middleware('throttle:10,1')
        ->name('assistant.ask');

    Route::post('/assistant/more', [AssistantController::class, 'more'])
        ->middleware('throttle:10,1')
        ->name('assistant.more');
    // Final defense: the assistant proposes an action; it runs only when the member confirms it.
    Route::post('/assistant/act', [AssistantActionController::class, 'act'])
        ->middleware('throttle:10,1')
        ->name('assistant.act');

    Route::post('/assistant/actions/{proposal}/confirm', [AssistantActionController::class, 'confirm'])
        ->whereUuid('proposal')
        ->middleware('throttle:10,1')
        ->name('assistant.actions.confirm');

    Route::post('/assistant/actions/{proposal}/cancel', [AssistantActionController::class, 'cancel'])
        ->whereUuid('proposal')
        ->middleware('throttle:20,1')
        ->name('assistant.actions.cancel');

    Route::get('/movies/{id}', [MovieController::class, 'show'])
        ->whereNumber('id')
        ->name('movies.show');

    Route::get('/movies/{id}/calendar.ics', [CalendarExportController::class, 'movieRelease'])
        ->whereNumber('id')->middleware('throttle:30,1')->name('movies.calendar.ics');

    // Actor and crew pages, linked from a movie's cast.
    Route::get('/people/{id}', [PersonController::class, 'show'])
        ->whereNumber('id')
        ->name('people.show');

    // Favourite genres and people (S3-16). Feeds "For you" (S3-17).
    Route::get('/preferences', [PreferencesController::class, 'edit'])
        ->name('preferences.edit');

    Route::put('/preferences', [PreferencesController::class, 'update'])
        ->name('preferences.update');

    Route::post('/preferences/skip', [PreferencesController::class, 'skip'])
        ->name('preferences.skip');

    Route::post('/people/{tmdbId}/favorite', [FavoritePersonController::class, 'store'])
        ->whereNumber('tmdbId')
        ->middleware('throttle:30,1')
        ->name('preferences.people.store');

    Route::delete('/people/{tmdbId}/favorite', [FavoritePersonController::class, 'destroy'])
        ->whereNumber('tmdbId')
        ->middleware('throttle:30,1')
        ->name('preferences.people.destroy');

    Route::post('/movies/{id}/reviews', [ReviewController::class, 'store'])
        ->whereNumber('id')
        ->name('reviews.store');

    Route::get('/reviews/{review}/edit', [ReviewController::class, 'edit'])
        ->whereNumber('review')
        ->name('reviews.edit');

    Route::put('/reviews/{review}', [ReviewController::class, 'update'])
        ->whereNumber('review')
        ->name('reviews.update');

    Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])
        ->whereNumber('review')
        ->name('reviews.destroy');

    Route::post('/reviews/{review}/likes', [ReviewLikeController::class, 'store'])
        ->whereNumber('review')
        ->name('reviews.like');

    Route::delete('/reviews/{review}/likes', [ReviewLikeController::class, 'destroy'])
        ->whereNumber('review')
        ->name('reviews.unlike');

    // Comments on reviews (S4-01). Posting: 20 a minute for each member (NFR-2).
    Route::get('/reviews/{review}/comments', [ReviewCommentController::class, 'index'])
        ->whereNumber('review')
        ->name('comments.index');

    Route::post('/reviews/{review}/comments', [ReviewCommentController::class, 'store'])
        ->whereNumber('review')
        ->middleware('throttle:review-comments')
        ->name('comments.store');

    Route::put('/comments/{comment}', [ReviewCommentController::class, 'update'])
        ->whereNumber('comment')
        ->name('comments.update');

    Route::delete('/comments/{comment}', [ReviewCommentController::class, 'destroy'])
        ->whereNumber('comment')
        ->name('comments.destroy');

    Route::get('/watchlist', [WatchlistController::class, 'index'])
        ->name('watchlist.index');

    Route::delete('/watchlist/{item}', [WatchlistController::class, 'destroy'])
        ->whereNumber('item')
        ->name('watchlist.destroy');

    Route::post('/watchlist/{item}/watched', [WatchlistController::class, 'watched'])
        ->whereNumber('item')
        ->name('watchlist.watched');

    // Add and remove by TMDB id, from the movie page and the search cards (S3-01).
    Route::post('/watchlist', [WatchlistController::class, 'store'])
        ->middleware('throttle:30,1')
        ->name('watchlist.store');

    Route::delete('/watchlist/movies/{tmdbId}', [WatchlistController::class, 'removeByMovie'])
        ->whereNumber('tmdbId')
        ->middleware('throttle:30,1')
        ->name('watchlist.remove');

    // Discussion rooms per movie (S3-11). Who may see, join and post is decided by DiscussionRoomPolicy.
    Route::get('/discussions', [DiscussionRoomController::class, 'index'])
        ->name('discussions.index');

    Route::post('/movies/{id}/discussions', [DiscussionRoomController::class, 'store'])
        ->whereNumber('id')
        ->name('discussions.store');

    Route::get('/discussions/{room}', [DiscussionRoomController::class, 'show'])
        ->whereNumber('room')
        ->name('discussions.show');

    Route::post('/discussions/{room}/join', [DiscussionRoomController::class, 'join'])
        ->whereNumber('room')
        ->name('discussions.join');

    Route::delete('/discussions/{room}/leave', [DiscussionRoomController::class, 'leave'])
        ->whereNumber('room')
        ->name('discussions.leave');

    Route::post('/discussions/{room}/members', [DiscussionRoomController::class, 'addMembers'])
        ->whereNumber('room')
        ->name('discussions.members.store');

    Route::get('/discussions/{room}/messages', [DiscussionMessageController::class, 'index'])
        ->whereNumber('room')
        ->middleware('throttle:60,1')
        ->name('discussions.messages.index');

    Route::post('/discussions/{room}/messages', [DiscussionMessageController::class, 'store'])
        ->whereNumber('room')
        ->middleware('throttle:20,1')
        ->name('discussions.messages.store');

    Route::delete('/discussions/{room}/messages/{message}', [DiscussionMessageController::class, 'destroy'])
        ->whereNumber(['room', 'message'])
        ->scopeBindings()
        ->name('discussions.messages.destroy');

    // Movie nights (S3-02). Who may view, edit or cancel is decided by MovieNightPolicy.
    Route::get('/movie-nights', [MovieNightController::class, 'index'])
        ->name('movie-nights.index');

    Route::get('/movie-nights/create', [MovieNightController::class, 'create'])
        ->name('movie-nights.create');

    Route::post('/movie-nights', [MovieNightController::class, 'store'])
        ->name('movie-nights.store');

    Route::get('/movie-nights/{night}', [MovieNightController::class, 'show'])
        ->whereNumber('night')
        ->name('movie-nights.show');

    Route::get('/movie-nights/{night}/edit', [MovieNightController::class, 'edit'])
        ->whereNumber('night')
        ->name('movie-nights.edit');

    Route::put('/movie-nights/{night}', [MovieNightController::class, 'update'])
        ->whereNumber('night')
        ->name('movie-nights.update');

    Route::post('/movie-nights/{night}/cancel', [MovieNightController::class, 'cancel'])
        ->whereNumber('night')
        ->name('movie-nights.cancel');

    Route::post('/movie-nights/{night}/invitations', [MovieNightInvitationController::class, 'store'])
        ->whereNumber('night')->middleware('throttle:30,1')->name('movie-nights.invitations.store');

    Route::delete('/movie-nights/{night}/invitations/{participant}', [MovieNightInvitationController::class, 'destroy'])
        ->whereNumber(['night', 'participant'])->scopeBindings()->name('movie-nights.invitations.destroy');

    Route::post('/movie-nights/{night}/respond', [MovieNightInvitationController::class, 'respond'])
        ->whereNumber('night')->middleware('throttle:30,1')->name('movie-nights.respond');

    Route::get('/movie-nights/{night}/calendar.ics', [CalendarExportController::class, 'night'])
        ->whereNumber('night')->middleware('throttle:30,1')->name('movie-nights.calendar.ics');

    Route::get('/movie-nights/{night}/calendar/google', [CalendarExportController::class, 'nightGoogle'])
        ->whereNumber('night')->middleware('throttle:30,1')->name('movie-nights.calendar.google');

    Route::post('/movie-nights/{night}/candidates', [MovieNightVotingController::class, 'propose'])
        ->whereNumber('night')->name('movie-nights.candidates.store');
    Route::delete('/movie-nights/{night}/candidates/{candidate}', [MovieNightVotingController::class, 'removeCandidate'])
        ->whereNumber(['night', 'candidate'])->scopeBindings()->name('movie-nights.candidates.destroy');
    Route::post('/movie-nights/{night}/voting/open', [MovieNightVotingController::class, 'open'])
        ->whereNumber('night')->name('movie-nights.voting.open');
    Route::post('/movie-nights/{night}/votes', [MovieNightVotingController::class, 'vote'])
        ->whereNumber('night')->name('movie-nights.votes.store');
    Route::delete('/movie-nights/{night}/votes', [MovieNightVotingController::class, 'removeVote'])
        ->whereNumber('night')->name('movie-nights.votes.destroy');
    Route::post('/movie-nights/{night}/voting/close', [MovieNightVotingController::class, 'close'])
        ->whereNumber('night')->name('movie-nights.voting.close');

    // Custom movie lists (S2-20). Who may view, edit or delete is decided by MovieListPolicy.
    Route::get('/lists', [MovieListController::class, 'index'])
        ->name('lists.index');

    Route::get('/lists/public', [MovieListController::class, 'publicIndex'])
        ->name('lists.public');

    Route::get('/lists/create', [MovieListController::class, 'create'])
        ->name('lists.create');

    Route::post('/lists', [MovieListController::class, 'store'])
        ->name('lists.store');

    Route::get('/lists/{list}', [MovieListController::class, 'show'])
        ->whereNumber('list')
        ->name('lists.show');

    Route::get('/lists/{list}/edit', [MovieListController::class, 'edit'])
        ->whereNumber('list')
        ->name('lists.edit');

    Route::put('/lists/{list}', [MovieListController::class, 'update'])
        ->whereNumber('list')
        ->name('lists.update');

    Route::delete('/lists/{list}', [MovieListController::class, 'destroy'])
        ->whereNumber('list')
        ->name('lists.destroy');

    // Movies inside a list (S2-21).
    Route::post('/lists/movies', [MovieListItemController::class, 'store'])
        ->name('lists.movies.store');

    Route::delete('/lists/{list}/movies/{movie}', [MovieListItemController::class, 'destroy'])
        ->whereNumber(['list', 'movie'])
        ->name('lists.movies.destroy');

    // Sharing a list with editors (S3-36).
    Route::post('/lists/{list}/collaborators', [ListCollaboratorController::class, 'store'])
        ->whereNumber('list')
        ->name('lists.collaborators.store');

    Route::delete('/lists/{list}/collaborators/{user}', [ListCollaboratorController::class, 'destroy'])
        ->whereNumber(['list', 'user'])
        ->name('lists.collaborators.destroy');

    Route::delete('/lists/{list}/leave', [ListCollaboratorController::class, 'leave'])
        ->whereNumber('list')
        ->name('lists.leave');

    // In-app notifications (S2-38).
    Route::get('/notifications', [NotificationController::class, 'index'])
        ->name('notifications.index');

    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])
        ->name('notifications.readAll');

    Route::get('/notifications/{notification}/open', [NotificationController::class, 'open'])
        ->name('notifications.open');

    Route::get('/profile/edit', [UserProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::get('/confirm-password', [ConfirmPasswordController::class, 'create'])
        ->name('password.confirm');

    Route::post('/confirm-password', [ConfirmPasswordController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('password.confirm.store');

    Route::post('/profile/export', DataExportController::class)
        ->middleware(['password.confirm', 'throttle:3,60'])
        ->name('profile.export');

    Route::patch('/profile', [UserProfileController::class, 'update'])
        ->name('profile.update');

    Route::patch('/profile/privacy', [UserProfileController::class, 'updatePrivacy'])
        ->name('profile.privacy.update');

    Route::patch('/profile/notifications', [UserProfileController::class, 'updateNotifications'])
        ->name('profile.notifications.update');

    Route::delete('/profile', [UserProfileController::class, 'destroy'])
        ->middleware('throttle:6,1')
        ->name('profile.destroy');

    Route::put('/profile/password', [UserProfileController::class, 'updatePassword'])
        ->middleware('throttle:6,1')
        ->name('profile.password.update');

    // Two-factor login settings (S3-34). Enable, disable and new codes ask for the current password.
    Route::post('/profile/two-factor', [TwoFactorController::class, 'enable'])
        ->middleware('throttle:6,1')
        ->name('two-factor.enable');

    Route::post('/profile/two-factor/confirm', [TwoFactorController::class, 'confirm'])
        ->middleware('throttle:6,1')
        ->name('two-factor.confirm');

    Route::delete('/profile/two-factor', [TwoFactorController::class, 'disable'])
        ->middleware('throttle:6,1')
        ->name('two-factor.disable');

    Route::post('/profile/two-factor/recovery-codes', [TwoFactorController::class, 'regenerateRecoveryCodes'])
        ->middleware('throttle:6,1')
        ->name('two-factor.recovery');

    // Personal access tokens for the public API (S4-06 FR-1, NFR-2).
    Route::middleware('throttle:10,1')->group(function () {
        Route::get('/profile/api-tokens', [ApiTokenController::class, 'index'])
            ->name('api-tokens.index');

        Route::post('/profile/api-tokens', [ApiTokenController::class, 'store'])
            ->name('api-tokens.store');

        Route::delete('/profile/api-tokens/{token}', [ApiTokenController::class, 'destroy'])
            ->whereNumber('token')
            ->name('api-tokens.destroy');
    });

    Route::get('/users/{user}', [UserProfileController::class, 'show']) // ADDED
        ->whereNumber('user')
        ->name('users.show');

    Route::get('/users/{user}/badges', [UserBadgesController::class, 'show'])
        ->whereNumber('user')
        ->name('users.badges');

    Route::get('/users/{user}/followers', [UserConnectionsController::class, 'followers'])
        ->whereNumber('user')
        ->name('users.followers');

    Route::get('/users/{user}/following', [UserConnectionsController::class, 'following'])
        ->whereNumber('user')
        ->name('users.following');

    Route::prefix('admin')
        ->name('admin.')
        ->middleware(['admin', 'admin.two-factor'])
        ->group(function () {
            Route::get('/dashboard', [AdminDashboardController::class, 'index'])
                ->name('dashboard');

            Route::get('/users', [AdminUserController::class, 'index'])
                ->name('users.index');

            Route::patch('/users/{user}/block', [AdminUserController::class, 'block'])
                ->whereNumber('user')
                ->name('users.block');

            Route::patch('/users/{user}/unblock', [AdminUserController::class, 'unblock'])
                ->whereNumber('user')
                ->name('users.unblock');

            Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])
                ->whereNumber('user')
                ->name('users.destroy');
            Route::get('/reviews', [AdminReviewController::class, 'index'])
                ->name('reviews.index');

            Route::patch('/reviews/{review}/hide', [AdminReviewController::class, 'hide'])
                ->whereNumber('review')
                ->name('reviews.hide');

            Route::patch('/reviews/{review}/restore', [AdminReviewController::class, 'restore'])
                ->whereNumber('review')
                ->name('reviews.restore');

            Route::patch('/comments/{comment}/hide', [AdminCommentController::class, 'hide'])
                ->whereNumber('comment')
                ->name('comments.hide');

            Route::patch('/comments/{comment}/restore', [AdminCommentController::class, 'restore'])
                ->whereNumber('comment')
                ->name('comments.restore');

            Route::get('/discussions', [AdminDiscussionController::class, 'index'])
                ->name('discussions.index');

            Route::get('/discussions/{room}', [AdminDiscussionController::class, 'show'])
                ->whereNumber('room')
                ->name('discussions.show');

            Route::patch('/discussions/messages/{message}/hide', [AdminDiscussionController::class, 'hide'])
                ->whereNumber('message')
                ->name('discussions.messages.hide');

            Route::patch('/discussions/messages/{message}/restore', [AdminDiscussionController::class, 'restore'])
                ->whereNumber('message')
                ->name('discussions.messages.restore');

            Route::patch('/discussions/{room}/close', [AdminDiscussionController::class, 'close'])
                ->whereNumber('room')
                ->name('discussions.close');

            Route::patch('/discussions/{room}/reopen', [AdminDiscussionController::class, 'reopen'])
                ->whereNumber('room')
                ->name('discussions.reopen');

            Route::get('/movies', [AdminMovieController::class, 'index'])
                ->name('movies.index');

            Route::get('/movies/{movie}/edit', [AdminMovieController::class, 'edit'])
                ->whereNumber('movie')
                ->name('movies.edit');

            Route::put('/movies/{movie}', [AdminMovieController::class, 'update'])
                ->whereNumber('movie')
                ->name('movies.update');

            Route::delete('/movies/{movie}', [AdminMovieController::class, 'destroy'])
                ->whereNumber('movie')
                ->name('movies.destroy');
        });

    Route::get('/history', [WatchHistoryController::class, 'index'])
        ->name('history.index');

    // «My year in movies» statistics (S3-21). Only the signed-in member's own data.
    Route::get('/me/year/{year?}', YearInMoviesController::class)
        ->whereNumber('year')
        ->name('stats.year');
    Route::get('/feed', [FeedController::class, 'index'])
        ->name('feed.index');
    Route::post('/users/{user}/follow', [FollowController::class, 'store'])
        ->whereNumber('user')
        ->middleware('throttle:30,1')
        ->name('users.follow');

    Route::delete('/users/{user}/follow', [FollowController::class, 'destroy'])
        ->whereNumber('user')
        ->middleware('throttle:30,1')
        ->name('users.unfollow');

    // «Who to follow» suggestions (S3-24). Following uses users.follow above.
    Route::get('/people-to-follow', FollowSuggestionController::class)
        ->name('users.suggestions');
});
