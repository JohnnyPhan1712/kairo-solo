<?php

namespace App\Services;

use App\Models\InboundEmail;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Module Email-to-task, xuất lịch (UC31). Phụ trách: Phát. Email tới địa chỉ riêng thành một việc trong My tasks, hoặc việc chưa giao
 * trong một dự án khi gửi tới `{token}+p{id}@...` (chốt 2026-11-04; BR33, BR43).
 */
class EmailToTaskService
{
    const MAX_FILES = 10;

    public function __construct(private DocumentService $documents, private TaskService $tasks) {}

    /** Địa chỉ nhận của một người, hoặc của một dự án của họ (dấu cộng, Mailgun Route `.*@domain` vẫn bắt). */
    public static function address(User $user, ?Project $project = null): string
    {
        return $user->inbox_token.($project ? '+p'.$project->id : '').'@'.config('services.inbound_email.domain');
    }

    /**
     * Trả việc mới, hoặc null khi bỏ qua (địa chỉ lạ, tài khoản khóa, email đã xử lý). Bản ghi email được ghi trước, không kiểm
     * tra trước: hai lần gọi cùng lúc thì lần sau vướng khóa duy nhất (user_id, message_id) và hoàn tác (BR33, NFR08).
     * Địa chỉ dự án mà không còn quyền Biên tập, dự án lưu trữ, trong Trash hay mã sai thì việc về Inbox, email không mất.
     *
     * @param  array<int, \Illuminate\Http\UploadedFile>  $files
     */
    public function receive(string $recipient, string $messageId, string $subject, string $sender, string $body, array $files): ?Task
    {
        [$token, $tag] = explode('+', strtolower(strstr($recipient, '@', true) ?: ''), 2) + [1 => null];
        $user = $token === '' ? null : User::where('inbox_token', $token)->where('is_locked', false)->first();
        if (! $user) {
            return null;
        }
        $project = $tag !== null && preg_match('/^p(\d{1,18})$/', $tag, $m) ? Project::find($m[1]) : null;
        $inbox = $tag !== null && ! $project?->isEditableBy($user);

        $before = Auth::user();
        Auth::setUser($user); // nhật ký ghi đúng người (Activity của dự án); webhook không có session nên không lưu đăng nhập
        try {
            return DB::transaction(function () use ($user, $project, $inbox, $messageId, $subject, $sender, $body, $files) {
                $email = InboundEmail::create([
                    'user_id' => $user->id, 'message_id' => $messageId, 'subject' => mb_substr($subject, 0, 255),
                    'sender' => mb_substr($sender, 0, 255), 'received_at' => now(),
                ]);
                $task = $this->tasks->fromEmail($user, $inbox ? null : $project, $inbox, [
                    'source_ref' => $messageId, 'title' => $this->title($subject),
                    'description' => $body === '' ? null : mb_strcut($body, 0, 60000), // cột text 65.535 byte
                ]);
                $email->update(['task_id' => $task->id]);

                foreach (array_slice($files, 0, self::MAX_FILES) as $file) {
                    if (! $file->isValid()) {
                        continue; // tải lên lỗi (vượt giới hạn của PHP...)
                    }
                    try {
                        $this->documents->upload($task, $user, $file);
                    } catch (ValidationException) {
                        // 5a: sai loại hoặc quá lớn thì bỏ tệp, vẫn giữ việc
                    }
                }

                return $task;
            });
        } catch (UniqueConstraintViolationException) {
            return null;
        } finally {
            $before ? Auth::setUser($before) : Auth::forgetUser(); // trả lại người đăng nhập trước đó (test, gọi trong cùng tiến trình)
        }
    }

    /** Message-ID dài quá cột thì băm; không có thì băm nội dung để gửi lại cùng một email vẫn chỉ ra một việc. */
    public static function messageKey(string $messageId, string ...$content): string
    {
        $messageId = trim($messageId);

        return match (true) {
            $messageId === '' => 'nomsgid-'.sha1(implode("\n", $content)),
            mb_strlen($messageId) > 255 => 'long-'.sha1($messageId),
            default => $messageId,
        };
    }

    /** Bỏ Re:/Fw:/Fwd: ở đầu (lặp được), gộp xuống dòng của tiêu đề; rỗng thì "No subject". */
    private function title(string $subject): string
    {
        $title = trim(preg_replace('/^(\s*(re|fwd?)\s*:)+/i', '', preg_replace('/\s+/', ' ', $subject)));

        return $title === '' ? 'No subject' : mb_substr($title, 0, 255);
    }
}
