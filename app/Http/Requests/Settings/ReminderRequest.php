<?php

namespace App\Http\Requests\Settings;

use App\Services\WebPushService;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class ReminderRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'time' => ['required', 'date_format:H:i'],
            'endpoint' => ['nullable', 'string', 'max:2000', function (string $attribute, string $value, Closure $fail) {
                if (! WebPushService::allows($value)) {
                    $fail('Browser ini belum didukung untuk pengingat.');
                }
            }],
        ];
    }
}
