<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Một tuần (thứ Hai) đã nộp của một người (BR07.05), như Asana: `submitted` (In review, người nộp chỉ xem), `approved` (khóa cả người
 * nộp lẫn người duyệt tới khi Recall approval), `rejected` (người nộp sửa và nộp lại). Không có dòng là Draft (Not submitted).
 */
#[Fillable(['user_id', 'week', 'status', 'note', 'submitted_by', 'submitted_at', 'reviewed_by', 'reviewed_at', 'review_note'])]
class TimesheetSubmission extends Model
{
    const SUBMITTED = 'submitted';

    const APPROVED = 'approved';

    const REJECTED = 'rejected';

    /** Khóa giờ của chính người nộp; người duyệt chỉ bị khóa khi đã duyệt. */
    const LOCKS_SELF = [self::SUBMITTED, self::APPROVED];

    public $timestamps = false;

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime', 'reviewed_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /** @return BelongsTo<User, $this> */
    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    /** Thứ Hai của tuần chứa ngày $day; mọi người chia tuần như nhau (D6). */
    public static function monday(string $day): string
    {
        return CarbonImmutable::parse($day)->startOfWeek(CarbonInterface::MONDAY)->toDateString();
    }

    /**
     * Trạng thái khóa (submitted, approved) của tuần chứa một trong các ngày, null là sửa được. $self: người sửa là chính người
     * ghi (khóa cả khi đang In review); không thì chỉ tuần đã duyệt mới khóa.
     */
    public static function lockOf(int $userId, bool $self, string ...$days): ?string
    {
        // đọc bản mới nhất, không theo snapshot của giao dịch
        return self::where('user_id', $userId)->whereIn('week', array_map(self::monday(...), $days))
            ->whereIn('status', $self ? self::LOCKS_SELF : [self::APPROVED])->lockForUpdate()->value('status');
    }

    public static function covers(int $userId, string ...$days): bool
    {
        return (bool) self::lockOf($userId, true, ...$days);
    }
}
