<?php

namespace App\Services;

use App\Models\MovieNight;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use RuntimeException;
use Throwable;
use ZipArchive;

class UserDataExportService
{
    private array $temporaryFiles = [];

    public function build(User $user): string
    {
        if (! extension_loaded('zip')) {
            throw new RuntimeException('The PHP zip extension is required to export your data.');
        }

        $zipPath = $this->temporaryFile();
        $zip = new ZipArchive();

        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            $this->cleanup();
            throw new RuntimeException('Could not create the data export.');
        }

        try {
            $this->profile($zip, $user);
            $this->reviews($zip, $user);
            $this->lists($zip, $user);
            $this->watchlist($zip, $user);
            $this->history($zip, $user);
            $this->follows($zip, $user);
            $this->movieNights($zip, $user);
            $this->messages($zip, $user);
            $this->preferences($zip, $user);
            $this->readme($zip);

            if (! $zip->close()) {
                throw new RuntimeException('Could not finish the data export.');
            }

            $this->cleanup($zipPath);

            return $zipPath;
        } catch (Throwable $e) {
            $zip->close();
            $this->cleanup();

            throw $e;
        }
    }

    private function profile(ZipArchive $zip, User $user): void
    {
        $this->addText($zip, 'profile.json', $this->json([
            'name' => $user->name,
            'email' => $user->email,
            'bio' => $user->bio,
            'created_at' => $user->created_at?->toIso8601String(),
            'is_profile_public' => $user->is_profile_public,
            'show_activity' => $user->show_activity,
            'social_providers' => $user->socialAccounts()->pluck('provider')->unique()->values()->all(),
        ]));
    }

    private function reviews(ZipArchive $zip, User $user): void
    {
        $this->addCsv($zip, 'reviews.csv', [
            'movie_title', 'tmdb_id', 'rating', 'body', 'sentiment', 'created_at', 'updated_at', 'hidden',
        ], $user->reviews()->with('movie')->orderBy('id')->lazy(200), fn ($review) => [
            $review->movie?->title, $review->movie?->tmdb_id, $review->rating,
            $review->body, $review->sentiment, $review->created_at?->toIso8601String(),
            $review->updated_at?->toIso8601String(), $review->is_hidden ? '1' : '0',
        ]);
    }

    private function lists(ZipArchive $zip, User $user): void
    {
        $path = $this->temporaryFile();
        $handle = $this->openFile($path);

        try {
            fwrite($handle, '[');
            $firstList = true;

            foreach ($user->movieLists()->orderBy('id')->lazy(100) as $list) {
                fwrite($handle, ($firstList ? '' : ',').'{"title":'.$this->json($list->title, false)
                    .',"description":'.$this->json($list->description, false)
                    .',"public":'.$this->json($list->is_public, false)
                    .',"movies":[');
                $firstMovie = true;
                foreach ($list->items()->with('movie')->orderBy('id')->lazy(200) as $item) {
                    fwrite($handle, ($firstMovie ? '' : ',').$this->json([
                        'title' => $item->movie?->title,
                        'tmdb_id' => $item->movie?->tmdb_id,
                    ], false));
                    $firstMovie = false;
                }
                fwrite($handle, ']}');
                $firstList = false;
            }
            fwrite($handle, ']');
        } finally {
            fclose($handle);
        }

        $this->addFile($zip, $path, 'lists.json');
    }

    private function watchlist(ZipArchive $zip, User $user): void
    {
        $this->addCsv($zip, 'watchlist.csv', [
            'title', 'tmdb_id', 'added_at', 'watched_at',
        ], $user->watchlistItems()->with('movie')->orderBy('movie_id')->lazy(200), fn ($item) => [
            $item->movie?->title, $item->movie?->tmdb_id,
            $item->created_at?->toIso8601String(), $item->watched_at?->toIso8601String(),
        ]);
    }

    private function history(ZipArchive $zip, User $user): void
    {
        $this->addCsv($zip, 'history.csv', [
            'title', 'tmdb_id', 'watched_at',
        ], $user->watchHistory()->with('movie')->orderBy('id')->lazy(200), fn ($item) => [
            $item->movie?->title, $item->movie?->tmdb_id, $item->watched_at?->toIso8601String(),
        ]);
    }

    private function follows(ZipArchive $zip, User $user): void
    {
        $path = $this->temporaryFile();
        $handle = $this->openFile($path);

        try {
            fwrite($handle, '{"following":');
            $this->writePeople($handle, $user->following());
            fwrite($handle, ',"followers":');
            $this->writePeople($handle, $user->followers());
            fwrite($handle, '}');
        } finally {
            fclose($handle);
        }

        $this->addFile($zip, $path, 'follows.json');
    }

    private function movieNights(ZipArchive $zip, User $user): void
    {
        $nights = MovieNight::query()->visibleTo($user)
            ->with([
                'selectedMovie',
                'participants' => fn ($query) => $query->where('user_id', $user->id)
                    ->with('vote.candidate.movie'),
            ])->orderBy('id')->lazy(100);

        $this->addJsonRows($zip, 'movie-nights.json', $nights, function ($night) use ($user) {
            $mine = $night->participants->first();

            return [
                'title' => $night->title,
                'description' => $night->description,
                'starts_at' => $night->starts_at?->toIso8601String(),
                'location' => $night->location,
                'status' => $night->status,
                'hosted_by_me' => $night->host_user_id === $user->id,
                'my_response' => $mine?->response,
                'my_vote' => $mine?->vote?->candidate?->movie ? [
                    'title' => $mine->vote->candidate->movie->title,
                    'tmdb_id' => $mine->vote->candidate->movie->tmdb_id,
                ] : null,
                'selected_movie' => $night->selectedMovie ? [
                    'title' => $night->selectedMovie->title,
                    'tmdb_id' => $night->selectedMovie->tmdb_id,
                ] : null,
            ];
        });
    }

    private function messages(ZipArchive $zip, User $user): void
    {
        $this->addCsv($zip, 'messages.csv', [
            'room', 'body', 'created_at',
        ], $user->discussionMessages()->with('discussionRoom')->orderBy('id')->lazy(200), fn ($message) => [
            $message->discussionRoom?->name, $message->body, $message->created_at?->toIso8601String(),
        ]);
    }

    private function preferences(ZipArchive $zip, User $user): void
    {
        $this->addText($zip, 'preferences.json', $this->json([
            'genres' => $user->favoriteGenres()->get(['genres.name', 'genres.tmdb_id'])
                ->map(fn ($genre) => ['name' => $genre->name, 'tmdb_id' => $genre->tmdb_id])->all(),
            'people' => $user->favoritePeople()->get(['people.name', 'people.tmdb_id'])
                ->map(fn ($person) => ['name' => $person->name, 'tmdb_id' => $person->tmdb_id])->all(),
        ]));
    }

    private function readme(ZipArchive $zip): void
    {
        $this->addText($zip, 'README.txt', implode("\n", [
            'MovieApp account data export',
            '',
            'profile.json: Your name, email, bio, privacy settings and linked provider names.',
            'reviews.csv: Your reviews, ratings, sentiment and moderation visibility.',
            'lists.json: Your lists and the movies inside each list.',
            'watchlist.csv: Movies on your watchlist.',
            'history.csv: Movies you marked watched.',
            'follows.json: The members you follow and your followers.',
            'movie-nights.json: Movie nights you host or joined and your responses and votes.',
            'messages.csv: Your discussion messages.',
            'preferences.json: Your favourite genres and people.',
            '',
            'CSV files are UTF-8 with a BOM for spreadsheet programs.',
            'CSV cells that may be interpreted as formulas begin with an apostrophe.',
            '',
        ]));
    }

    private function writePeople($handle, BelongsToMany $relation): void
    {
        fwrite($handle, '[');
        $first = true;

        foreach ($relation->orderBy('users.id')->lazy(200) as $person) {
            fwrite($handle, ($first ? '' : ',').$this->json([
                'name' => $person->name,
                'profile_url' => $person->is_profile_public && ! $person->is_blocked
                    ? route('users.show', ['user' => $person->id]) : null,
            ], false));
            $first = false;
        }

        fwrite($handle, ']');
    }

    private function addCsv(ZipArchive $zip, string $name, array $headers, iterable $rows, callable $map): void
    {
        $path = $this->temporaryFile();
        $handle = $this->openFile($path);

        try {
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headers, ',', '"', '');

            foreach ($rows as $row) {
                fputcsv($handle, array_map(fn ($value) => $this->safeCsv($value), $map($row)), ',', '"', '');
            }
        } finally {
            fclose($handle);
        }

        $this->addFile($zip, $path, $name);
    }

    private function addJsonRows(ZipArchive $zip, string $name, iterable $rows, callable $map): void
    {
        $path = $this->temporaryFile();
        $handle = $this->openFile($path);

        try {
            fwrite($handle, '[');
            $first = true;
            foreach ($rows as $row) {
                fwrite($handle, ($first ? '' : ',').$this->json($map($row), false));
                $first = false;
            }
            fwrite($handle, ']');
        } finally {
            fclose($handle);
        }

        $this->addFile($zip, $path, $name);
    }

    private function safeCsv(mixed $value): string
    {
        $text = (string) ($value ?? '');

        return preg_match('/^[\x00-\x20]*[=+\-@]/', $text) ? "'".$text : $text;
    }

    private function json(mixed $data, bool $pretty = true): string
    {
        return json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
            | JSON_UNESCAPED_SLASHES | ($pretty ? JSON_PRETTY_PRINT : 0));
    }

    private function addText(ZipArchive $zip, string $name, string $text): void
    {
        if (! $zip->addFromString($name, $text)) {
            throw new RuntimeException("Could not add {$name} to the export.");
        }
    }

    private function addFile(ZipArchive $zip, string $path, string $name): void
    {
        if (! $zip->addFile($path, $name)) {
            throw new RuntimeException("Could not add {$name} to the export.");
        }
    }

    private function temporaryFile(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'movieapp-export-');
        if ($path === false) {
            throw new RuntimeException('Could not create a temporary export file.');
        }

        $this->temporaryFiles[] = $path;

        return $path;
    }

    private function openFile(string $path)
    {
        $handle = fopen($path, 'wb');
        if ($handle === false) {
            throw new RuntimeException('Could not write a temporary export file.');
        }

        return $handle;
    }

    private function cleanup(?string $except = null): void
    {
        foreach ($this->temporaryFiles as $path) {
            if ($path !== $except && file_exists($path)) {
                unlink($path);
            }
        }

        $this->temporaryFiles = $except ? [$except] : [];
    }
}
