<?php

namespace App\Http\Controllers;

use App\Services\HabitStatsService;
use App\Services\TodayService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TodayController extends Controller
{
    public function __invoke(Request $request, TodayService $service): Response|RedirectResponse
    {
        $today = today_for($request->user());
        $oldest = $today->subDays(HabitStatsService::BACKFILL_DAYS);
        $date = $request->query('date', $today->toDateString());

        if (! is_string($date) || ! CarbonImmutable::hasFormat($date, 'Y-m-d')
            || $date > $today->toDateString() || $date < $oldest->toDateString()) {
            return to_route('dashboard');
        }

        return Inertia::render('Today', [
            ...$service->forDate($request->user(), CarbonImmutable::parse($date)),
            'today' => $today->toDateString(),
            'oldest' => $oldest->toDateString(),
        ]);
    }
}
