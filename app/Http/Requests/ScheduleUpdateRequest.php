<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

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
            'lunch' => ['sometimes', 'nullable', 'array'], // null là tắt
            'lunch.start' => ['required_with:lunch', 'date_format:H:i', $step],
            'lunch.end' => ['required_with:lunch', 'date_format:H:i', 'after:lunch.start', $step],
        ];
    }

    /** Giờ nghỉ trưa (gửi kèm, hoặc đang lưu khi chỉ đổi giờ làm) nằm trong giờ làm của mọi ngày làm. */
    public function after(): array
    {
        return [function (Validator $validator) {
            $user = $this->user();
            $lunch = $this->has('lunch') ? $this->input('lunch')
                : ($user->lunch_from ? ['start' => substr($user->lunch_from, 0, 5), 'end' => substr($user->lunch_to, 0, 5)] : null);
            if (! $lunch || $validator->errors()->isNotEmpty()) {
                return;
            }
            if (collect($this->input('hours'))->contains(fn ($h) => $lunch['start'] < $h['start'] || $lunch['end'] > $h['end'])) {
                $validator->errors()->add('lunch.start', 'Lunch break must be within your working hours.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'hours.*.end.after' => 'End must be after start.',
            'lunch.end.after' => 'Lunch break must end after it starts.',
        ];
    }
}
