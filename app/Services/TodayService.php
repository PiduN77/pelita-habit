<?php

namespace App\Services;

use App\Models\Habit;
use App\Models\User;
use Carbon\CarbonImmutable;

class TodayService
{
    public function __construct(private HabitStatsService $stats) {}

    /**
     * @return array<string, mixed>
     */
    public function forDate(User $user, CarbonImmutable $date): array
    {
        $day = $date->toDateString();
        $end = min(today_for($user), $date->addDays(6));
        $week = collect(range(6, 0))->map(fn (int $daysAgo) => $end->subDays($daysAgo)->toDateString());
        $habits = $user->habits()->active()->ordered()
            ->with('logs:id,habit_id,log_date,note')
            ->get()
            ->each->setRelation('user', $user);

        return [
            'date' => $day,
            'habits' => $habits->where('start_date', '<=', $day)->values()->map(function (Habit $habit) use ($date, $day, $week) {
                $log = $habit->logs->firstWhere('log_date', $day);

                return [
                    'id' => $habit->id,
                    'name' => $habit->name,
                    'icon' => $habit->icon,
                    'target_per_week' => $habit->isWeekly() ? $habit->target_per_week : null,
                    'week_count' => $this->stats->weekCount($habit, $date),
                    'streak' => $this->stats->currentStreak($habit),
                    'done' => $log !== null,
                    'note' => $log?->note,
                    'days' => $week->map(fn (string $day) => $habit->logs->contains('log_date', $day)
                        ?: ($habit->start_date <= $day ? false : null)),
                ];
            }),
            'upcoming_habits' => $habits->where('start_date', '>', $day)->sortBy('start_date')->values()
                ->map(fn (Habit $habit) => $habit->only('id', 'name', 'icon', 'start_date')),
            'activities' => $user->activities()
                ->where('activity_date', $day)
                ->orderByRaw('activity_time is null')
                ->orderBy('activity_time')
                ->orderBy('id')
                ->get(),
            'week' => $week->map(function (string $day) use ($habits) {
                return [
                    'date' => $day,
                    'done' => $habits->filter(fn (Habit $habit) => $habit->logs->contains('log_date', $day))->count(),
                    'total' => $habits->filter(fn (Habit $habit) => $habit->start_date <= $day
                        || $habit->logs->contains('log_date', $day))->count(),
                ];
            }),
        ];
    }
}
