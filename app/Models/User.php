<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements HasLocalePreference
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'bio',
        'avatar_path',
        'avatar',
        'is_profile_public',
        'show_activity',
        'provider',
        'provider_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_profile_public' => 'boolean',
            'show_activity' => 'boolean',
            'is_blocked' => 'boolean',
            'preferences_completed_at' => 'datetime',
            'weekly_digest' => 'boolean',
            'digest_sent_at' => 'datetime',
        ];
    }

    /** Opted in, not blocked, verified email and no digest in the last 6 days (S3-39 FR-2). */
    public function scopeDueForDigest(Builder $query): Builder
    {
        return $query->where('weekly_digest', true)
            ->where('is_blocked', false)
            ->whereNotNull('email_verified_at')
            ->where(fn (Builder $query) => $query->whereNull('digest_sent_at')
                ->orWhere('digest_sent_at', '<', now()->subDays(6)));
    }

    public function isAdmin(): bool
    {
        return $this->role?->name === 'admin';
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function reviewLikes(): HasMany
    {
        return $this->hasMany(ReviewLike::class);
    }

    public function badges(): BelongsToMany
    {
        return $this->belongsToMany(Badge::class, 'user_badges')
            ->using(UserBadge::class)->withPivot('awarded_at')->withTimestamps();
    }

    public function moderatedReviews(): HasMany
    {
        return $this->hasMany(Review::class, 'moderated_by');
    }

    public function watchlistItems(): HasMany
    {
        return $this->hasMany(WatchlistItem::class);
    }

    public function watchHistory(): HasMany
    {
        return $this->hasMany(WatchHistory::class);
    }

    public function watchlistMovies(): BelongsToMany
    {
        return $this->belongsToMany(
            Movie::class,
            'watchlist_items'
        )->withPivot('watched_at')->withTimestamps();
    }

    public function socialAccounts(): HasMany
    {
        return $this->hasMany(SocialAccount::class);
    }

    public function favoriteGenres(): BelongsToMany
    {
        return $this->belongsToMany(Genre::class, 'user_genre_preferences');
    }

    public function favoritePeople(): BelongsToMany
    {
        return $this->belongsToMany(Person::class, 'user_person_preferences');
    }

    public function movieLists(): HasMany
    {
        return $this->hasMany(MovieList::class);
    }

    /** Lists shared with me as an editor (S3-36). */
    public function editableMovieLists(): BelongsToMany
    {
        return $this->belongsToMany(MovieList::class, 'movie_list_collaborators')->withTimestamps();
    }

    public function following(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_follows', 'follower_id', 'following_id')->withTimestamps();
    }

    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_follows', 'following_id', 'follower_id')->withTimestamps();
    }

    public function hostedMovieNights(): HasMany
    {
        return $this->hasMany(MovieNight::class, 'host_user_id');
    }

    public function movieNightParticipations(): HasMany
    {
        return $this->hasMany(MovieNightParticipant::class);
    }

    public function proposedMovieNightCandidates(): HasMany
    {
        return $this->hasMany(MovieNightCandidate::class, 'proposed_by');
    }

    public function discussionRooms(): HasMany
    {
        return $this->hasMany(DiscussionRoom::class, 'created_by');
    }

    public function discussionRoomMemberships(): BelongsToMany
    {
        return $this->belongsToMany(DiscussionRoom::class, 'discussion_room_members')->withTimestamps();
    }

    public function discussionMessages(): HasMany
    {
        return $this->hasMany(DiscussionMessage::class);
    }

    public function calendarSyncEvents(): HasMany
    {
        return $this->hasMany(CalendarSyncEvent::class);
    }

    /** Emails and notifications (e.g. password reset) are sent in the member's chosen language (S3-31). */
    public function preferredLocale(): ?string
    {
        return $this->locale;
    }
}
