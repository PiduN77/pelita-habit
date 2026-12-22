<?php

namespace App\Http\Controllers;

use App\Http\Requests\Activities\SaveActivityRequest;
use App\Models\Activity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ActivityController extends Controller
{
    public function index(Request $request): Response
    {
        $today = today_for($request->user())->toDateString();
        $activities = $request->user()->activities()
            ->orderBy('activity_date')
            ->orderByRaw('activity_time is null')
            ->orderBy('activity_time')
            ->orderBy('id')
            ->get();
        [$done, $open] = $activities->partition(fn (Activity $activity) => $activity->completed_at !== null);

        return Inertia::render('activities/Index', [
            'today' => $today,
            'overdue' => $open->where('activity_date', '<', $today)->values(),
            'upcoming' => $open->where('activity_date', '>=', $today)->values(),
            'done' => $done->reverse()->values(),
        ]);
    }

    public function store(SaveActivityRequest $request): RedirectResponse
    {
        $request->user()->activities()->create($request->validated());

        return back()->with('success', 'Kegiatan ditambahkan.');
    }

    public function update(SaveActivityRequest $request, Activity $activity): RedirectResponse
    {
        $activity->update($request->validated());

        return back()->with('success', 'Perubahan disimpan.');
    }

    public function destroy(Activity $activity): RedirectResponse
    {
        Gate::authorize('delete', $activity);

        $activity->delete();

        return back()->with('success', 'Kegiatan dihapus.');
    }

    public function toggle(Request $request, Activity $activity): RedirectResponse
    {
        Gate::authorize('update', $activity);

        $request->validate(['done' => ['sometimes', 'boolean']]);
        $done = $request->has('done') ? $request->boolean('done') : $activity->completed_at === null;
        $activity->update(['completed_at' => $done ? ($activity->completed_at ?? now()) : null]);

        return back();
    }
}
