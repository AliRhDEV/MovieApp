<?php

namespace Database\Seeders\Showcase;

use App\Models\Genre;
use App\Models\Movie;
use App\Models\MovieCredit;
use App\Models\Person;

/** Genres, movies, directors and main cast, all with their real TMDB ids. */
class CatalogSeeder extends ShowcaseStep
{
    /** TMDB's movie genres, so every genre filter has a matching row. */
    private const GENRES = [
        28 => 'Action', 12 => 'Adventure', 16 => 'Animation', 35 => 'Comedy', 80 => 'Crime',
        99 => 'Documentary', 18 => 'Drama', 10751 => 'Family', 14 => 'Fantasy', 36 => 'History',
        27 => 'Horror', 10402 => 'Music', 9648 => 'Mystery', 10749 => 'Romance',
        878 => 'Science Fiction', 10770 => 'TV Movie', 53 => 'Thriller', 10752 => 'War', 37 => 'Western',
    ];

    public function run(): void
    {
        $genres = collect(self::GENRES)->map(
            fn (string $name, int $tmdbId) => Genre::firstOrCreate(['tmdb_id' => $tmdbId], ['name' => $name])
        );

        foreach ($this->data('movies') as $tmdbId => $data) {
            // updateOrCreate: older demo seeders stored the same TMDB ids with shorter details.
            $movie = Movie::updateOrCreate(['tmdb_id' => $tmdbId], [
                'title' => $data['title'],
                'overview' => $data['overview'],
                'release_date' => $data['release_date'],
                'runtime' => $data['runtime'],
                'poster_path' => $data['poster'],
                'backdrop_path' => $data['backdrop'],
                'trailer_url' => $data['trailer'],
                'original_language' => $data['language'],
                'tmdb_vote_average' => $data['vote_average'],
                'tmdb_vote_count' => $data['vote_count'],
                'tmdb_popularity' => $data['popularity'],
            ]);

            $movie->genres()->syncWithoutDetaching(
                collect($data['genres'])->map(fn (int $id) => $genres[$id]->id)->all()
            );

            [$personId, $name, $profile, $creditId] = $data['director'];
            $this->credit($movie, $this->person($personId, $name, $profile), $creditId, 'director');

            foreach ($data['cast'] as $order => [$personId, $name, $character, $profile, $creditId]) {
                $this->credit($movie, $this->person($personId, $name, $profile), $creditId, 'actor', $character, $order);
            }
        }
    }

    private function person(int $tmdbId, string $name, ?string $profile): Person
    {
        return Person::updateOrCreate(['tmdb_id' => $tmdbId], ['name' => $name, 'profile_path' => $profile]);
    }

    private function credit(Movie $movie, Person $person, string $creditId, string $type, ?string $character = null, ?int $order = null): void
    {
        MovieCredit::updateOrCreate(['tmdb_credit_id' => $creditId], [
            'movie_id' => $movie->id,
            'person_id' => $person->id,
            'credit_type' => $type,
            'character_name' => $character,
            'cast_order' => $order,
        ]);
    }
}
