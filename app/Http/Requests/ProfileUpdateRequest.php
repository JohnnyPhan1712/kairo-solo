<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** UC03: hồ sơ, mật khẩu, múi giờ, giờ làm việc. hours chỉ gồm ngày làm, khóa là weekday (0 là Chủ nhật). */
class ProfileUpdateRequest extends FormRequest
{
    public function rules(): array
    {
        $step = fn ($attribute, $value, $fail) => (int) substr((string) $value, 3, 2) % 15 && $fail('Use 15-minute steps.');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($this->user()->id)],
            'timezone' => ['required', 'timezone:all'],
            'current_password' => ['nullable', 'required_with:password', 'current_password'],
            'password' => ['nullable', 'confirmed', Password::defaults()],
            'hours' => ['array', fn ($attribute, $value, $fail) => array_diff(array_keys($value), range(0, 6)) && $fail('Unknown day.')],
            'hours.*.start' => ['required', 'date_format:H:i', $step],
            'hours.*.end' => ['required', 'date_format:H:i', 'after:hours.*.start', $step],
            // Đợt 21: giờ nghỉ trưa (như SP), bật thì cần giờ bắt đầu và kết thúc
            'lunch' => ['boolean'],
            'lunch_start' => ['exclude_unless:lunch,1', 'required', 'date_format:H:i', $step],
            'lunch_end' => ['exclude_unless:lunch,1', 'required', 'date_format:H:i', 'after:lunch_start', $step],
        ];
    }

    public function messages(): array
    {
        return [
            'hours.*.end.after' => 'End must be after start.',
            'lunch_end.after' => 'Lunch break must end after it starts.',
            'current_password.current_password' => 'The current password is incorrect.',
        ];
    }
}
