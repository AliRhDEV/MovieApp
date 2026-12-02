<?php

namespace Database\Seeders\Showcase;

use App\Models\CalendarSyncEvent;
use App\Models\MovieNight;
use App\Models\MovieNightParticipant;
use App\Models\User;
use App\Notifications\MovieNightCancelledNotification;
use App\Notifications\MovieNightConfirmedNotification;
use App\Notifications\MovieNightInvited;
use App\Notifications\MovieNightResponse;
use App\Notifications\MovieNightVotingOpened;
use App\Support\MovieNightStatus;
use Illuminate\Support\Collection;

/**
 * Movie nights in every state: past and upcoming confirmed nights, an open vote, a night
 * still being planned, an online watch party and a cancelled one.
 */
class MovieNightSeeder extends ShowcaseStep
{
    private Collection $members;

    private Collection $movies;

    public function run(): void
    {
        $this->members = $this->members();
        $this->movies = $this->movies();

        // Past nights: confirmed, everyone voted, the winner was shown.
        $this->night('karim', 'Fury Road on the big wall', [
            'description' => 'Projector, loud speakers and too much popcorn. Bring earplugs if you are sensitive.',
            'starts_at' => $this->daysAgo(24)->setTime(20, 30),
            'location' => 'Karim\'s rooftop, Mar Mikhael',
            'status' => MovieNightStatus::CONFIRMED,
            'selected' => 76341,
            'created' => $this->daysAgo(35),
        ], [
            'lea' => 'accepted', 'sami' => 'accepted', 'daniel' => 'accepted', 'lucas' => 'accepted', 'ines' => 'declined',
        ], [76341 => ['karim', 'daniel', 'sami'], 280 => ['lucas'], 313369 => ['lea']]);

        $this->night('omar', 'Godfather marathon', [
            'description' => 'Part I and Part II back to back. Italian food provided, offers you cannot refuse.',
            'starts_at' => $this->daysAgo(58)->setTime(17, 0),
            'location' => 'Omar\'s place, Achrafieh',
            'status' => MovieNightStatus::CONFIRMED,
            'selected' => 238,
            'created' => $this->daysAgo(70),
        ], [
            'youssef' => 'accepted', 'thomas' => 'accepted', 'clara' => 'accepted', 'emma' => 'maybe', 'aisha' => 'declined',
        ], [238 => ['omar', 'thomas', 'clara'], 769 => ['youssef']]);

        // An open vote: some members voted, others have not answered the invitation yet.
        $this->night('karim', 'December movie night: you choose', [
            'description' => 'Last movie night of the year. Vote for the film before Sunday evening. Lucas brings the projector.',
            'starts_at' => now()->addDays(10)->setTime(20, 0),
            'location' => 'Karim\'s rooftop, Mar Mikhael',
            'status' => MovieNightStatus::VOTING,
            'voting_closes_at' => now()->addDays(3)->setTime(21, 0),
            'created' => $this->daysAgo(4),
        ], [
            'lea' => 'accepted', 'sami' => 'accepted', 'lucas' => 'accepted', 'ines' => 'accepted',
            'daniel' => 'maybe', 'nadim' => 'pending', 'jad' => 'pending',
        ], [335984 => ['karim', 'ines', 'lucas'], 280 => ['sami'], 313369 => ['lea'], 693134 => []]);

        // Upcoming and confirmed, with a calendar export.
        $club = $this->night('emma', 'Friday film club: 12 Angry Men', [
            'description' => 'Screening for the film club, followed by a discussion about reasonable doubt. Worksheets provided.',
            'starts_at' => now()->addDays(3)->setTime(16, 30),
            'location' => 'School library, room 12',
            'status' => MovieNightStatus::CONFIRMED,
            'selected' => 389,
            'created' => $this->daysAgo(9),
        ], [
            'thomas' => 'accepted', 'omar' => 'accepted', 'clara' => 'accepted', 'mateo' => 'maybe',
        ], [389 => ['emma', 'thomas', 'omar'], 530915 => ['clara']]);

        foreach (['emma', 'thomas'] as $key) {
            $this->calendarExport($this->members[$key], $club, $key === 'emma' ? 'ics' : 'google_link');
        }

        // An online watch party, confirmed straight away without a vote.
        $party = $this->night('sofia', 'Ghibli watch party (online)', [
            'description' => 'We press play at the same time and chat in the Ghibli room. Bring tea.',
            'starts_at' => now()->addDays(6)->setTime(21, 0),
            'meeting_url' => 'https://meet.example.test/ghibli-watch-party',
            'status' => MovieNightStatus::CONFIRMED,
            'selected' => 4935,
            'created' => $this->daysAgo(6),
        ], [
            'hana' => 'accepted', 'nour' => 'accepted', 'julia' => 'accepted', 'adam' => 'pending', 'yara' => 'maybe',
        ], [4935 => ['sofia', 'hana'], 129 => ['nour']]);
        $this->calendarExport($this->members['hana'], $party, 'ics');

        // Still being planned: candidates proposed, invitations waiting for answers.
        $this->night('lea', 'Musical night at my place', [
            'description' => 'One musical, I promise only one. Sami has agreed to come if there are snacks.',
            'starts_at' => now()->addDays(19)->setTime(19, 30),
            'location' => 'Léa\'s flat, Gemmayzeh',
            'status' => MovieNightStatus::PLANNING,
            'created' => $this->daysAgo(1.5),
        ], [
            'sami' => 'accepted', 'chloe' => 'pending', 'rami' => 'pending', 'yara' => 'pending', 'zeina' => 'declined',
        ], [313369 => [], 244786 => [], 354912 => []]);

        // Cancelled by the host.
        $this->night('daniel', 'Top Gun double feature', [
            'description' => 'Top Gun: Maverick in the garden. Cancelled, the projector broke. Rescheduling in January.',
            'starts_at' => now()->addDays(2)->setTime(20, 0),
            'location' => 'Daniel\'s garden',
            'status' => MovieNightStatus::CANCELLED,
            'selected' => 361743,
            'cancelled_at' => $this->daysAgo(2),
            'created' => $this->daysAgo(12),
        ], [
            'jad' => 'accepted', 'adam' => 'accepted', 'sami' => 'maybe',
        ], [361743 => []]);
    }

    /**
     * @param  array<string, string>  $guests  member key => response
     * @param  array<int, array<int, string>>  $candidates  TMDB id => voters
     */
    private function night(string $hostKey, string $title, array $data, array $guests, array $candidates): MovieNight
    {
        $host = $this->members[$hostKey];
        $created = $data['created'];

        $night = MovieNight::where('host_user_id', $host->id)->where('title', $title)->first();
        if ($night) {
            return $night; // already seeded: keep it as it is
        }

        $night = MovieNight::forceCreate([
            'host_user_id' => $host->id,
            'title' => $title,
            'description' => $data['description'],
            'starts_at' => $data['starts_at'],
            'location' => $data['location'] ?? null,
            'meeting_url' => $data['meeting_url'] ?? null,
            'status' => $data['status'],
            'selected_movie_id' => isset($data['selected']) ? $this->movies[$data['selected']]->id : null,
            'voting_closes_at' => $data['voting_closes_at'] ?? null,
            'cancelled_at' => $data['cancelled_at'] ?? null,
            'created_at' => $created,
            'updated_at' => $data['cancelled_at'] ?? $created,
        ]);

        $participants = collect([$hostKey => 'accepted', ...$guests])->map(
            function (string $response, string $key) use ($night, $host, $hostKey, $created) {
                $isHost = $key === $hostKey;
                $answeredAt = $created->copy()->addHours($isHost ? 0 : 5 + crc32($key) % 40)->min(now()->subMinutes(20));

                $participant = MovieNightParticipant::forceCreate([
                    'movie_night_id' => $night->id,
                    'user_id' => $this->members[$key]->id,
                    'invited_by' => $isHost ? null : $host->id,
                    'response' => $response,
                    'responded_at' => $response === 'pending' ? null : $answeredAt,
                    'created_at' => $created,
                    'updated_at' => $answeredAt,
                ]);

                if (! $isHost) {
                    $this->notifyAt($this->members[$key], new MovieNightInvited($participant), $created, $response !== 'pending');
                    if ($response !== 'pending') {
                        $this->notifyAt($host, new MovieNightResponse($participant), $answeredAt, $answeredAt->lt(now()->subDays(2)));
                    }
                }

                return $participant;
            }
        );

        foreach ($candidates as $tmdbId => $voters) {
            $candidate = $night->candidates()->forceCreate([
                'movie_id' => $this->movies[$tmdbId]->id,
                'proposed_by' => $host->id,
                'created_at' => $created,
                'updated_at' => $created,
            ]);

            foreach ($voters as $voterKey) {
                $participants[$voterKey]->vote()->forceCreate([
                    'movie_night_candidate_id' => $candidate->id,
                    'created_at' => $created->copy()->addDay()->min(now()),
                    'updated_at' => $created->copy()->addDay()->min(now()),
                ]);
            }
        }

        $this->notifyGuests($night, $host, $participants, $data);

        return $night;
    }

    /** The status notification each guest received (vote opened, confirmed or cancelled). */
    private function notifyGuests(MovieNight $night, User $host, Collection $participants, array $data): void
    {
        $at = match ($data['status']) {
            MovieNightStatus::CANCELLED => $data['cancelled_at'],
            MovieNightStatus::PLANNING => null,
            default => $data['created']->copy()->addDays(2)->min(now()->subHours(1)),
        };

        if ($at === null) {
            return;
        }

        $notification = match ($data['status']) {
            MovieNightStatus::VOTING => new MovieNightVotingOpened($night),
            MovieNightStatus::CONFIRMED => new MovieNightConfirmedNotification($night->load('host', 'selectedMovie')),
            MovieNightStatus::CANCELLED => new MovieNightCancelledNotification($night, $host),
        };

        foreach ($participants as $participant) {
            if ($participant->user_id !== $host->id && $participant->response !== 'declined') {
                $this->notifyAt($participant->user, $notification, $at, $night->starts_at->isPast());
            }
        }
    }

    private function calendarExport(User $user, MovieNight $night, string $provider): void
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost';

        CalendarSyncEvent::firstOrCreate(
            ['user_id' => $user->id, 'provider' => $provider, 'external_event_id' => "movienight-{$night->id}@{$host}"],
            ['movie_night_id' => $night->id, 'movie_id' => $night->selected_movie_id, 'starts_at' => $night->starts_at, 'sequence' => 0],
        );
    }
}
