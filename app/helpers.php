<?php

use App\Models\User;
use Carbon\CarbonImmutable;

if (! function_exists('today_for')) {
    /** Hari ini menurut timezone user, bukan server. */
    function today_for(User $user): CarbonImmutable
    {
        return CarbonImmutable::parse(now($user->timezone)->toDateString());
    }
}
