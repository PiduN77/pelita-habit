<?php

namespace App\Http\Requests\Habits;

use Illuminate\Foundation\Http\FormRequest;

class SaveHabitRequest extends FormRequest
{
    public function authorize(): bool
    {
        $habit = $this->route('habit');

        return $habit === null || $this->user()->can('update', $habit);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'icon' => ['required', 'string', 'max:32', 'regex:/^[a-z0-9-]+$/'],
            'frequency_type' => ['required', 'in:daily,weekly'],
            'target_per_week' => ['exclude_if:frequency_type,daily', 'required', 'integer', 'between:1,7'],
            'start_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:2100-12-31'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function habitData(): array
    {
        return ['target_per_week' => null, ...$this->validated()];
    }
}
