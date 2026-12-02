<?php

namespace Tests\Unit;

use App\Services\ActorGraphService;
use PHPUnit\Framework\TestCase;

/**
 * S4-24: the bidirectional search on small fake graphs (no TMDB, no database).
 * Nodes are "p:<id>" for people and "m:<id>" for movies; links go both ways.
 */
class ActorGraphServiceTest extends TestCase
{
    /** Builds the callback the service expects from a list of [person, movie] links. */
    private function graph(array $links, ?int &$calls = null): callable
    {
        $adjacency = [];

        foreach ($links as [$person, $movie]) {
            $adjacency["p:$person"][] = "m:$movie";
            $adjacency["m:$movie"][] = "p:$person";
        }

        return function (array $nodes) use ($adjacency, &$calls) {
            $calls = ($calls ?? 0) + count($nodes);

            return array_combine($nodes, array_map(fn ($node) => $adjacency[$node] ?? [], $nodes));
        };
    }

    public function test_two_people_in_the_same_movie_are_one_degree_apart(): void
    {
        $result = ActorGraphService::search('p:1', 'p:2', $this->graph([[1, 10], [2, 10]]));

        $this->assertTrue($result['found']);
        $this->assertSame(['p:1', 'm:10', 'p:2'], $result['nodes']);
    }

    public function test_a_chain_of_three_movies_alternates_person_and_movie(): void
    {
        // 1 -10- 2 -20- 3 -30- 4
        $result = ActorGraphService::search('p:1', 'p:4', $this->graph([[1, 10], [2, 10], [2, 20], [3, 20], [3, 30], [4, 30]]));

        $this->assertTrue($result['found']);
        $this->assertSame(['p:1', 'm:10', 'p:2', 'm:20', 'p:3', 'm:30', 'p:4'], $result['nodes']);

        foreach ($result['nodes'] as $index => $node) {
            $this->assertSame($index % 2 === 0 ? 'p:' : 'm:', substr($node, 0, 2));
        }
    }

    public function test_the_shortest_chain_wins_over_a_longer_one(): void
    {
        // The long way 1-2-3-4 and a direct movie 1-4.
        $links = [[1, 10], [2, 10], [2, 20], [3, 20], [3, 30], [4, 30], [1, 99], [4, 99]];

        $result = ActorGraphService::search('p:1', 'p:4', $this->graph($links));

        $this->assertSame(['p:1', 'm:99', 'p:4'], $result['nodes']);
    }

    public function test_the_answer_is_the_same_from_either_side(): void
    {
        $links = [[1, 10], [2, 10], [2, 20], [3, 20]];

        $forward = ActorGraphService::search('p:1', 'p:3', $this->graph($links));
        $backward = ActorGraphService::search('p:3', 'p:1', $this->graph($links));

        $this->assertTrue($backward['found']);
        $this->assertSame($forward['nodes'], array_reverse($backward['nodes']));
    }

    public function test_people_without_a_link_are_not_found(): void
    {
        $result = ActorGraphService::search('p:1', 'p:9', $this->graph([[1, 10], [2, 10], [9, 90], [8, 90]]));

        $this->assertFalse($result['found']);
        $this->assertSame([], $result['nodes']);
    }

    public function test_the_search_stops_after_the_call_budget(): void
    {
        // A long line of people: 1 -10- 2 -20- 3 ... far more steps than 5 calls can reach.
        $links = [];
        for ($i = 1; $i <= 40; $i++) {
            $links[] = [$i, $i * 10];
            $links[] = [$i + 1, $i * 10];
        }

        $calls = 0;
        $result = ActorGraphService::search('p:1', 'p:41', $this->graph($links, $calls), maxDegrees: 40, maxCalls: 5);

        $this->assertFalse($result['found']);
        $this->assertLessThanOrEqual(5, $calls);
        $this->assertLessThanOrEqual(5, $result['calls']);
    }

    public function test_the_search_stops_at_the_degree_limit(): void
    {
        // Four movies apart, but only three are allowed.
        $links = [[1, 10], [2, 10], [2, 20], [3, 20], [3, 30], [4, 30], [4, 40], [5, 40]];

        $this->assertFalse(ActorGraphService::search('p:1', 'p:5', $this->graph($links), maxDegrees: 3)['found']);
        $this->assertTrue(ActorGraphService::search('p:1', 'p:5', $this->graph($links), maxDegrees: 4)['found']);
    }

    public function test_it_meets_in_the_middle_with_fewer_calls_than_a_one_sided_search(): void
    {
        // Person 1 has 30 movies of their own; person 2 is in one of them, with person 3.
        $links = [[2, 100], [3, 100], [3, 101]];
        for ($movie = 1; $movie <= 30; $movie++) {
            $links[] = [1, $movie];
        }
        $links[] = [4, 101];
        $links[] = [1, 101];

        $calls = 0;
        $result = ActorGraphService::search('p:1', 'p:2', $this->graph($links, $calls));

        $this->assertTrue($result['found']);
        $this->assertLessThan(10, $calls);
    }

    public function test_the_same_person_is_a_chain_of_one(): void
    {
        $result = ActorGraphService::search('p:5', 'p:5', $this->graph([]));

        $this->assertTrue($result['found']);
        $this->assertSame(['p:5'], $result['nodes']);
        $this->assertSame(0, $result['calls']);
    }
}
