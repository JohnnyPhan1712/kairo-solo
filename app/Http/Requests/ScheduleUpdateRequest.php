<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Đợt 26: giờ làm việc (tách khỏi Profile, PATCH /settings/schedule). hours chỉ gồm ngày làm, khóa là weekday (0 là Chủ nhật). */
class ScheduleUpdateRequest extends FormRequest
{
    public function rules(): array
    {
        $step = fn ($attribute, $value, $fail) => (int) substr((string) $value, 3, 2) % 15 && $fail('Use 15-minute steps.');

        return [
            'hours' => ['array', fn ($attribute, $value, $fail) => array_diff(array_keys($value), range(0, 6)) && $fail('Unknown day.')],
            'hours.*.start' => ['required', 'date_format:H:i', $step],
            'hours.*.end' => ['required', 'date_format:H:i', 'after:hours.*.start', $step],
        ];
    }

    public function messages(): array
    {
        return [
            'hours.*.end.after' => 'End must be after start.',
        ];
    }
}
