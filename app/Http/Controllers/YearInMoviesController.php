<?php

namespace App\Http\Controllers;

use App\Services\YearStatsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** «My year in movies» (S3-21): the signed-in member's own numbers only; no route takes a user id. */
class YearInMoviesController extends Controller
{
    public function __invoke(Request $request, YearStatsService $stats, ?int $year = null): View
    {
        $currentYear = (int) now(YearStatsService::TIMEZONE)->year;
        $year ??= $currentYear;

        abort_if($year < 2000 || $year > $currentYear, 404);

        return view('stats.year', [
            'stats' => $stats->forUser($request->user(), $year),
            'year' => $year,
        ]);
    }
}
