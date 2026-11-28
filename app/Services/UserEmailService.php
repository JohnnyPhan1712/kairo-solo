<?php

namespace App\Services;

use App\Mail\NotificationMail;
use App\Models\User;
use App\Models\UserEmail;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Email phụ (Email forwarding kiểu Asana, kế hoạch docs/plans/2026-11-28-email-forwarding.md, Q3, Q9): tối đa 5, xác minh bằng
 * link gửi tới chính email đó (24 giờ), duy nhất toàn hệ thống; chỉ để nhận ra người gửi thư tới địa chỉ chung.
 */
class UserEmailService
{
    const MAX = 5;

    const SENDS_PER_HOUR = 3; // thư xác minh mỗi địa chỉ mỗi giờ, tính cả thêm lại sau khi xóa: không dùng Kairo để dội thư vào hộp thư người khác

    public function add(User $user, string $email): UserEmail
    {
        $email = mb_strtolower(trim($email));
        Validator::make(['address' => $email], ['address' => ['required', 'string', 'email', 'max:255']], [], ['address' => 'email'])->validate();
        if (User::where('email', $email)->exists() || UserEmail::where('email', $email)
            ->where(fn ($q) => $q->where('user_id', $user->id)->orWhereNotNull('verified_at'))->exists()) {
            $this->fail('This email is already in use.');
        }
        $this->checkSends($email);

        try {
            $row = DB::transaction(function () use ($user, $email) {
                User::whereKey($user->id)->lockForUpdate()->first(); // hai lần thêm cùng lúc không vượt 5
                if ($user->emails()->count() >= self::MAX) {
                    $this->fail('You can add up to '.self::MAX.' emails.');
                }
                // Người khác thêm mà chưa xác minh: chủ hộp thư thật mới là người xác minh được, nên không giữ chỗ cho họ (chống chiếm email).
                // shortcut: người khác thêm lại liên tục thì hủy được dòng chờ của chủ thật (tối đa 3 lần/giờ); chặn hẳn khi bị lạm dụng
                UserEmail::where('email', $email)->whereNull('verified_at')->delete();

                return $user->emails()->create(['email' => $email]);
            });
        } catch (UniqueConstraintViolationException) {
            $this->fail('This email is already in use.');
        }
        $this->mailLink($user, $row);

        return $row;
    }

    public function resend(UserEmail $row): void
    {
        if (! $row->verified_at) {
            $this->checkSends($row->email);
            $this->mailLink($row->user, $row);
        }
    }

    /** Link trong thư (route có chữ ký, hết hạn 24 giờ). Email đã thành email chính của ai đó trong lúc chờ thì không nhận. */
    public function verify(UserEmail $row): bool
    {
        if (User::where('email', $row->email)->exists()) {
            $row->delete();

            return false;
        }
        $row->verified_at ??= now();
        $row->save();

        return true;
    }

    /** Email phụ đã xác minh của người khác: không dùng làm email chính hay email phụ được nữa (Q9). */
    public static function takenBySomeoneElse(string $email, ?int $userId = null): bool
    {
        return UserEmail::where('email', mb_strtolower(trim($email)))->whereNotNull('verified_at')
            ->when($userId, fn ($q) => $q->where('user_id', '!=', $userId))->exists();
    }

    /** Email chính đổi sang một email phụ: bỏ dòng email phụ của mình và mọi dòng chưa xác minh của người khác. */
    public static function primaryChanged(User $user): void
    {
        UserEmail::where('email', $user->email)->where(fn ($q) => $q->where('user_id', $user->id)->orWhereNull('verified_at'))->delete();
    }

    private function checkSends(string $email): void
    {
        if (RateLimiter::tooManyAttempts('user-email:'.sha1($email), self::SENDS_PER_HOUR)) {
            $this->fail('Too many emails sent to this address. Try again in an hour.');
        }
    }

    /** Chỉ tính lượt khi thư thật sự gửi (thêm thất bại thì không mất lượt). */
    private function mailLink(User $user, UserEmail $row): void
    {
        RateLimiter::hit('user-email:'.sha1($row->email), 3600);
        Mail::to($row->email)->queue(new NotificationMail('verify-email', 'Confirm your email for Kairo', [
            'name' => $user->name, 'email' => $row->email, 'account' => $user->email,
            'url' => URL::temporarySignedRoute('emails.verify', now()->addDay(), ['userEmail' => $row->id]),
        ]));
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['address' => $message]);
    }
}
