<?php

namespace App\Http\Requests\Activities;

use Illuminate\Foundation\Http\FormRequest;

class SaveActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        $activity = $this->route('activity');

        return $activity === null || $this->user()->can('update', $activity);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'activity_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:2100-12-31'],
            'activity_time' => ['nullable', 'date_format:H:i'],
            'icon' => ['required', 'string', 'max:32', 'regex:/^[a-z0-9-]+$/'],
            'is_highlight' => ['boolean'],
        ];
    }
}
