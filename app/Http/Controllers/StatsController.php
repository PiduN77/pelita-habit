<?php

namespace App\Http\Controllers;

use App\Services\YearStatsService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StatsController extends Controller
{
    public function index(Request $request, YearStatsService $stats): Response
    {
        $today = today_for($request->user());
        $year = $this->year($request, $today->year);

        return Inertia::render('Stats', [
            'year' => $year,
            'firstYear' => $stats->firstYear($request->user()),
            'today' => $today->toDateString(),
            'summary' => $stats->summary($request->user(), $year),
        ]);
    }

    public function review(Request $request, int $year, YearStatsService $stats): Response
    {
        $today = today_for($request->user());
        abort_if($year < 2000 || $year > $today->year, 404);

        return Inertia::render('Review', [
            'year' => $year,
            'today' => $today->toDateString(),
            'summary' => $stats->summary($request->user(), $year),
            'activities' => $stats->activities($request->user(), $year),
        ]);
    }
}
