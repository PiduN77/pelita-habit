<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ReminderRequest;
use App\Models\PushSubscription;
use App\Services\ReminderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ReminderController extends Controller
{
    public function update(ReminderRequest $request): RedirectResponse
    {
        $user = $request->user();
        $time = $request->validated('time');
        $endpoint = $request->validated('endpoint');

        if ($endpoint !== null) {
            PushSubscription::updateOrCreate(
                ['endpoint_hash' => hash('sha256', $endpoint)],
                ['endpoint' => $endpoint, 'user_id' => $user->id],
            );
        }

        // Jam yang sudah lewat baru berlaku besok.
        $passed = now($user->timezone)->format('H:i') >= $time;
        $user->forceFill([
            'reminder_time' => $time,
            'reminded_on' => $passed ? today_for($user)->toDateString() : null,
        ])->save();

        return back()->with('success', 'Pengingat disimpan.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->user()->forceFill(['reminder_time' => null])->save();
        $request->user()->pushSubscriptions()->delete();

        return back()->with('success', 'Pengingat dimatikan.');
    }

    public function test(Request $request, ReminderService $reminders): RedirectResponse
    {
        if ($reminders->send($request->user()) === 0) {
            throw ValidationException::withMessages(['time' => 'Pengingat gagal dikirim. Matikan lalu nyalakan lagi.']);
        }

        return back()->with('success', 'Terkirim. Cek notifikasimu.');
    }
}
