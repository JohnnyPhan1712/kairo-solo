<?php

namespace App\Services;

use App\Mail\NotificationMail;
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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Module Thông báo (UC34, UC35). Email buổi sáng "Your day" và email @mention, trả lời (BR16, BR37). Cả hai chỉ gửi trong giờ
 * làm việc của người nhận; "giành quyền gửi" bằng UPDATE có điều kiện trên `users` trong cùng giao dịch với việc gửi, nên hai
 * lần chạy chồng nhau không gửi trùng và gửi lỗi thì mốc được hoàn lại, lần chạy sau thử lại (UC35 4a).
 */
class DigestService
{
    public function __construct(private ReminderService $reminders) {}

    // ---------- Email buổi sáng (UC35 bước 3) ----------

    public function yourDay(User $user): bool
    {
        $now = now()->startOfMinute();
        if (! $user->daily_digest || ! $this->reminders->inHours($user, $now)) {
            return false;
        }
        $local = $now->copy()->tz($user->timezone);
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
            if ($sections['Mentions and replies']) {
                User::whereKey($user->id)->update(['inbox_digest_sent_at' => $now]); // BR37: nội dung này không gửi lại ở email @mention
            }
            Mail::to($user)->send(new NotificationMail('your-day', 'Your day, '.$local->format('D M j'),
                ['name' => $user->name, 'date' => $local->format('l, M j'), 'sections' => array_filter($sections)]));

            return true;
        });
    }

    /** Các phần của email buổi sáng: tiêu đề → danh sách dòng (BR37). */
    private function sections(User $user, Carbon $now, Carbon $local): array
    {
        $tz = $user->timezone;
        $start = $local->copy()->startOfDay()->utc();
        $end = $local->copy()->addDay()->startOfDay()->utc();
        $open = $this->reminders->open($user)->with('project:id,name');

        // Hôm nay đã gửi lần trước thì chỉ lấy mục Inbox mới hơn đầu ngày đó; chưa từng gửi thì lấy 24 giờ qua
        $previous = $user->daily_digest_sent_on;
        $since = $previous ? Carbon::parse($previous->toDateString(), $tz)->utc() : $now->copy()->subDay();

        $busy = CalendarEvent::whereHas('source', fn ($s) => $s->where('user_id', $user->id))
            ->where('start_at', '>=', $start->copy()->subDay())->where('start_at', '<', $end->copy()->addDay())->get()
            ->filter(fn ($e) => $e->all_day ? $e->start_at->copy()->tz($tz)->toDateString() === $local->toDateString() : $e->start_at >= $start && $e->start_at < $end)
            ->map(fn ($e) => [$e->all_day ? '00:00' : $e->start_at->copy()->tz($tz)->format('H:i'), ($e->all_day ? 'All day: ' : $e->start_at->copy()->tz($tz)->format('H:i').' ').($e->title ?? 'Untitled event')]);
        $blocks = TimeBlock::where('user_id', $user->id)->where('start_at', '>=', $start)->where('start_at', '<', $end)->whereHas('task')->with('task:id,title')->get()
            ->map(fn ($b) => [$b->start_at->copy()->tz($tz)->format('H:i'), $b->start_at->copy()->tz($tz)->format('H:i').'–'.$b->end_at->copy()->tz($tz)->format('H:i').' '.$b->task->title.' (time block)']);

        return [
            'Schedule' => $busy->concat($blocks)->sortBy(0)->pluck(1)->values()->all(),
            'Due today' => (clone $open)->where('due_at', '>=', $start)->where('due_at', '<', $end)->orderBy('due_at')->get()->map(fn ($t) => $this->reminders->line($t, $tz))->all(),
            'Overdue' => (clone $open)->where('due_at', '<', $start)->orderBy('due_at')->get()->map(fn ($t) => $this->reminders->line($t, $tz))->all(),
            'New in your Inbox' => Task::inboxOf($user)->where('created_at', '>', $since)->orderBy('id')->pluck('title')->all(),
            'Mentions and replies' => $user->mention_digest ? $this->mentionLines($user, $user->inbox_digest_sent_at ?? $user->created_at) : [],
            // ponytail: người giao lấy theo người tạo, "giao từ lúc nào" lấy theo updated_at; đủ gần với BR03, chính xác hơn thì đọc audit_logs
            'Tasks you assigned that nobody accepted yet' => Task::where('creator_id', $user->id)->whereNotNull('project_id')->whereNull('parent_id')->where('status', Task::INBOX)
                ->where('assignee_id', '!=', $user->id)->where('updated_at', '<=', $now->copy()->subDays(2))->whereHas('project')->with('assignee:id,name', 'project:id,name')->get()
                ->map(fn ($t) => "$t->title ({$t->project->name}), waiting for {$t->assignee->name}")->all(),
        ];
    }

    // ---------- Email @mention và trả lời (UC35 bước 4) ----------

    public function mentions(User $user): bool
    {
        $now = now()->startOfMinute();
        $last = $user->inbox_digest_sent_at;
        if (! $user->mention_digest || ! $this->reminders->inHours($user, $now) || ($last && $last > $now->copy()->subHours(2))) {
            return false;
        }

        return DB::transaction(function () use ($user, $now, $last) {
            $lines = $this->mentionLines($user, $last ?? $user->created_at);
            if (! $lines) {
                return false;
            }
            $claimed = User::whereKey($user->id)->where(fn ($q) => $q->whereNull('inbox_digest_sent_at')->orWhere('inbox_digest_sent_at', '<=', $now->copy()->subHours(2)))
                ->update(['inbox_digest_sent_at' => $now]);
            if (! $claimed) {
                return false;
            }
            Mail::to($user)->send(new NotificationMail('mentions', count($lines) === 1 ? '1 new mention or reply' : count($lines).' new mentions and replies',
                ['name' => $user->name, 'lines' => $lines]));

            return true;
        });
    }

    /**
     * Bình luận, message, trả lời tạo sau $since mà $user được báo (BR16): người phụ trách, người tạo, người đã bình luận,
     * người được nhắc; message mới báo mọi thành viên; trả lời báo người viết message, người đã trả lời, người được nhắc.
     * Không báo tác giả và người không còn là thành viên; bình luận, message đã xóa hay việc trong Trash đã bị bộ lọc xóa mềm loại.
     * Việc về "Only me" không còn dự án nên không còn thành viên nào (bình luận ẩn).
     *
     * @return list<string> các dòng, cũ trước
     */
    public function mentionLines(User $user, CarbonInterface $since): array
    {
        $member = fn ($project) => $project->whereHas('members', fn ($m) => $m->where('user_id', $user->id));
        $mentioned = fn ($q) => $q->whereJsonContains('mentions', $user->id);
        $excerpt = fn ($text) => Str::limit(preg_replace('/\s+/', ' ', $text), 120);
        $isMentioned = fn ($item) => in_array($user->id, $item->mentions ?? []);

        // Đã bình luận trước bình luận này (id nhỏ hơn): tham gia sau thì không báo ngược lại phần cũ
        $spoke = fn ($column) => fn ($q) => $q->selectRaw('1')->from('comments as mine')->whereColumn("mine.$column", "comments.$column")
            ->where('mine.author_id', $user->id)->whereColumn('mine.id', '<', 'comments.id')->whereNull('mine.deleted_at');

        $onTasks = Comment::whereNotNull('task_id')->where('created_at', '>', $since)->where('author_id', '!=', $user->id)
            ->whereHas('task', fn ($t) => $t->whereHas('project', $member))
            ->where(fn ($q) => $mentioned($q)->orWhereHas('task', fn ($t) => $t->where('assignee_id', $user->id)->orWhere('creator_id', $user->id))->orWhereExists($spoke('task_id')))
            ->with('author:id,name', 'task:id,title')->get()
            ->map(fn ($c) => [$c->created_at, $c->author->name.($isMentioned($c) ? ' mentioned you in a comment on' : ' commented on')." \"{$c->task->title}\": ".$excerpt(Html::plain($c->body))]);

        $replies = Comment::whereNotNull('message_id')->where('created_at', '>', $since)->where('author_id', '!=', $user->id)
            ->whereHas('message', fn ($m) => $m->whereHas('project', $member))
            ->where(fn ($q) => $mentioned($q)->orWhereHas('message', fn ($m) => $m->where('author_id', $user->id))->orWhereExists($spoke('message_id')))
            ->with('author:id,name', 'message:id,title')->get()
            ->map(fn ($c) => [$c->created_at, $c->author->name.($isMentioned($c) ? ' mentioned you in a reply to' : ' replied to')." \"{$c->message->title}\": ".$excerpt(Html::plain($c->body))]);

        $messages = Message::where('created_at', '>', $since)->where('author_id', '!=', $user->id)->whereHas('project', $member)
            ->with('author:id,name', 'project:id,name')->get()
            ->map(fn ($m) => [$m->created_at, "{$m->author->name} posted \"{$m->title}\" in {$m->project->name}: ".$excerpt($m->body)]);

        // Đợt 24: @ trong mô tả việc, nội dung page, và bình luận gắn chữ của page (người tạo page, người đã viết trong luồng)
        $inText = DB::table('mention_logs')->where('user_id', $user->id)->where('created_at', '>', $since)->get()
            ->map(function ($m) use ($member) {
                $on = $m->mentionable_type === 'task' ? Task::find($m->mentionable_id) : Page::find($m->mentionable_id);
                $actor = User::find($m->actor_id);
                if (! $on || ! $actor || ! $on->project || ! $member(Project::whereKey($on->project_id))->exists()) {
                    return null;
                }

                return [Carbon::parse($m->created_at), $actor->name.($m->mentionable_type === 'task' ? " mentioned you in \"{$on->title}\"" : ' mentioned you in the page "'.($on->title ?: 'Untitled page').'"')];
            })->filter();
        $onPages = Comment::whereNotNull('page_id')->where('created_at', '>', $since)->where('author_id', '!=', $user->id)
            ->whereHas('page', fn ($p) => $p->whereHas('project', $member))
            ->where(fn ($q) => $mentioned($q)->orWhereHas('page', fn ($p) => $p->where('creator_id', $user->id))
                ->orWhereExists(fn ($e) => $e->selectRaw('1')->from('comments as mine')->whereColumn('mine.thread', 'comments.thread')
                    ->where('mine.author_id', $user->id)->whereColumn('mine.id', '<', 'comments.id')->whereNull('mine.deleted_at')))
            ->with('author:id,name', 'page:id,title')->get()
            ->map(fn ($c) => [$c->created_at, $c->author->name.($isMentioned($c) ? ' mentioned you in a comment on the page' : ' commented on the page').' "'.($c->page->title ?: 'Untitled page').'": '.$excerpt(Html::plain($c->body))]);

        return $onTasks->concat($replies)->concat($messages)->concat($inText)->concat($onPages)->sortBy(0)->pluck(1)->values()->all();
    }
}
