<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Habit;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class YearStatsService
{
    public function __construct(private HabitStatsService $stats) {}

    /**
     * @return array<string, mixed>
     */
    public function summary(User $user, int $year): array
    {
        $habits = $this->habits($user, $year);
        $dates = $habits->flatMap(fn (Habit $habit) => $this->stats->datesInYear($habit, $year));

        $perHabit = $habits->map(fn (Habit $habit) => [
            'id' => $habit->id,
            'name' => $habit->name,
            'icon' => $habit->icon,
            'archived' => $habit->archived_at !== null,
            'rate' => $this->stats->completionRate($habit, $year),
            'total' => $this->stats->totalCheckIns($habit, $year),
            'longest_streak' => $this->stats->longestStreak($habit, $year),
            'unit' => $habit->isWeekly() ? 'minggu' : 'hari',
            'per_week' => $habit->isWeekly() ? $habit->target_per_week : 7,
            'dates' => $this->stats->datesInYear($habit, $year),
        ])->values();

        $rated = $perHabit->whereNotNull('rate');

        return [
            'total' => $dates->count(),
            'average_rate' => $rated->isEmpty() ? null : (int) floor($rated->avg('rate')),
            // Disamakan dalam hari.
            'best_streak' => $perHabit
                ->where('longest_streak', '>', 0)
                ->sortByDesc(fn (array $habit) => $habit['longest_streak'] * ($habit['unit'] === 'minggu' ? 7 : 1))
                ->first(),
            'most_consistent' => $rated->where('rate', '>', 0)->sortByDesc('rate')->first(),
            'best_month' => $this->stats->bestMonth($dates->all(), $year),
            'habits' => $perHabit,
            'heatmap' => [
                'counts' => (object) $dates->countBy()->sortKeys()->all(),
                'active' => (object) $this->activePerDay($user, $habits, $year),
                'markers' => (object) $this->completedActivities($user, $year)
                    ->groupBy('activity_date')
                    ->map(fn (Collection $activities) => $activities->pluck('title'))
                    ->all(),
            ],
        ];
    }

    /**
     * @return array{done: int, highlights: Collection<int, Activity>}
     */
    public function activities(User $user, int $year): array
    {
        $completed = $this->completedActivities($user, $year);

        return [
            'done' => $completed->count(),
            'highlights' => $completed->where('is_highlight', true)->values(),
        ];
    }

    public function firstYear(User $user): int
    {
        $first = collect([
            $user->habits()->min('start_date'),
            $user->habits()->join('habit_logs', 'habit_logs.habit_id', '=', 'habits.id')->min('log_date'),
            $user->activities()->min('activity_date'),
        ])->filter()->min();
        $current = today_for($user)->year;

        return $first === null ? $current : min($current, (int) substr($first, 0, 4));
    }

    /**
     * @return Collection<int, Habit>
     */
    private function habits(User $user, int $year): Collection
    {
        return $user->habits()
            ->ordered()
            ->with('logs:id,habit_id,log_date')
            ->get()
            ->each->setRelation('user', $user)
            ->filter(fn (Habit $habit) => $this->stats->totalCheckIns($habit, $year) > 0 || (
                $habit->start_date <= "$year-12-31"
                && $this->stats->lastActiveDay($habit)->toDateString() >= max("$year-01-01", $habit->start_date)
            ))
            ->values();
    }

    /**
     * @param  Collection<int, Habit>  $habits
     * @return array<string, int>
     */
    private function activePerDay(User $user, Collection $habits, int $year): array
    {
        $ranges = $habits->map(fn (Habit $habit) => [
            min([$habit->start_date, ...$this->stats->dates($habit)]),
            $this->stats->lastActiveDay($habit)->toDateString(),
        ]);
        $end = min(today_for($user)->toDateString(), "$year-12-31");
        $active = [];

        for ($day = CarbonImmutable::create($year); ($date = $day->toDateString()) <= $end; $day = $day->addDay()) {
            $count = $ranges->filter(fn (array $range) => $range[0] <= $date && $date <= $range[1])->count();

            if ($count > 0) {
                $active[$date] = $count;
            }
        }

        return $active;
    }

    /** @return Collection<int, Activity> */
    private function completedActivities(User $user, int $year): Collection
    {
        return $user->activities()
            ->whereNotNull('completed_at')
            ->whereBetween('activity_date', ["$year-01-01", "$year-12-31"])
            ->orderBy('activity_date')
            ->orderBy('id')
            ->get();
    }
}
