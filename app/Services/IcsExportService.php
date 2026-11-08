<?php

namespace App\Services;

use App\Models\Task;
use App\Models\User;
use Sabre\VObject\Component\VCalendar;

/**
 * Module Email-to-task, xuất lịch (UC28–UC30). Phụ trách: Phát. Lịch xuất một chiều (BR27, FR31): mỗi việc todo có hạn
 * mà người dùng phụ trách là một sự kiện tại hạn (không xuất khối giờ time_blocks để tránh làm rối lịch ngoài). Không có
 * việc ở inbox (kể cả Pending, việc tự tạo từ .ics), việc đã xong, việc trong Trash, sự kiện .ics nhập, mô tả, tệp.
 */
class IcsExportService
{
    public function __construct(private TaskService $tasks) {}

    public function build(User $user): string
    {
        $cal = new VCalendar(['PRODID' => '-//Kairo//Schedule export//EN', 'X-WR-CALNAME' => 'Kairo']);

        $due = Task::where('assignee_id', $user->id)->where('status', Task::TODO)->whereNotNull('due_at')->orderBy('due_at')->get(['id', 'title', 'due_at']);
        foreach ($due as $t) {
            $local = $this->tasks->formatDue($t->due_at, $user->timezone);
            $event = $cal->add('VEVENT', ['UID' => "due-$t->id@kairo", 'SUMMARY' => 'Due: '.$t->title]);
            if (strlen($local) === 10) {
                $event->add('DTSTART', $t->due_at->copy()->tz($user->timezone), ['VALUE' => 'DATE']); // hạn cả ngày
            } else {
                $event->add('DTSTART', $t->due_at);
                $event->add('DURATION', 'PT15M'); // sự kiện ngắn tại hạn
            }
        }

        return $cal->serialize();
    }
}
