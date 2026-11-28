<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Services\UserEmailService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** UC03: hồ sơ; đổi mật khẩu chỉ qua PUT /settings/password (ProfileController::password) (Đợt 26: múi giờ tự theo trình duyệt; giờ làm việc sang ScheduleUpdateRequest). */
class ProfileUpdateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($this->user()->id),
                fn ($attr, $value, $fail) => UserEmailService::takenBySomeoneElse((string) $value, $this->user()->id) && $fail('This email is already in use.')],
            'about' => ['nullable', 'string', 'max:500'], // Đợt 25
        ];
    }
}
