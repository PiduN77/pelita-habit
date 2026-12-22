<?php

namespace App\Services;

use App\Models\Habit;

class CheckInService
{
    /** `$done` null berarti membalik status. */
    public function toggle(Habit $habit, string $date, ?bool $done = null): void
    {
        $done ??= ! $habit->logs()->where('log_date', $date)->exists();

        if ($done) {
            $habit->logs()->createOrFirst(['log_date' => $date]);
        } else {
            $habit->logs()->where('log_date', $date)->delete();
        }
    }
}
