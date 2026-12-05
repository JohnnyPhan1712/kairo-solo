<?php

namespace App\Services;

use App\Mail\NotificationMail;
use App\Models\Field;
use App\Models\InboundEmail;
use App\Models\InboxNotification;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Models\UserEmail;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Module Email-to-task (UC13.08). Phụ trách: Phát. Email thành một việc trong My tasks, hoặc việc trong một dự án (chốt 2026-11-04;
 * BR13.10, BR16.03). Hai loại địa chỉ (Email forwarding kiểu Asana, 2026-11-28): địa chỉ có mã `{token}@...` của từng người (cho quy tắc
 * tự chuyển tiếp của Gmail), và địa chỉ chung `x@...` / `x+p{id}@...` nhận ra người qua email gửi đã xác thực (MailAuth).
 */
class EmailToTaskService
{
    const MAX_FILES = 10;

    const NOT_RECOGNIZED_PER_DAY = 5; // thư báo "chưa nhận ra bạn" mỗi địa chỉ mỗi ngày (Q5)

    public function __construct(private DocumentService $documents, private AuditService $audit, private CollaboratorService $collaborators) {}

    /** Địa chỉ có mã của một người, vào My tasks (bí mật, tạo lại được). */
    public static function address(User $user): string
    {
        return $user->inbox_token.'@'.config('services.inbound_email.domain');
    }

    /** Địa chỉ chung, hoặc của một dự án (dấu cộng, Mailgun Route `.*@domain` vẫn bắt); ai gửi do email gửi quyết định. */
    public static function shared(?Project $project = null): string
    {
        return config('services.inbound_email.shared').($project ? '+p'.$project->id : '').'@'.config('services.inbound_email.domain');
    }

    /**
     * Trả việc mới, hoặc null khi bỏ qua (địa chỉ lạ, tài khoản khóa, email đã xử lý). Bản ghi email được ghi trước, không kiểm
     * tra trước: hai lần gọi cùng lúc thì lần sau vướng khóa duy nhất (user_id, message_id) và hoàn tác (BR13.10, NFR08).
     * Địa chỉ dự án mà không còn quyền Biên tập, dự án lưu trữ, trong Trash hay mã sai thì việc vào My tasks (dòng Inbox ghi lý do), email không mất.
     * $from: email người gửi đã xác thực (MailAuth::sender), null khi không xác thực được; $to: các địa chỉ trong ô To (Q6).
     *
     * @param  array<int, UploadedFile>  $files
     * @param  list<string>  $to
     */
    public function receive(string $recipient, string $messageId, string $subject, string $sender, string $body, array $files, ?string $from = null, array $to = [], array $cc = []): ?Task
    {
        [$local, $tag] = explode('+', strtolower(strstr($recipient, '@', true) ?: ''), 2) + [1 => null];
        $shared = strtolower((string) config('services.inbound_email.shared'));
        if ($shared !== '' && $local === $shared) {
            $user = $from ? self::accountOf($from) : null;
            if (! $user) {
                // Đạt kiểm chữ ký mà email chưa gắn tài khoản: báo người gửi thật cách thêm email phụ (Q5); còn lại bỏ im lặng
                $from && ! self::accountOf($from, true) && $this->notRecognized($from, $recipient, $subject);

                return null;
            }
        } else {
            // Q11: địa chỉ dự án có mã `{token}+p{id}@` bỏ, thư tới đó bỏ im lặng; địa chỉ có mã chỉ còn vào My tasks
            $user = $local === '' || $tag !== null ? null : User::where('inbox_token', $local)->where('is_locked', false)->first();
            if (! $user) {
                return null;
            }
        }
        $project = $tag !== null && preg_match('/^p(\d{1,18})$/', $tag, $m) ? Project::find($m[1]) : null;
        $issue = $tag !== null && ! $project?->isEditableBy($user); // địa chỉ dự án không dùng được
        $assignee = $project && ! $issue ? $this->assigneeFrom($project, $to) : null;

        try {
            // nhật ký và người giao ghi đúng chủ địa chỉ (Activity của dự án); webhook không có người đăng nhập (rà soát H1)
            return $this->audit->as($user, fn () => DB::transaction(function () use ($user, $project, $issue, $assignee, $recipient, $messageId, $subject, $sender, $body, $files, $cc) {
                $email = InboundEmail::create([
                    'user_id' => $user->id, 'message_id' => $messageId, 'subject' => mb_substr($subject, 0, 255),
                    'sender' => mb_substr($sender, 0, 255), 'recipient' => mb_substr($recipient, 0, 255), 'received_at' => now(),
                ]);
                $task = $this->createTask($user, $issue ? null : $project, $assignee, [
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
                if ($project && ! $issue) { // sau tệp: người CC không nhận mỗi tệp một dòng "attached" của việc vừa tạo
                    $this->collaborators->follow($task, $this->accounts($cc)); // 2026-12-01, như Asana: CC là thành viên thành collaborator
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
     * UC13.08 (chốt 2026-11-04): email người dùng tự chuyển tiếp là việc đã phân loại nên vào todo ngay, giao cho chính họ.
     * Có dự án thì vào section đầu, cuối danh sách của dự án, chưa giao (N4).
     * Chuyển từ TaskService::fromEmail (rà soát H2).
     */
    private function createTask(User $user, ?Project $project, ?User $assignee, array $data): Task
    {
        $task = new Task($data + ['creator_id' => $user->id, 'source' => 'email', 'status' => Task::TODO]);
        if ($project) {
            // N4 (chốt 2026-11-18): như Asana, việc chưa giao ở section đầu của dự án; Q6: giao cho người ở ô To khi họ nhận việc được
            $section = Field::sectionOf($project);
            $task->project_id = $project->id;
            $task->position = Task::nextPosition('project_id', $project->id, 'position');
            $task->field_values = [$section->id => $section->options[0]['id']];
            if ($assignee) {
                $task->assignee_id = $assignee->id;
                $task->putInMyTasks($assignee);
            }
            $task->save();

            return $task;
        }
        $task->assignee_id = $user->id;
        $task->putInMyTasks($user);
        $task->save();

        return $task;
    }

    /**
     * Tài khoản của một email: email chính đã xác nhận (Q13: quản trị viên cấp; tự đăng ký thì chưa) hoặc email phụ đã xác
     * minh; tài khoản khóa thì null trừ khi $withLocked.
     * shortcut: tài khoản tự đăng ký không có cách xác nhận email chính (bản online tắt đăng ký), bật REGISTRATION thì thêm link xác nhận.
     */
    public static function accountOf(string $email, bool $withLocked = false): ?User
    {
        $email = strtolower($email);
        $user = User::where('email', $email)->whereNotNull('email_verified_at')->first()
            ?? UserEmail::where('email', $email)->whereNotNull('verified_at')->first()?->user;

        return $user && ($withLocked || ! $user->is_locked) ? $user : null;
    }

    /**
     * Q6: người đầu tiên ở ô To có tài khoản (bỏ địa chỉ của Kairo) được giao khi là thành viên không phải Chỉ xem; không thì chưa giao.
     *
     * @param  list<string>  $to
     */
    private function assigneeFrom(Project $project, array $to): ?User
    {
        $ours = '@'.strtolower((string) config('services.inbound_email.domain'));
        foreach ($to as $address) {
            if (! str_ends_with($address, $ours) && $user = self::accountOf($address)) {
                return in_array($project->roleOf($user), ProjectMember::WORKERS) ? $user : null;
            }
        }

        return null;
    }

    /**
     * Tài khoản của các địa chỉ (bỏ địa chỉ của Kairo); follow() chỉ giữ thành viên dự án.
     *
     * @param  list<string>  $addresses
     * @return list<int>
     */
    private function accounts(array $addresses): array
    {
        $ours = '@'.strtolower((string) config('services.inbound_email.domain'));

        return array_values(array_filter(array_map(fn ($a) => str_ends_with($a, $ours) ? null : self::accountOf($a)?->id, array_slice($addresses, 0, 50))));
    }

    /** Q5: thư báo lỗi chỉ gửi tới email đã xác thực (người gửi thật), tối đa 5 thư mỗi địa chỉ mỗi ngày, không kèm nội dung thư. */
    private function notRecognized(string $from, string $recipient, string $subject): void
    {
        $key = 'email-not-recognized:'.sha1($from);
        // thêm trần chung mỗi ngày: thư có chữ ký thật của nhiều người bị gửi lại vào x@ không biến Kairo thành nguồn thư rác
        if (RateLimiter::tooManyAttempts($key, self::NOT_RECOGNIZED_PER_DAY) || RateLimiter::tooManyAttempts('email-not-recognized', 200)) {
            return;
        }
        RateLimiter::hit($key, 86400);
        RateLimiter::hit('email-not-recognized', 86400);
        Mail::to($from)->queue(new NotificationMail('email-not-recognized', 'Kairo could not add your email', [
            'email' => $from, 'recipient' => $recipient, 'subject' => mb_substr($subject, 0, 255) ?: 'No subject', 'url' => route('settings.account'),
        ]));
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
