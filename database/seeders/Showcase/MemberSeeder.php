<?php

namespace Database\Seeders\Showcase;

use App\Models\Genre;
use App\Models\Person;
use App\Models\Role;
use App\Models\User;

/** The showcase members with their profile, settings and taste preferences. */
class MemberSeeder extends ShowcaseStep
{
    public function run(): void
    {
        $roles = Role::whereIn('name', ['user', 'admin'])->pluck('id', 'name');
        $random = $this->random('members');
        $members = $this->data('users');
        $count = count($members);

        foreach (array_values($members) as $index => $member) {
            // Earlier members joined earlier: from about 14 months ago to last week.
            $joined = $this->daysAgo(420 - (int) round($index * 410 / max(1, $count - 1)) + $random->getInt(0, 5));

            $user = User::where('email', $member['email'])->first();

            if (! $user) {
                $user = new User(['email' => $member['email'], 'password' => 'password']);
                $user->forceFill(['created_at' => $joined, 'email_verified_at' => $joined]);
            }

            $user->forceFill([
                'name' => $member['name'],
                'role_id' => $roles[$member['role'] ?? 'user'],
                'bio' => $member['bio'],
                'locale' => $member['locale'],
                'theme' => $member['theme'],
                'is_profile_public' => ! ($member['private'] ?? false),
                'show_activity' => ! ($member['hide_activity'] ?? false),
                'is_blocked' => $member['blocked'] ?? false,
                'weekly_digest' => $member['digest'] ?? false,
                'digest_sent_at' => ($member['digest'] ?? false) ? now()->startOfWeek()->setTime(8, 0) : null,
                // The newest member has not chosen preferences yet, to show the onboarding step.
                'preferences_completed_at' => ($member['new_member'] ?? false) ? null : $user->created_at ?? $joined,
            ])->save();

            $user->favoriteGenres()->sync(Genre::whereIn('tmdb_id', $member['genres'])->pluck('id'));
            $user->favoritePeople()->sync(Person::whereIn('name', $member['people'])->pluck('id'));
        }
    }
}
