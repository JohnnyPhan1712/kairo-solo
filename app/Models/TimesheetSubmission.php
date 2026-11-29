<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Một tuần (thứ Hai) đã nộp của một người (BR108). */
#[Fillable(['user_id', 'week', 'submitted_at'])]
class TimesheetSubmission extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime'];
    }

    /** Thứ Hai của tuần chứa ngày $day; mọi người chia tuần như nhau (D6). */
    public static function monday(string $day): string
    {
        return CarbonImmutable::parse($day)->startOfWeek(CarbonInterface::MONDAY)->toDateString();
    }

    public static function covers(int $userId, string ...$days): bool
    {
        // đọc bản mới nhất, không theo snapshot của giao dịch
        return self::where('user_id', $userId)->whereIn('week', array_map(self::monday(...), $days))->lockForUpdate()->exists();
    }
}
