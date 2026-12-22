<?php

namespace App\Http\Requests\Habits;

use App\Services\HabitStatsService;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class CheckInRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('habit'));
    }

    protected function prepareForValidation(): void
    {
        $this->mergeIfMissing(['date' => today_for($this->user())->toDateString()]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'date' => ['bail', 'required', 'date_format:Y-m-d', $this->withinWindow(...)],
            'done' => ['sometimes', 'boolean'],
            'note' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    public function checkInDate(): string
    {
        return $this->validated('date');
    }

    private function withinWindow(string $attribute, string $date, Closure $fail): void
    {
        $habit = $this->route('habit');
        $today = today_for($this->user());

        if ($habit->archived_at !== null) {
            $fail('Habit ini sudah diarsipkan.');
        } elseif ($date > $today->toDateString()) {
            $fail('Belum bisa check-in untuk tanggal yang akan datang.');
        } elseif ($date < $today->subDays(HabitStatsService::BACKFILL_DAYS)->toDateString()) {
            $fail('Check-in hanya bisa diubah maksimal '.HabitStatsService::BACKFILL_DAYS.' hari ke belakang.');
        } elseif ($date < $habit->start_date) {
            $fail('Habit ini belum dimulai di tanggal tersebut.');
        }
    }
}
