<?php

namespace App\Services;

use App\Models\Habit;
use Carbon\CarbonImmutable;

class HabitStatsService
{
    public const BACKFILL_DAYS = 7;

    public function currentStreak(Habit $habit): int
    {
        $today = today_for($habit->user);

        if ($habit->isWeekly()) {
            $done = $this->successfulWeeks($habit);
            $cursor = $this->weekStart($habit, $today);
            $step = 7;
        } else {
            $done = array_fill_keys($this->dates($habit), true);
            $cursor = $today;
            $step = 1;
        }

        if (! isset($done[$cursor->toDateString()])) {
            $cursor = $cursor->subDays($step);
        }

        for ($streak = 0; isset($done[$cursor->toDateString()]); $streak++) {
            $cursor = $cursor->subDays($step);
        }

        return $streak;
    }

    public function longestStreak(Habit $habit, ?int $year = null): int
    {
        $step = $habit->isWeekly() ? 7 : 1;
        $dates = $habit->isWeekly()
            ? array_keys($this->successfulWeeks($habit))
            : $this->dates($habit);

        if ($year !== null) {
            $dates = array_filter($dates, fn (string $date) => $date <= "$year-12-31"
                && CarbonImmutable::parse($date)->addDays($step - 1)->toDateString() >= "$year-01-01");
        }

        $longest = $run = 0;
        $expected = null;

        foreach ($dates as $date) {
            $run = $date === $expected ? $run + 1 : 1;
            $longest = max($longest, $run);
            $expected = CarbonImmutable::parse($date)->addDays($step)->toDateString();
        }

        return $longest;
    }

    public function completionRate(Habit $habit, int $year): ?int
    {
        $end = $this->lastActiveDay($habit);
        $from = CarbonImmutable::parse(max($habit->start_date, "$year-01-01"));
        $to = CarbonImmutable::parse(min($end->toDateString(), "$year-12-31"));

        if ($from->greaterThan($to)) {
            return null;
        }

        [$done, $expected] = $habit->isWeekly()
            ? $this->weeklyTally($habit, $from, $to, $end)
            : $this->dailyTally($habit, $from, $to, $end);

        return $expected === 0 ? null : intdiv($done * 100, $expected);
    }

    public function weekCount(Habit $habit, CarbonImmutable $date): int
    {
        $start = $this->weekStart($habit, $date);

        return $this->countBetween($habit, $start, $start->addDays(6));
    }

    public function totalCheckIns(Habit $habit, int $year): int
    {
        return count($this->datesInYear($habit, $year));
    }

    /**
     * @param  list<string>  $dates
     * @return array{month: int, count: int, days: int}|null
     */
    public function bestMonth(array $dates, int $year): ?array
    {
        if ($dates === []) {
            return null;
        }

        $months = array_count_values(array_map(fn (string $date) => (int) substr($date, 5, 2), $dates));
        ksort($months);
        $month = array_search(max($months), $months, true);

        return [
            'month' => $month,
            'count' => $months[$month],
            'days' => CarbonImmutable::create($year, $month)->daysInMonth,
        ];
    }

    public function lastActiveDay(Habit $habit): CarbonImmutable
    {
        $today = today_for($habit->user);

        if ($habit->archived_at === null) {
            return $today;
        }

        $archived = CarbonImmutable::parse(
            $habit->archived_at->setTimezone($habit->user->timezone)->toDateString(),
        );

        return $archived->min($today);
    }

    /**
     * @return list<string>
     */
    public function dates(Habit $habit): array
    {
        $today = today_for($habit->user)->toDateString();

        return $habit->logs
            ->pluck('log_date')
            ->filter(fn (string $date) => $date <= $today)
            ->sort()
            ->values()
            ->all();
    }

    /** @return list<string> */
    public function datesInYear(Habit $habit, int $year): array
    {
        return array_values(array_filter(
            $this->dates($habit),
            fn (string $date) => str_starts_with($date, "$year-"),
        ));
    }

    /** @return array{int, int} */
    private function dailyTally(Habit $habit, CarbonImmutable $from, CarbonImmutable $to, CarbonImmutable $end): array
    {
        $done = $this->countBetween($habit, $from, $to);
        $expected = (int) $from->diffInDays($to) + 1;

        if ($to->equalTo($end) && $this->countBetween($habit, $end, $end) === 0) {
            $expected--;
        }

        return [$done, $expected];
    }

    /**
     * @return array{int, int}
     */
    private function weeklyTally(Habit $habit, CarbonImmutable $from, CarbonImmutable $to, CarbonImmutable $end): array
    {
        $start = CarbonImmutable::parse($habit->start_date);
        $done = $expected = 0;

        for ($week = $this->weekStart($habit, $from); $week->lessThanOrEqualTo($to); $week = $week->addDays(7)) {
            $weekEnd = $week->addDays(6);
            $firstDay = $week->max($start);
            $target = min($habit->target_per_week, (int) $firstDay->diffInDays($weekEnd) + 1);
            $count = min($target, $this->countBetween($habit, $firstDay, $weekEnd));

            if ($weekEnd->greaterThan($end) && $count < $target) {
                continue;
            }

            $done += $count;
            $expected += $target;
        }

        return [$done, $expected];
    }

    private function countBetween(Habit $habit, CarbonImmutable $from, CarbonImmutable $to): int
    {
        return $habit->logs
            ->whereBetween('log_date', [$from->toDateString(), $to->toDateString()])
            ->count();
    }

    /**
     * @return array<string, int>
     */
    private function successfulWeeks(Habit $habit): array
    {
        $weeks = [];

        foreach ($this->dates($habit) as $date) {
            $key = $this->weekStart($habit, CarbonImmutable::parse($date))->toDateString();
            $weeks[$key] = ($weeks[$key] ?? 0) + 1;
        }

        return array_filter($weeks, fn (int $count) => $count >= $habit->target_per_week);
    }

    private function weekStart(Habit $habit, CarbonImmutable $date): CarbonImmutable
    {
        return $date->startOfWeek($habit->user->week_starts_on);
    }
}
