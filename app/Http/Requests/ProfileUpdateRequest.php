<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * UC01.03: hồ sơ; đổi mật khẩu chỉ qua PUT /settings/password (ProfileController::password) (Đợt 26: múi giờ tự theo trình duyệt;
 * giờ làm việc sang ScheduleUpdateRequest). Email đăng nhập không sửa được (Q13, 2026-11-29): do quản trị viên cấp; gửi thư từ
 * email khác thì thêm ở Settings › Account › Manage emails.
 */
class ProfileUpdateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'about' => ['nullable', 'string', 'max:500'], // Đợt 25
        ];
    }
}
