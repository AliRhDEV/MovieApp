<?php

namespace App\Http\Controllers;

use App\Models\CalendarSyncEvent;
use App\Models\Movie;
use App\Models\MovieNight;
use App\Services\IcsCalendarService;
use App\Services\MovieApiService;
use App\Support\MovieNightStatus;
use App\Support\ParticipantResponse;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

/**
 * "Add to calendar" exports for movie nights and upcoming releases (S3-19):
 * an RFC 5545 .ics download, or a pre-filled Google Calendar link.
 */
class CalendarExportController extends Controller
{
    public function __construct(private IcsCalendarService $ics) {}

    /** GET /movie-nights/{night}/calendar.ics (FR-1, FR-2, FR-3). */
    public function night(Request $request, MovieNight $night): Response|RedirectResponse
    {
        $user = $request->user();
        Gate::authorize('view', $night);
        $this->authorizeNightExport($user, $night);

        $uid = $this->nightUid($night);
        $existing = CalendarSyncEvent::where('user_id', $user->id)
            ->where('provider', 'ics')
            ->where('external_event_id', $uid)
            ->first();

        if ($night->isCancelled() && ! $existing) {
            return redirect()->route('movie-nights.show', $night)
                ->with('status', __('This movie night was cancelled; there is nothing to add to your calendar.'));
        }

        $sequence = $this->recordSync($user->id, 'ics', $uid, $night, $existing);
        $body = $this->ics->build($this->nightEvent($night, $uid, $sequence));

        return response($body, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="movie-night-'.$night->id.'.ics"',
        ]);
    }

    /** GET /movie-nights/{night}/calendar/google (FR-4). */
    public function nightGoogle(Request $request, MovieNight $night): RedirectResponse
    {
        $user = $request->user();
        Gate::authorize('view', $night);
        $this->authorizeNightExport($user, $night);

        $uid = $this->nightUid($night);
        $existing = CalendarSyncEvent::where('user_id', $user->id)
            ->where('provider', 'google_link')
            ->where('external_event_id', $uid)
            ->first();

        $this->recordSync($user->id, 'google_link', $uid, $night, $existing);

        [$start, $end] = $this->nightTimes($night);

        $text = $night->title;
        if ($night->status === MovieNightStatus::CONFIRMED && $night->selectedMovie) {
            $text .= ' — '.$night->selectedMovie->title;
        }

        $details = trim(($night->description ? $night->description."\n" : '').route('movie-nights.show', $night));
        $location = $night->location ?: (string) $night->meeting_url;

        $url = 'https://calendar.google.com/calendar/render?'.http_build_query([
            'action' => 'TEMPLATE',
            'text' => $text,
            'dates' => $start->clone()->utc()->format('Ymd\THis\Z').'/'.$end->clone()->utc()->format('Ymd\THis\Z'),
            'details' => $details,
            'location' => $location,
        ]);

        return redirect()->away($url);
    }

    /** GET /movies/{id}/calendar.ics for a future release (FR-5). */
    public function movieRelease(Request $request, int $id, MovieApiService $movieApiService): Response
    {
        try {
            $movie = $movieApiService->getMovieDetails($id);
        } catch (RequestException|ConnectionException|RuntimeException $e) {
            report($e);
            abort(404);
        }

        $releaseDate = $movie['release_date'] ?? null;

        if (! $releaseDate || ! Carbon::parse($releaseDate)->startOfDay()->isFuture()) {
            abort(404);
        }

        $title = $movie['title'] ?? 'This movie';
        $uid = "release-{$id}@".$this->appHost();
        $date = Carbon::parse($releaseDate);

        $user = $request->user();

        CalendarSyncEvent::updateOrCreate(
            ['user_id' => $user->id, 'provider' => 'ics', 'external_event_id' => $uid],
            [
                'movie_id' => Movie::where('tmdb_id', $id)->value('id'),
                'movie_night_id' => null,
                'starts_at' => $date,
                'sequence' => 0,
            ]
        );

        $body = $this->ics->build([
            'uid' => $uid,
            'dtstamp' => now(),
            'all_day' => true,
            'dtstart' => $date,
            'summary' => "{$title} releases in cinemas",
            'url' => route('movies.show', $id),
            'sequence' => 0,
            'status' => 'CONFIRMED',
            'method' => 'PUBLISH',
        ]);

        return response($body, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="movie-'.$id.'-release.ics"',
        ]);
    }

    /** Host, admin, or an accepted/maybe participant only — FR-1 is stricter than the view policy. */
    private function authorizeNightExport($user, MovieNight $night): void
    {
        if ((int) $night->host_user_id === $user->id || $user->isAdmin()) {
            return;
        }

        $participant = $night->participants->firstWhere('user_id', $user->id);

        abort_unless(
            $participant && in_array($participant->response, [ParticipantResponse::ACCEPTED, ParticipantResponse::MAYBE], true),
            403
        );
    }

    private function nightUid(MovieNight $night): string
    {
        return "movienight-{$night->id}@".$this->appHost();
    }

    private function appHost(): string
    {
        return parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost';
    }

    /** @return array{0: CarbonInterface, 1: CarbonInterface} */
    private function nightTimes(MovieNight $night): array
    {
        $start = $night->starts_at->clone();
        $movie = $night->selectedMovie;
        $minutes = ($movie && $movie->runtime) ? ((int) $movie->runtime + 30) : 180;

        return [$start, $start->clone()->addMinutes($minutes)];
    }

    private function nightEvent(MovieNight $night, string $uid, int $sequence): array
    {
        [$start, $end] = $this->nightTimes($night);

        $summary = $night->title;
        if ($night->status === MovieNightStatus::CONFIRMED && $night->selectedMovie) {
            $summary .= ' — '.$night->selectedMovie->title;
        }

        $description = trim(($night->description ? $night->description."\n" : '').route('movie-nights.show', $night));

        $status = match (true) {
            $night->isCancelled() => 'CANCELLED',
            $night->status === MovieNightStatus::CONFIRMED => 'CONFIRMED',
            default => 'TENTATIVE',
        };

        return [
            'uid' => $uid,
            'dtstamp' => now(),
            'dtstart' => $start,
            'dtend' => $end,
            'summary' => $summary,
            'location' => $night->location ?: $night->meeting_url,
            'description' => $description !== '' ? $description : null,
            'url' => route('movie-nights.show', $night),
            'organizer_name' => $night->host?->name,
            'organizer_email' => config('mail.from.address'),
            'sequence' => $sequence,
            'status' => $status,
            'method' => $night->isCancelled() ? 'CANCEL' : 'PUBLISH',
        ];
    }

    /** Upsert the sync row and work out this export's SEQUENCE (FR-6, BR-1). */
    private function recordSync(int $userId, string $provider, string $uid, MovieNight $night, ?CalendarSyncEvent $existing): int
    {
        $sequence = 0;

        if ($existing) {
            $sequence = $existing->sequence;

            if ($night->updated_at && $existing->updated_at && $night->updated_at->gt($existing->updated_at)) {
                $sequence++;
            }
        }

        CalendarSyncEvent::updateOrCreate(
            ['user_id' => $userId, 'provider' => $provider, 'external_event_id' => $uid],
            [
                'movie_night_id' => $night->id,
                'movie_id' => $night->selected_movie_id,
                'starts_at' => $night->starts_at,
                'sequence' => $sequence,
            ]
        );

        return $sequence;
    }
}
