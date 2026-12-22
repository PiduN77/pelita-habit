<?php

namespace App\Http\Controllers;

use App\Http\Requests\Habits\CheckInRequest;
use App\Models\Habit;
use App\Services\CheckInService;
use Illuminate\Http\RedirectResponse;

class CheckInController extends Controller
{
    public function toggle(CheckInRequest $request, Habit $habit, CheckInService $service): RedirectResponse
    {
        $service->toggle(
            $habit,
            $request->checkInDate(),
            $request->has('done') ? $request->boolean('done') : null,
        );

        return back();
    }

    public function note(CheckInRequest $request, Habit $habit): RedirectResponse
    {
        $habit->logs()
            ->where('log_date', $request->checkInDate())
            ->firstOrFail()
            ->update(['note' => $request->validated('note')]);

        return back();
    }
}
