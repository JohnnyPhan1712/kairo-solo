<?php

namespace App\Services;

use App\Models\Field;
use App\Models\InboundEmail;
use App\Models\InboxNotification;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Module Email-to-task, xuất lịch (UC31). Phụ trách: Phát. Email tới địa chỉ riêng thành một việc trong My tasks, hoặc việc chưa giao
 * trong một dự án khi gửi tới `{token}+p{id}@...` (chốt 2026-11-04; BR33, BR43).
 */
class EmailToTaskService
{
    const MAX_FILES = 10;

    public function __construct(private DocumentService $documents, private AuditService $audit) {}

    /** Địa chỉ nhận của một người, hoặc của một dự án của họ (dấu cộng, Mailgun Route `.*@domain` vẫn bắt). */
    public static function address(User $user, ?Project $project = null): string
    {
        return $user->inbox_token.($project ? '+p'.$project->id : '').'@'.config('services.inbound_email.domain');
    }

    /**
     * Trả việc mới, hoặc null khi bỏ qua (địa chỉ lạ, tài khoản khóa, email đã xử lý). Bản ghi email được ghi trước, không kiểm
     * tra trước: hai lần gọi cùng lúc thì lần sau vướng khóa duy nhất (user_id, message_id) và hoàn tác (BR33, NFR08).
     * Địa chỉ dự án mà không còn quyền Biên tập, dự án lưu trữ, trong Trash hay mã sai thì việc vào My tasks (dòng Inbox ghi lý do), email không mất.
     *
     * @param  array<int, UploadedFile>  $files
     */
    public function receive(string $recipient, string $messageId, string $subject, string $sender, string $body, array $files): ?Task
    {
        [$token, $tag] = explode('+', strtolower(strstr($recipient, '@', true) ?: ''), 2) + [1 => null];
        $user = $token === '' ? null : User::where('inbox_token', $token)->where('is_locked', false)->first();
        if (! $user) {
            return null;
        }
        $project = $tag !== null && preg_match('/^p(\d{1,18})$/', $tag, $m) ? Project::find($m[1]) : null;
        $issue = $tag !== null && ! $project?->isEditableBy($user); // địa chỉ dự án không dùng được

        try {
            // nhật ký và người giao ghi đúng chủ địa chỉ (Activity của dự án); webhook không có người đăng nhập (rà soát H1)
            return $this->audit->as($user, fn () => DB::transaction(function () use ($user, $project, $issue, $messageId, $subject, $sender, $body, $files) {
                $email = InboundEmail::create([
                    'user_id' => $user->id, 'message_id' => $messageId, 'subject' => mb_substr($subject, 0, 255),
                    'sender' => mb_substr($sender, 0, 255), 'received_at' => now(),
                ]);
                $task = $this->createTask($user, $issue ? null : $project, [
                    'source_ref' => $messageId, 'title' => $this->title($subject),
                    'description' => $body === '' ? null : mb_strcut($body, 0, 60000), // cột text 65.535 byte
                ]);
                $email->update(['task_id' => $task->id]);

                $skipped = max(0, count($files) - self::MAX_FILES);
                foreach (array_slice($files, 0, self::MAX_FILES) as $file) {
                    try {
                        $file->isValid() ? $this->documents->upload($task, $user, $file) : $skipped++; // tải lên lỗi (vượt giới hạn của PHP...)
                    } catch (ValidationException) {
                        $skipped++; // 5a: sai loại hoặc quá lớn thì bỏ tệp, vẫn giữ việc
                    }
                }
                // 2026-11-19: mỗi email một dòng ở Inbox (Activity); địa chỉ dự án không dùng được thì nói vì sao, tệp bị bỏ thì nói số tệp
                InboxNotification::send($user->id, $issue ? 'email_issue' : ($project ? 'email_project' : 'email_task'), $task, null,
                    array_filter(['sender' => mb_substr($sender, 0, 255), 'skipped' => $skipped, 'project' => $issue ? ($project?->name ?? 'that project') : null]));

                return $task;
            }));
        } catch (UniqueConstraintViolationException) {
            return null;
        }
    }

    /**
     * UC31 (chốt 2026-11-04): email người dùng tự chuyển tiếp là việc đã phân loại nên vào todo ngay, giao cho chính họ.
     * Có dự án thì vào section đầu, cuối danh sách của dự án, chưa giao (N4).
     * Chuyển từ TaskService::fromEmail (rà soát H2).
     */
    private function createTask(User $user, ?Project $project, array $data): Task
    {
        $task = new Task($data + ['creator_id' => $user->id, 'source' => 'email', 'status' => Task::TODO]);
        if ($project) {
            // N4 (chốt 2026-11-18): như Asana, việc chưa giao ở section đầu của dự án, không vào My tasks của ai
            $section = Field::sectionOf($project);
            $task->project_id = $project->id;
            $task->position = Task::nextPosition('project_id', $project->id, 'position');
            $task->field_values = [$section->id => $section->options[0]['id']];
            $task->save();

            return $task;
        }
        $task->assignee_id = $user->id;
        $task->putInMyTasks($user);
        $task->save();

        return $task;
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
