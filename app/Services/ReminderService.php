<?php

namespace App\Services;

use App\Models\Habit;
use App\Models\User;

class ReminderService
{
    public function __construct(private HabitStatsService $stats, private WebPushService $push) {}

    public function sendDue(): int
    {
        $sent = 0;

        foreach (User::whereNotNull('reminder_time')->with('pushSubscriptions')->lazyById() as $user) {
            $today = today_for($user)->toDateString();

            if ($user->reminded_on === $today || now($user->timezone)->format('H:i') < $user->reminder_time) {
                continue;
            }

            $user->forceFill(['reminded_on' => $today])->save();

            if ($this->hasUnfinished($user)) {
                $sent += $this->send($user);
            }
        }

        return $sent;
    }

    public function send(User $user): int
    {
        return $user->pushSubscriptions->filter(fn ($subscription) => $this->push->send($subscription))->count();
    }

    public function hasUnfinished(User $user): bool
    {
        $today = today_for($user);
        $day = $today->toDateString();
        $daysLeft = 7 - ($today->dayOfWeek - $user->week_starts_on + 7) % 7;

        return $user->habits()->active()->where('start_date', '<=', $day)->with('logs:id,habit_id,log_date')->get()
            ->each->setRelation('user', $user)
            ->contains(function (Habit $habit) use ($today, $day, $daysLeft) {
                if ($habit->logs->contains('log_date', $day)) {
                    return false;
                }

                // Habit mingguan baru diingatkan kalau sisa harinya sudah pas-pasan.
                return ! $habit->isWeekly()
                    || max(0, $habit->target_per_week - $this->stats->weekCount($habit, $today)) >= $daysLeft;
            });
    }
}
