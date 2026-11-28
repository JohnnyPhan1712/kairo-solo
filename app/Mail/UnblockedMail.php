<?php

namespace App\Mail;

use App\Models\Task;

/**
 * Thư "hết bị chặn" (Đợt 16). Q4 (kế hoạch Undo 2026-11-28): gửi trễ bằng thời hạn Undo; lúc gửi việc chặn phải còn xong và
 * việc chờ còn mở, hết bị chặn, không thì thôi (đã Undo, mở lại, hoặc việc chờ đã xong).
 */
class UnblockedMail extends NotificationMail
{
    public function __construct(public int $doneId, public int $waitingId, string $subjectLine, array $data)
    {
        parent::__construct('unblocked', $subjectLine, $data);
    }

    public function send($mailer)
    {
        $waiting = Task::find($this->waitingId);
        $still = Task::whereKey($this->doneId)->where('status', Task::DONE)->exists()
            && $waiting?->status === Task::TODO && ! $waiting->blockedBy()->where('status', '!=', Task::DONE)->exists();

        return $still ? parent::send($mailer) : null;
    }
}
