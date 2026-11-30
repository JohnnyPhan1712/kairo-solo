<?php

namespace App\Services;

use App\Mail\NotificationMail;
use App\Models\Attachment;
use App\Models\AuditLog;
use App\Models\CalendarEvent;
use App\Models\Comment;
use App\Models\Message;
use App\Models\Page;
use App\Models\Project;
use App\Models\Task;
use App\Models\TimeBlock;
use App\Models\User;
use App\Support\Html;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Module Thông báo (UC11.01, UC11.02). Email buổi sáng "Your day", email gom (@mention, bình luận, trả lời; Đợt 26 thêm việc được
 * giao, việc mình giao đã xong) và email quá hạn hằng tuần (BR04.06, BR11.02). Chỉ gửi ngoài lịch Do not disturb của người nhận; "giành quyền gửi" bằng UPDATE có điều kiện trên `users` trong cùng giao dịch với việc gửi, nên hai
 * lần chạy chồng nhau không gửi trùng và gửi lỗi thì mốc được hoàn lại, lần chạy sau thử lại (UC11.02 4a).
 */
class DigestService
{
    public function __construct(private ReminderService $reminders) {}

    // ---------- Email buổi sáng (UC11.02 bước 3) ----------

    public function yourDay(User $user): bool
    {
        $now = now()->startOfMinute();
        if (! $user->daily_digest || ! $this->reminders->allowedAt($user, $now)) {
            return false;
        }
        $local = $now->copy()->tz($user->timezone);
        if ($local < $this->reminders->dayStart($user, $local)) {
            return false; // Đợt 26: từ đầu ngày làm (Settings › Schedule), lúc đầu tiên được gửi
        }
        $today = $local->toDateString();
        if ($user->daily_digest_sent_on?->toDateString() === $today) {
            return false; // đã xử lý hôm nay: khỏi chạy UPDATE mỗi phút
        }

        return DB::transaction(function () use ($user, $now, $local, $today) {
            $claimed = User::whereKey($user->id)->where(fn ($q) => $q->whereNull('daily_digest_sent_on')->orWhere('daily_digest_sent_on', '<', $today))
                ->update(['daily_digest_sent_on' => $today]);
            if (! $claimed) {
                return false;
            }
            $sections = $this->sections($user, $now, $local);
            if (! array_filter($sections)) {
                return false; // 3a: không có gì thì không gửi; ngày này coi như đã xử lý
            }
            if ($sections['Assigned to you'] || $sections['Mentions and replies'] || $sections['Completed']) {
                User::whereKey($user->id)->update(['inbox_digest_sent_at' => $now]); // BR11.02: nội dung này không gửi lại ở email @mention
            }
            Mail::to($user)->send(new NotificationMail('your-day', 'Your day, '.$local->format('D M j'),
                ['name' => $user->name, 'date' => $local->format('l, M j'), 'sections' => array_filter($sections)]));

            return true;
        });
    }

    /** Các phần của email buổi sáng: tiêu đề → danh sách dòng (BR11.02). */
    private function sections(User $user, Carbon $now, Carbon $local): array
    {
        $tz = $user->timezone;
        $start = $local->copy()->startOfDay()->utc();
        $end = $local->copy()->addDay()->startOfDay()->utc();
        $open = $this->reminders->open($user)->with('project:id,name');

        // 2026-11-19: sự kiện đã ẩn không vào email; sự kiện đã thành việc thì khối giờ của việc đại diện (không lặp)
        $busy = CalendarEvent::whereHas('source', fn ($s) => $s->where('user_id', $user->id))->whereNull('hidden_at')->whereNull('task_id')
            ->where('start_at', '>=', $start->copy()->subDay())->where('start_at', '<', $end->copy()->addDay())->get()
            ->filter(fn ($e) => $e->all_day ? $e->start_at->copy()->tz($tz)->toDateString() === $local->toDateString() : $e->start_at >= $start && $e->start_at < $end)
            ->map(fn ($e) => [$e->all_day ? '00:00' : $e->start_at->copy()->tz($tz)->format('H:i'), ($e->all_day ? 'All day: ' : $e->start_at->copy()->tz($tz)->format('H:i').' ').($e->title ?? 'Untitled event')]);
        $blocks = TimeBlock::where('user_id', $user->id)->where('start_at', '>=', $start)->where('start_at', '<', $end)->whereHas('task')->with('task:id,title')->get()
            ->map(fn ($b) => [$b->start_at->copy()->tz($tz)->format('H:i'), $b->start_at->copy()->tz($tz)->format('H:i').'–'.$b->end_at->copy()->tz($tz)->format('H:i').' '.$b->task->title.' (time block)']);

        return [
            'Schedule' => $busy->concat($blocks)->sortBy(0)->pluck(1)->values()->all(),
            'Due today' => (clone $open)->where('due_at', '>=', $start)->where('due_at', '<', $end)->orderBy('due_at')->get()->map(fn ($t) => $this->reminders->line($t, $tz))->all(),
            'Overdue' => (clone $open)->where('due_at', '<', $start)->orderBy('due_at')->get()->map(fn ($t) => $this->reminders->line($t, $tz))->all(),
            // mốc email gom dời theo email này, nên mục nào email gom có thì ở đây cũng phải có (không thì mất hẳn)
            'Assigned to you' => ($user->email_assigned ?? true) ? $this->assignedItems($user, $user->inbox_digest_sent_at ?? $user->created_at)->pluck(1)->all() : [],
            'Mentions and replies' => $this->mentionLines($user, $user->inbox_digest_sent_at ?? $user->created_at), // lọc theo hai công tắc
            // Đợt 26: email gom cũng có mục này; buổi sáng đưa vào luôn để mốc gửi dời đi không làm mất
            'Completed' => ($user->email_completed ?? true) ? $this->completedItems($user, $user->inbox_digest_sent_at ?? $user->created_at)->pluck(1)->all() : [],
        ];
    }

    // ---------- Email gom: @mention, bình luận, trả lời, việc được giao, việc mình giao đã xong (UC11.02 bước 4) ----------

    public function mentions(User $user): bool
    {
        $now = now()->startOfMinute();
        $last = $user->inbox_digest_sent_at;
        $on = collect(['mention_digest', 'email_comments', 'email_assigned', 'email_completed'])->contains(fn ($k) => $user->$k ?? true);
        if (! $on || ! $this->reminders->allowedAt($user, $now) || ($last && $last > $now->copy()->subHours(2))) {
            return false;
        }

        return DB::transaction(function () use ($user, $now, $last) {
            $since = $last ?? $user->created_at;
            $lines = $this->mentionItems($user, $since)
                ->concat(($user->email_assigned ?? true) ? $this->assignedItems($user, $since) : [])
                ->concat(($user->email_completed ?? true) ? $this->completedItems($user, $since) : [])
                ->sortBy(0)->pluck(1)->values()->all();
            if (! $lines) {
                return false;
            }
            $claimed = User::whereKey($user->id)->where(fn ($q) => $q->whereNull('inbox_digest_sent_at')->orWhere('inbox_digest_sent_at', '<=', $now->copy()->subHours(2)))
                ->update(['inbox_digest_sent_at' => $now]);
            if (! $claimed) {
                return false;
            }
            Mail::to($user)->send(new NotificationMail('mentions', count($lines) === 1 ? '1 new update' : count($lines).' new updates',
                ['name' => $user->name, 'lines' => $lines]));

            return true;
        });
    }

    /**
     * Bình luận, message, trả lời tạo sau $since mà $user được báo (BR04.06): người phụ trách, người tạo, người đã bình luận,
     * người được nhắc; message mới báo mọi thành viên; trả lời báo người viết message, người đã trả lời, người được nhắc.
     * Không báo tác giả và người không còn là thành viên; bình luận, message đã xóa hay việc trong Trash đã bị bộ lọc xóa mềm loại.
     * Việc về "Only me" không còn dự án nên không còn thành viên nào (bình luận ẩn).
     *
     * @return list<string> các dòng, cũ trước
     */
    public function mentionLines(User $user, CarbonInterface $since): array
    {
        return $this->mentionItems($user, $since)->pluck(1)->values()->all();
    }

    /**
     * [lúc, dòng] của mentionLines. Đợt 26 (như Asana): dòng có @ mình theo công tắc "Someone mentions you" (mention_digest),
     * dòng còn lại (bình luận, trả lời, message) theo "When comments or messages are posted" (email_comments).
     */
    private function mentionItems(User $user, CarbonInterface $since): Collection
    {
        $member = fn ($project) => $project->whereHas('members', fn ($m) => $m->where('user_id', $user->id));
        $mentioned = fn ($q) => $q->whereJsonContains('mentions', $user->id);
        $excerpt = fn ($text) => Str::limit(preg_replace('/\s+/', ' ', $text), 120);
        $isMentioned = fn ($item) => in_array($user->id, $item->mentions ?? []);

        // Đã bình luận trước bình luận này (id nhỏ hơn): tham gia sau thì không báo ngược lại phần cũ
        $spoke = fn ($column) => fn ($q) => $q->selectRaw('1')->from('comments as mine')->whereColumn("mine.$column", "comments.$column")
            ->where('mine.author_id', $user->id)->whereColumn('mine.id', '<', 'comments.id')->whereNull('mine.deleted_at');

        // 2026-12-01: việc dự án báo collaborator (như Asana); người theo dõi sau một bình luận không nhận ngược (chạy bù để trống lúc)
        $following = fn ($task, $at) => fn ($q) => $q->selectRaw('1')->from('task_collaborators as tc')->whereColumn('tc.task_id', $task)
            ->where('tc.user_id', $user->id)->where(fn ($w) => $w->whereNull('tc.created_at')->orWhereColumn('tc.created_at', '<=', $at));

        $onTasks = Comment::whereNotNull('task_id')->where('created_at', '>', $since)->where('author_id', '!=', $user->id)
            ->whereHas('task', fn ($t) => $t->whereHas('project', $member))
            ->where(fn ($q) => $mentioned($q)->orWhereExists($following('comments.task_id', 'comments.created_at')))
            ->with('author:id,name', 'task:id,title')->get()
            ->map(fn ($c) => [$c->created_at, $c->author->name.($isMentioned($c) ? ' mentioned you in a comment on' : ' commented on')." \"{$c->task->title}\": ".$excerpt(Html::plain($c->body)), $isMentioned($c)]);

        $replies = Comment::whereNotNull('message_id')->where('created_at', '>', $since)->where('author_id', '!=', $user->id)
            ->whereHas('message', fn ($m) => $m->whereHas('project', $member))
            ->where(fn ($q) => $mentioned($q)->orWhereHas('message', fn ($m) => $m->where('author_id', $user->id))->orWhereExists($spoke('message_id')))
            ->with('author:id,name', 'message:id,title')->get()
            ->map(fn ($c) => [$c->created_at, $c->author->name.($isMentioned($c) ? ' mentioned you in a reply to' : ' replied to')." \"{$c->message->title}\": ".$excerpt(Html::plain($c->body)), $isMentioned($c)]);

        $messages = Message::where('created_at', '>', $since)->where('author_id', '!=', $user->id)->whereHas('project', $member)
            ->with('author:id,name', 'project:id,name')->get()
            ->map(fn ($m) => [$m->created_at, "{$m->author->name} posted \"{$m->title}\" in {$m->project->name}: ".$excerpt(Html::plain($m->body)), false]);

        // Đợt 24: @ trong mô tả việc, nội dung page, và bình luận gắn chữ của page (người tạo page, người đã viết trong luồng)
        $inText = DB::table('mention_logs')->where('user_id', $user->id)->where('created_at', '>', $since)->get()
            ->map(function ($m) use ($member) {
                $on = $m->mentionable_type === 'task' ? Task::find($m->mentionable_id) : Page::find($m->mentionable_id);
                $actor = User::find($m->actor_id);
                if (! $on || ! $actor || ! $on->project || ! $member(Project::whereKey($on->project_id))->exists()) {
                    return null;
                }

                return [Carbon::parse($m->created_at), $actor->name.($m->mentionable_type === 'task' ? " mentioned you in \"{$on->title}\"" : ' mentioned you in the page "'.($on->title ?: 'Untitled page').'"'), true];
            })->filter();
        $onPages = Comment::whereNotNull('page_id')->where('created_at', '>', $since)->where('author_id', '!=', $user->id)
            ->whereHas('page', fn ($p) => $p->whereHas('project', $member))
            ->where(fn ($q) => $mentioned($q)->orWhereHas('page', fn ($p) => $p->where('creator_id', $user->id))
                ->orWhereExists(fn ($e) => $e->selectRaw('1')->from('comments as mine')->whereColumn('mine.thread', 'comments.thread')
                    ->where('mine.author_id', $user->id)->whereColumn('mine.id', '<', 'comments.id')->whereNull('mine.deleted_at')))
            ->with('author:id,name', 'page:id,title')->get()
            ->map(fn ($c) => [$c->created_at, $c->author->name.($isMentioned($c) ? ' mentioned you in a comment on the page' : ' commented on the page').' "'.($c->page->title ?: 'Untitled page').'": '.$excerpt(Html::plain($c->body)), $isMentioned($c)]);

        // 2026-12-01 (collaborator, như Asana): tệp, link mới của việc mình theo dõi; được thêm làm collaborator
        $files = Attachment::where('attachable_type', 'task')->where('inline', false)->where('created_at', '>', $since)->where('creator_id', '!=', $user->id)
            ->whereExists($following('attachments.attachable_id', 'attachments.created_at'))
            ->whereIn('attachable_id', Task::whereHas('project', $member)->select('id'))
            ->with('creator:id,name', 'attachable:id,title')->get()
            ->map(fn ($a) => [$a->created_at, ($a->creator->name ?? 'Someone')." attached \"{$a->name}\" to \"{$a->attachable?->getAttribute('title')}\"", false]);
        $added = AuditLog::where('auditable_type', 'task')->where('action', 'collaborator_added')->where('new_values->user_id', $user->id)
            ->whereNotNull('user_id')->where('user_id', '!=', $user->id)->where('created_at', '>', $since)
            ->whereIn('auditable_id', Task::whereHas('project', $member)->select('id'))
            ->whereIn('auditable_id', DB::table('task_collaborators')->where('user_id', $user->id)->select('task_id'))
            ->with('user:id,name', 'auditable:id,title')->get()
            ->map(fn ($l) => [$l->created_at, "{$l->user->name} added you as a collaborator on \"{$l->auditable?->getAttribute('title')}\"", false]);

        return $onTasks->concat($replies)->concat($messages)->concat($inText)->concat($onPages)->concat($files)->concat($added)
            ->filter(fn ($i) => $i[2] ? ($user->mention_digest ?? true) : ($user->email_comments ?? true))
            ->sortBy(0)->map(fn ($i) => [$i[0], $i[1]])->values();
    }

    /** Đợt 26 "When work is assigned to you": người khác giao việc cho mình sau $since (nhật ký audit), việc vẫn của mình, chưa xong. */
    private function assignedItems(User $user, CarbonInterface $since): Collection
    {
        return AuditLog::where('auditable_type', 'task')->where('new_values->assignee_id', $user->id)
            ->whereNotNull('user_id')->where('user_id', '!=', $user->id)->where('created_at', '>', $since)->with('user:id,name')->latest('id')->get()
            ->unique('auditable_id')
            ->map(fn ($l) => [$l, Task::with('project:id,name')->find($l->auditable_id)])
            ->filter(fn ($x) => $x[1] && $x[0]->user && $x[1]->assignee_id === $user->id && $x[1]->status !== Task::DONE)
            ->map(fn ($x) => [$x[0]->created_at, "{$x[0]->user->name} assigned you \"{$x[1]->title}\"".($x[1]->project ? " in {$x[1]->project->name}" : '')])
            ->values();
    }

    /**
     * Đợt 26 "When work you assigned is completed"; 2026-12-01 như Asana: việc dự án mình là collaborator (người tạo luôn là
     * collaborator) do người khác hoàn thành sau $since, còn xong, mình còn là thành viên. Người hoàn thành lấy từ nhật ký.
     */
    private function completedItems(User $user, CarbonInterface $since): Collection
    {
        // lần hoàn thành gần nhất của mỗi việc (của bất kỳ ai), rồi mới bỏ lần do chính mình
        $logs = AuditLog::where('auditable_type', 'task')->where('action', 'completed')->where('created_at', '>', $since)
            ->whereIn('auditable_id', DB::table('task_collaborators')->where('user_id', $user->id)->select('task_id'))
            ->with('user:id,name')->latest('id')->get()->unique('auditable_id')
            ->filter(fn ($l) => $l->user && $l->user_id !== $user->id);
        $tasks = Task::with('project:id,name')->whereKey($logs->pluck('auditable_id'))->where('status', Task::DONE)
            ->whereHas('project', fn ($p) => $p->whereHas('members', fn ($m) => $m->where('user_id', $user->id)))->get()->keyBy('id');

        return $logs->filter(fn ($l) => $tasks->has($l->auditable_id))
            ->map(fn ($l) => [$l->created_at, "{$l->user->name} completed \"{$tasks[$l->auditable_id]->title}\" in {$tasks[$l->auditable_id]->project->name}"])
            ->sortBy(0)->values();
    }

    // ---------- Email quá hạn hằng tuần (Đợt 26, như "Weekly overdue tasks" của Asana) ----------

    /** Mỗi tuần (theo First day of the week) một email các việc quá hạn, lúc được gửi đầu tiên từ đầu ngày làm. */
    public function weeklyOverdue(User $user): bool
    {
        $now = now()->startOfMinute();
        if (! ($user->weekly_overdue ?? true) || ! $this->reminders->allowedAt($user, $now)) {
            return false;
        }
        $local = $now->copy()->tz($user->timezone);
        $week = $local->copy()->startOfWeek((int) ($user->week_start ?? 1))->toDateString();
        if ($local < $this->reminders->dayStart($user, $local) || $user->weekly_overdue_sent_on?->toDateString() >= $week) {
            return false;
        }

        return DB::transaction(function () use ($user, $local, $week) {
            $claimed = User::whereKey($user->id)->where(fn ($q) => $q->whereNull('weekly_overdue_sent_on')->orWhere('weekly_overdue_sent_on', '<', $week))
                ->update(['weekly_overdue_sent_on' => $local->toDateString()]);
            $lines = $this->reminders->open($user)->with('project:id,name')->where('due_at', '<', $local->copy()->startOfDay()->utc())
                ->orderBy('due_at')->get()->map(fn ($t) => $this->reminders->line($t, $user->timezone))->all();
            if (! $claimed || ! $lines) {
                return false; // không có gì quá hạn: tuần này coi như đã xử lý
            }
            Mail::to($user)->send(new NotificationMail('weekly', count($lines) === 1 ? '1 overdue task' : count($lines).' overdue tasks',
                ['name' => $user->name, 'lines' => $lines]));

            return true;
        });
    }
}
