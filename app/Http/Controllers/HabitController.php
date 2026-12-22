<?php

namespace App\Http\Controllers;

use App\Http\Requests\Habits\ReorderHabitsRequest;
use App\Http\Requests\Habits\SaveHabitRequest;
use App\Models\Habit;
use App\Models\HabitLog;
use App\Services\HabitStatsService;
use App\Services\YearStatsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class HabitController extends Controller
{
    public function index(Request $request): Response
    {
        $habits = $request->user()->habits()->ordered()->get();

        return Inertia::render('habits/Index', [
            'active' => $habits->whereNull('archived_at')->values(),
            'archived' => $habits->whereNotNull('archived_at')->values(),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('habits/Create', [
            'today' => today_for($request->user())->toDateString(),
        ]);
    }

    public function store(SaveHabitRequest $request): RedirectResponse
    {
        $request->user()->habits()->create([
            ...$request->habitData(),
            'sort_order' => (int) $request->user()->habits()->max('sort_order') + 1,
        ]);

        return to_route('habits.index')->with('success', 'Habit ditambahkan.');
    }

    public function show(Request $request, Habit $habit, HabitStatsService $stats, YearStatsService $years): Response
    {
        Gate::authorize('view', $habit);

        $habit->load('logs')->setRelation('user', $request->user());
        $today = today_for($request->user());
        $year = $this->year($request, $today->year);
        $dates = $stats->datesInYear($habit, $year);

        return Inertia::render('habits/Show', [
            'habit' => $habit->withoutRelations(),
            'year' => $year,
            'firstYear' => $years->firstYear($request->user()),
            'today' => $today->toDateString(),
            'doneToday' => $habit->logs->contains('log_date', $today->toDateString()),
            'stats' => [
                'current_streak' => $stats->currentStreak($habit),
                'longest_streak' => $stats->longestStreak($habit),
                'rate' => $stats->completionRate($habit, $year),
                'week_count' => $stats->weekCount($habit, $today),
                'total' => count($dates),
                'best_month' => $stats->bestMonth($dates, $year),
            ],
            'counts' => (object) array_fill_keys($dates, 1),
            'notes' => (object) $habit->logs
                ->filter(fn (HabitLog $log) => $log->note !== null && str_starts_with($log->log_date, "$year-"))
                ->sortByDesc('log_date')
                ->pluck('note', 'log_date')
                ->all(),
            'recent' => $habit->logs
                ->whereBetween('log_date', [
                    $today->subDays(HabitStatsService::BACKFILL_DAYS)->toDateString(),
                    $today->toDateString(),
                ])
                ->sortByDesc('log_date')
                ->values()
                ->map(fn (HabitLog $log) => ['date' => $log->log_date, 'note' => $log->note]),
        ]);
    }

    public function edit(Habit $habit): Response
    {
        Gate::authorize('update', $habit);

        return Inertia::render('habits/Edit', ['habit' => $habit]);
    }

    public function update(SaveHabitRequest $request, Habit $habit): RedirectResponse
    {
        $habit->update($request->habitData());

        return to_route('habits.show', $habit)->with('success', 'Perubahan disimpan.');
    }

    public function destroy(Habit $habit): RedirectResponse
    {
        Gate::authorize('delete', $habit);

        $habit->delete();

        return to_route('habits.index')->with('success', 'Habit dihapus.');
    }

    public function archive(Habit $habit): RedirectResponse
    {
        Gate::authorize('update', $habit);

        $archive = $habit->archived_at === null;
        $habit->update(['archived_at' => $archive ? now() : null]);

        return back()->with('success', $archive ? 'Habit diarsipkan.' : 'Habit diaktifkan lagi.');
    }

    public function reorder(ReorderHabitsRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            foreach ($request->validated('ids') as $order => $id) {
                $request->user()->habits()->whereKey($id)->update(['sort_order' => $order]);
            }
        });

        return back();
    }
}
