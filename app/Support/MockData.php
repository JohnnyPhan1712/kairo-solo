<?php

namespace App\Support;

/**
 * Synthetic data for the UI mockup only. Nothing here is real.
 * Week shown: Monday 19 Oct 2026, "now" is 10:42 on that Monday.
 */
class MockData
{
    public const NOW = '2026-10-19T10:42:00';

    public const DATE = '2026-10-19';

    public static function user(): array
    {
        return ['name' => 'Minh Tran', 'email' => 'minh.tran@example.edu', 'tz' => 'Asia/Ho_Chi_Minh', 'hours' => self::hours(), 'role' => 'user'];
    }

    /** Working hours per weekday, keyed like JS getDay() (0 = Sunday); null = day off. Schedule plans inside them and
     *  notifications only go out during them. */
    public static function hours(): array
    {
        $day = ['08:00', '17:00'];

        return [1 => $day, 2 => $day, 3 => $day, 4 => $day, 5 => $day, 6 => ['09:00', '12:00'], 0 => null];
    }

    /** Notification defaults (Settings > Notifications): due date stages, the Inbox summary, a pause. */
    public static function reminders(): array
    {
        return ['due' => ['day' => true, 'hour' => true, 'at' => true, 'overdue' => true], 'daily' => true, 'mentions' => true];
    }

    /** Route ink per source or project: code, name, ink number (1-6). */
    public static function routes(): array
    {
        return [
            'WDG' => ['name' => 'Web Dev Group Project', 'route' => 1, 'kind' => 'project'],
            'DBL' => ['name' => 'Database Lab', 'route' => 6, 'kind' => 'project'],
            'TT' => ['name' => 'University Timetable', 'route' => 4, 'kind' => 'calendar'],
            'EXM' => ['name' => 'Exam Schedule', 'route' => 5, 'kind' => 'calendar'],
            'CRS' => ['name' => 'Coursera', 'route' => 2, 'kind' => 'calendar'],
        ];
    }

    public static function route(?string $code): int
    {
        return self::routes()[$code ?? '']['route'] ?? 3;
    }

    public static function projects(): array
    {
        return [
            // open / done = tasks of tasks() (milestones are not counted, as on the Dashboard)
            ['code' => 'WDG', 'name' => 'Web Dev Group Project', 'role' => 'owner', 'owner' => 'Minh Tran', 'open' => 9, 'done' => 8, 'members' => 4, 'member_names' => ['Minh Tran', 'Lan Pham', 'Huy Le', 'An Vo'], 'due' => 'Nov 20', 'archived' => false],
            ['code' => 'DBL', 'name' => 'Database Lab', 'role' => 'owner', 'owner' => 'Minh Tran', 'open' => 4, 'done' => 2, 'members' => 1, 'member_names' => ['Minh Tran'], 'due' => 'Dec 05', 'archived' => false],
            ['code' => 'NET', 'name' => 'Networks Assignment', 'role' => 'viewer', 'owner' => 'An Vo', 'open' => 0, 'done' => 5, 'members' => 3, 'member_names' => ['An Vo', 'Minh Tran', 'Lan Pham'], 'due' => 'Sep 30', 'archived' => true],
        ];
    }

    /**
     * Fields (plan D1, D2). Section is a system field: one per project and one for My tasks, its options are the
     * sections in order, and it cannot be deleted. Story points is the other system field, one per project (a number:
     * how big a task is next to the others; hidden until a view shows its column, summed per member on the Dashboard).
     * Custom fields have one of five types. scope 'my' = a personal field (only I see it, on tasks assigned to me),
     * otherwise the project code (every member sees it).
     * Option color = one of the six route inks.
     */
    public static function fields(): array
    {
        $o = fn (string $id, string $name, int $color) => ['id' => $id, 'name' => $name, 'color' => $color];
        $section = fn (string $scope, array $options) => ['id' => "sec-$scope", 'scope' => $scope, 'system' => 'section', 'name' => 'Section', 'type' => 'single_select', 'options' => $options];
        $points = fn (string $scope) => ['id' => "pts-$scope", 'scope' => $scope, 'system' => 'points', 'name' => 'Story points', 'type' => 'number', 'options' => []];

        // Nothing is made for people: My tasks and every project start with one landing section, people add, rename
        // and delete their own (done or not is the task's status, not a section).
        return [
            $section('my', [$o('recent', 'Recently assigned', 3)]),
            $section('WDG', [$o('untitled', 'Untitled section', 3)]),
            $section('DBL', [$o('untitled', 'Untitled section', 3)]),
            $points('WDG'),
            $points('DBL'),
            ['id' => 'f-course', 'scope' => 'my', 'lib' => 'course', 'name' => 'Course', 'type' => 'single_select', 'options' => [$o('dbs', 'Database Systems', 6), $o('wdv', 'Web Development', 1), $o('net', 'Computer Networks', 4), $o('swe', 'Software Engineering', 3)]],
            // Labels replaces the old tags (D3): the same names, now options of a personal multi-select field.
            ['id' => 'f-labels', 'scope' => 'my', 'lib' => 'labels', 'name' => 'Labels', 'type' => 'multi_select', 'options' => [$o('exam', 'exam', 5), $o('lab', 'lab', 6), $o('report', 'report', 1), $o('design', 'design', 3), $o('slides', 'slides', 2), $o('ui', 'ui', 4)]],
            ['id' => 'f-sprint', 'scope' => 'WDG', 'name' => 'Sprint', 'type' => 'single_select', 'options' => [$o('s1', 'Sprint 1', 3), $o('s2', 'Sprint 2', 2), $o('s3', 'Sprint 3', 4)]],
        ];
    }

    /** "Choose from library": ready-made fields. No Priority (P0 decision: a task is only to do or done). */
    public static function fieldLibrary(): array
    {
        $o = fn (string $id, string $name, int $color) => ['id' => $id, 'name' => $name, 'color' => $color];

        return [
            ['lib' => 'course', 'name' => 'Course', 'type' => 'single_select', 'hint' => 'Group tasks by course. Add your own courses.', 'options' => []],
            ['lib' => 'kind', 'name' => 'Task type', 'type' => 'single_select', 'hint' => 'Assignment, exam, reading or group meeting', 'options' => [$o('assignment', 'Assignment', 2), $o('exam', 'Exam', 5), $o('reading', 'Reading', 4), $o('meeting', 'Group meeting', 3)]],
            ['lib' => 'labels', 'name' => 'Labels', 'type' => 'multi_select', 'hint' => 'Free labels, several per task', 'options' => []],
        ];
    }

    /**
     * Project tasks and the signed-in user's personal tasks.
     * project null = personal task (only the assignee sees it); every task starts in its project's one section;
     * status is only todo or done.
     * values = custom field values keyed by field id (see fields()); by = who created the task (default: the owner).
     * start = start date (start_at, a date without time, before the due date); milestone = is_milestone (a project or a personal task,
     * a due date and no start); blockedBy = ids of the tasks it waits for (task_dependencies, finish to start).
     * pending = given to someone else who has not accepted yet (BR03; assignedBy, assignedAt say who and when).
     * calendar = the .ics source the task came from (a calendar_events row points at it), '' when typed or from email.
     * created = created_at (default: 9 days before the due date); done = completed_at of a done task, some before the due
     * date and some after, so the Dashboard's history has a real shape. Story points of a project task: values['pts-<code>'].
     */
    public static function tasks(): array
    {
        $rows = [
            ['id' => 1, 'title' => 'Write chapter 2 draft', 'project' => 'WDG', 'status' => 'todo', 'start' => 'Oct 19', 'due' => 'Oct 24, 17:00', 'blockedBy' => [13], 'est' => 240, 'assignee' => 'Minh Tran', 'created' => 'Oct 12, 10:00', 'values' => ['f-course' => 'wdv', 'f-labels' => ['report'], 'f-sprint' => 's2', 'pts-WDG' => 5]],
            ['id' => 2, 'title' => 'Review database design', 'project' => 'DBL', 'status' => 'todo', 'due' => 'Oct 23', 'est' => 90, 'assignee' => 'Minh Tran', 'values' => ['f-course' => 'dbs', 'f-labels' => ['design']]],
            ['id' => 3, 'title' => 'Prepare demo slides', 'project' => 'WDG', 'status' => 'todo', 'start' => 'Oct 23', 'due' => 'Oct 26', 'blockedBy' => [1], 'est' => 60, 'assignee' => 'Minh Tran', 'created' => 'Oct 15, 16:05', 'values' => ['f-course' => 'wdv', 'f-labels' => ['slides'], 'f-sprint' => 's3', 'pts-WDG' => 2]],
            ['id' => 4, 'title' => 'Lab 3: indexes and joins', 'project' => 'DBL', 'calendar' => 'TT', 'status' => 'todo', 'due' => 'Oct 22, 18:00', 'est' => 120, 'assignee' => 'Minh Tran', 'values' => ['f-course' => 'dbs', 'f-labels' => ['lab']]],
            ['id' => 5, 'title' => 'Read paper on caching', 'project' => null, 'status' => 'todo', 'due' => null, 'est' => 45, 'assignee' => 'Minh Tran', 'values' => ['f-course' => 'net']],
            ['id' => 6, 'title' => 'Revise for midterm', 'project' => 'DBL', 'calendar' => 'EXM', 'status' => 'todo', 'due' => 'Oct 22, 13:30', 'est' => 150, 'assignee' => 'Minh Tran', 'values' => ['f-course' => 'dbs', 'f-labels' => ['exam']]],
            ['id' => 7, 'title' => 'Login page mockup', 'project' => 'WDG', 'status' => 'todo', 'start' => 'Oct 19', 'due' => 'Oct 21', 'est' => 90, 'assignee' => 'Huy Le', 'by' => 'Lan Pham', 'created' => 'Oct 18, 16:02', 'values' => ['f-sprint' => 's2', 'pts-WDG' => 3]],
            ['id' => 8, 'title' => 'Set up repository', 'project' => 'WDG', 'status' => 'done', 'start' => 'Oct 12', 'due' => 'Oct 14', 'est' => 30, 'assignee' => 'Lan Pham', 'by' => 'Lan Pham', 'created' => 'Oct 12, 09:30', 'done' => 'Oct 13, 18:10', 'values' => ['f-sprint' => 's2', 'pts-WDG' => 1]],
            ['id' => 9, 'title' => 'Submit lab 2 report', 'project' => 'DBL', 'calendar' => 'TT', 'status' => 'todo', 'due' => 'Oct 17', 'est' => 60, 'assignee' => 'Minh Tran', 'values' => ['f-course' => 'dbs', 'f-labels' => ['lab', 'report']]],
            ['id' => 11, 'title' => 'Set up CI pipeline', 'project' => 'WDG', 'status' => 'todo', 'start' => 'Oct 26', 'due' => 'Oct 27', 'blockedBy' => [8], 'est' => 90, 'assignee' => 'Huy Le', 'by' => 'Lan Pham', 'created' => 'Oct 15, 16:00', 'values' => ['f-sprint' => 's3', 'pts-WDG' => 3]],
            ['id' => 12, 'title' => 'Write API routes', 'project' => 'WDG', 'status' => 'todo', 'start' => 'Oct 20', 'due' => 'Oct 25', 'blockedBy' => [8], 'est' => 180, 'assignee' => 'Lan Pham', 'by' => 'Lan Pham', 'created' => 'Oct 12, 09:50', 'values' => ['f-sprint' => 's2', 'pts-WDG' => 8]],
            ['id' => 13, 'title' => 'Draft user stories', 'project' => 'WDG', 'status' => 'done', 'start' => 'Oct 6', 'due' => 'Oct 10', 'est' => 120, 'assignee' => 'Minh Tran', 'created' => 'Sep 21, 14:15', 'done' => 'Oct 9, 15:30', 'values' => ['f-course' => 'wdv', 'f-labels' => ['report'], 'f-sprint' => 's1', 'pts-WDG' => 3]],
            ['id' => 14, 'title' => 'Usability test plan', 'project' => 'WDG', 'status' => 'todo', 'start' => 'Oct 28', 'due' => 'Oct 30', 'blockedBy' => [7], 'est' => 60, 'assignee' => 'An Vo', 'by' => 'Lan Pham', 'created' => 'Oct 15, 16:10', 'pending' => true, 'assignedBy' => 'Lan Pham', 'assignedAt' => '2026-10-16T09:00', 'values' => ['f-sprint' => 's3', 'pts-WDG' => 2]],
            // The rest of the web project, so its Dashboard has a history: sprint 1 done (some late), sprint 2 under way
            // with two tasks overdue, one task nobody has taken yet (and no story points).
            ['id' => 20, 'title' => 'Write the project proposal', 'project' => 'WDG', 'status' => 'done', 'start' => 'Sep 7', 'due' => 'Sep 11', 'est' => 120, 'assignee' => 'Minh Tran', 'created' => 'Sep 3, 10:00', 'done' => 'Sep 11, 17:40', 'values' => ['f-course' => 'wdv', 'f-labels' => ['report'], 'f-sprint' => 's1', 'pts-WDG' => 3]],
            ['id' => 21, 'title' => 'Survey classmates on planning habits', 'project' => 'WDG', 'status' => 'done', 'start' => 'Sep 14', 'due' => 'Sep 18', 'est' => 90, 'assignee' => 'An Vo', 'created' => 'Sep 3, 10:05', 'done' => 'Sep 21, 09:30', 'values' => ['f-sprint' => 's1', 'pts-WDG' => 2]],
            ['id' => 22, 'title' => 'Choose the tech stack', 'project' => 'WDG', 'status' => 'done', 'start' => 'Sep 21', 'due' => 'Sep 25', 'est' => 60, 'assignee' => 'Lan Pham', 'by' => 'Lan Pham', 'created' => 'Sep 21, 14:00', 'done' => 'Sep 24, 11:15', 'values' => ['f-sprint' => 's1', 'pts-WDG' => 2]],
            ['id' => 23, 'title' => 'Sketch the main screens', 'project' => 'WDG', 'status' => 'done', 'start' => 'Sep 28', 'due' => 'Oct 2', 'est' => 180, 'assignee' => 'Huy Le', 'by' => 'Lan Pham', 'created' => 'Sep 21, 14:05', 'done' => 'Oct 5, 16:20', 'values' => ['f-sprint' => 's1', 'pts-WDG' => 5]],
            ['id' => 24, 'title' => 'Draw the app ERD', 'project' => 'WDG', 'status' => 'done', 'start' => 'Oct 1', 'due' => 'Oct 6', 'est' => 150, 'assignee' => 'Lan Pham', 'by' => 'Lan Pham', 'created' => 'Sep 21, 14:10', 'done' => 'Oct 7, 10:00', 'values' => ['f-sprint' => 's1', 'pts-WDG' => 5]],
            ['id' => 26, 'title' => 'Build the register page', 'project' => 'WDG', 'status' => 'done', 'start' => 'Oct 14', 'due' => 'Oct 16', 'est' => 120, 'assignee' => 'Huy Le', 'by' => 'Lan Pham', 'created' => 'Oct 12, 09:40', 'done' => 'Oct 16, 15:00', 'values' => ['f-sprint' => 's2', 'pts-WDG' => 3]],
            ['id' => 28, 'title' => 'Summarize the survey answers', 'project' => 'WDG', 'status' => 'todo', 'start' => 'Oct 13', 'due' => 'Oct 16', 'est' => 60, 'assignee' => 'An Vo', 'created' => 'Oct 12, 10:05', 'values' => ['f-sprint' => 's2', 'pts-WDG' => 2]],
            ['id' => 29, 'title' => 'Fix the navbar on small screens', 'project' => 'WDG', 'status' => 'todo', 'start' => 'Oct 15', 'due' => 'Oct 17', 'est' => 45, 'assignee' => 'Huy Le', 'by' => 'Lan Pham', 'created' => 'Oct 15, 11:20', 'values' => ['f-sprint' => 's2', 'pts-WDG' => 1]],
            ['id' => 30, 'title' => 'Seed the demo data', 'project' => 'WDG', 'status' => 'todo', 'due' => 'Nov 6', 'est' => 60, 'assignee' => '', 'by' => 'Lan Pham', 'created' => 'Oct 18, 20:30', 'values' => ['f-sprint' => 's3']],
            // Assigned to me by someone else and not accepted yet (BR03): in my Inbox and on the project's views as Pending, not in My tasks.
            ['id' => 37, 'title' => 'Review the ERD draft', 'project' => 'WDG', 'status' => 'todo', 'due' => 'Oct 22, 18:00', 'est' => 60, 'assignee' => 'Minh Tran', 'by' => 'An Vo', 'created' => 'Oct 19, 08:40', 'pending' => true, 'assignedBy' => 'An Vo', 'assignedAt' => '2026-10-19T08:40', 'description' => 'Check the relations and the cardinality before Thursday.', 'values' => ['f-sprint' => 's3', 'pts-WDG' => 2]],
            ['id' => 38, 'title' => 'Write the sprint 2 report', 'project' => 'WDG', 'status' => 'todo', 'due' => null, 'est' => 90, 'assignee' => 'Minh Tran', 'by' => 'An Vo', 'created' => 'Oct 18, 16:30', 'pending' => true, 'assignedBy' => 'An Vo', 'assignedAt' => '2026-10-18T16:30', 'values' => ['f-sprint' => 's3']],
            // Milestones of the web project: a date to reach, no start date, waiting for the tasks that lead to it.
            ['id' => 19, 'title' => 'Sprint 1 review', 'project' => 'WDG', 'status' => 'done', 'due' => 'Oct 12', 'est' => 0, 'assignee' => '', 'milestone' => true, 'blockedBy' => [13], 'created' => 'Sep 3, 10:10', 'done' => 'Oct 12, 16:00', 'values' => ['f-sprint' => 's1']],
            ['id' => 17, 'title' => 'Sprint 2 review', 'project' => 'WDG', 'status' => 'todo', 'due' => 'Oct 28, 15:00', 'est' => 0, 'assignee' => 'Minh Tran', 'milestone' => true, 'blockedBy' => [12, 7, 29], 'created' => 'Oct 12, 09:20', 'values' => ['f-sprint' => 's2']],
            ['id' => 18, 'title' => 'Final demo', 'project' => 'WDG', 'status' => 'todo', 'due' => 'Nov 20', 'est' => 0, 'assignee' => '', 'milestone' => true, 'blockedBy' => [3, 14], 'created' => 'Sep 3, 10:15', 'values' => ['f-sprint' => 's3']],
            ['id' => 10, 'title' => 'Database schema v1', 'project' => 'DBL', 'status' => 'done', 'due' => 'Oct 12', 'est' => 120, 'assignee' => 'Minh Tran', 'done' => 'Oct 9, 16:00', 'values' => ['f-course' => 'dbs', 'f-labels' => ['design']]],
            ['id' => 31, 'title' => 'Lab 2: normal forms', 'project' => 'DBL', 'status' => 'done', 'due' => 'Oct 13', 'est' => 120, 'assignee' => 'Minh Tran', 'done' => 'Oct 13, 20:15', 'values' => ['f-course' => 'dbs', 'f-labels' => ['lab']]],
            // Personal tasks done in the last two weeks (My tasks Dashboard: completed per day)
            ['id' => 32, 'title' => 'Revise for quiz 3', 'project' => null, 'status' => 'done', 'due' => 'Oct 8', 'est' => 60, 'assignee' => 'Minh Tran', 'done' => 'Oct 7, 21:30', 'values' => ['f-course' => 'net', 'f-labels' => ['exam']]],
            ['id' => 33, 'title' => 'Read the lecture 5 slides', 'project' => null, 'status' => 'done', 'due' => 'Oct 12', 'est' => 45, 'assignee' => 'Minh Tran', 'done' => 'Oct 14, 08:40', 'values' => ['f-course' => 'dbs']],
            ['id' => 34, 'title' => 'Networks homework 2', 'project' => null, 'status' => 'done', 'due' => 'Oct 16', 'est' => 90, 'assignee' => 'Minh Tran', 'done' => 'Oct 15, 22:10', 'values' => ['f-course' => 'net']],
            ['id' => 35, 'title' => 'Renew the library card', 'project' => null, 'status' => 'done', 'due' => 'Oct 19', 'est' => 15, 'assignee' => 'Minh Tran', 'done' => 'Oct 19, 10:12'],
            ['id' => 36, 'title' => 'Watch the Laravel routing video', 'project' => null, 'status' => 'done', 'due' => null, 'est' => 30, 'assignee' => 'Minh Tran', 'done' => 'Oct 18, 19:30', 'values' => ['f-course' => 'wdv']],
        ];
        $subtasks = self::subtasks();
        $files = self::taskFiles();

        return array_map(fn ($t) => $t + [
            'subtasks' => $subtasks[$t['id']] ?? [],
            'description' => $t['id'] === 1 ? 'Cover the use cases and the ERD. Check the survey notes before writing the flow section.' : '',
            'files' => $files[$t['id']] ?? [],
        ], $rows);
    }

    /**
     * An attachment (plan 2.7): kind file or link, name, url, size in bytes (0 for a link), who added it and when, and its
     * field values (documents have fields like tasks).
     * Sample files live in public/samples so they open like real uploads.
     */
    private static function attachment(string $id, string $kind, string $name, string $url, int $size, string $by, string $at, array $values = []): array
    {
        return ['id' => $id, 'kind' => $kind, 'name' => $name, 'url' => $kind === 'file' ? '/samples/'.$url : $url, 'size' => $size, 'by' => $by, 'at' => $at, 'values' => $values];
    }

    /** Attachments per task id. */
    private static function taskFiles(): array
    {
        $a = self::attachment(...);

        return [
            1 => [$a('a1', 'file', 'requirements-notes.pdf', 'requirements-notes.pdf', 874, 'Minh Tran', '2026-10-15T09:20', ['f-course' => 'wdv', 'f-sprint' => 's2']), $a('a2', 'file', 'erd-draft.svg', 'erd-draft.svg', 2148, 'Minh Tran', '2026-10-18T21:05')],
            4 => [$a('a3', 'file', 'lab3-instructions.pdf', 'lab3-instructions.pdf', 843, 'Minh Tran', '2026-10-16T14:00', ['f-course' => 'dbs'])],
            5 => [$a('a4', 'link', 'Cache (computing), Wikipedia', 'https://en.wikipedia.org/wiki/Cache_(computing)', 0, 'Minh Tran', '2026-10-17T20:30')],
            7 => [$a('a5', 'file', 'login-mockup.svg', 'login-mockup.svg', 2310, 'Huy Le', '2026-10-19T09:10', ['f-sprint' => 's2'])],
            12 => [$a('a6', 'link', 'Laravel routing docs', 'https://laravel.com/docs/routing', 0, 'Lan Pham', '2026-10-19T08:15')],
        ];
    }

    /**
     * Files of a project itself (added in its Documents tab), and mine (added in Documents of My tasks: they belong to me,
     * attachable = user).
     */
    private static function spaceFiles(string $owner): array
    {
        $a = self::attachment(...);

        return match ($owner) {
            'WDG' => [$a('a7', 'file', 'course-brief.pdf', 'course-brief.pdf', 846, 'Lan Pham', '2026-09-03T10:00'), $a('a8', 'link', 'Laravel documentation', 'https://laravel.com/docs', 0, 'Lan Pham', '2026-09-03T10:05')],
            'me' => [$a('a9', 'file', 'study-plan.pdf', 'study-plan.pdf', 838, 'Minh Tran', '2026-09-07T19:40', ['f-course' => 'swe'])],
            default => [],
        };
    }

    /**
     * Pages (plan 2.8): notes that belong to me (scope 'my') or to a project. content = HTML the editor reads on first open
     * (it saves JSON from then on); values = field values, like a task's (D11: Course groups my notes); files = the images
     * and files put in the page; pinned = shown as a Page tab of its place by default.
     */
    /** Comments of project tasks, by task id: a flat list, oldest first. @Name in the text is a mention of a member. */
    public static function comments(): array
    {
        return [
            1 => [
                ['id' => 'c1', 'by' => 'Lan Pham', 'at' => '2026-10-18T20:14', 'body' => 'The use case table is in the drive folder. @Minh Tran can you add the email flow to it?'],
                ['id' => 'c2', 'by' => 'Minh Tran', 'at' => '2026-10-19T08:05', 'body' => 'Sure, I will add it before the review on Friday.'],
            ],
            7 => [
                ['id' => 'c3', 'by' => 'Huy Le', 'at' => '2026-10-19T09:30', 'body' => 'First version is up: https://www.figma.com/file/login-mockup. Feedback welcome.'],
            ],
        ];
    }

    /**
     * History tab of a task (UC41): its audit_logs rows, newest first, as GET /tasks/{task}/history returns them (edits of
     * one field by one person within 5 minutes already merged, BR36). key = title, description, start, due, assignee or a
     * field id. A task without rows here only shows "created" (and "completed"), made up in the tasks store.
     */
    public static function history(): array
    {
        $before = "Cover the use cases and the ERD. Check the survey notes before writing the flow section.\n\nAsk Lan for the activity diagrams and put them after 2.3. Keep the old login flow as a note for chapter 3.";

        return [
            1 => [
                ['id' => 'h10', 'by' => 'Lan Pham', 'at' => '2026-10-19T09:02', 'action' => 'updated', 'key' => 'f-sprint', 'old' => 's1', 'new' => 's2'],
                ['id' => 'h9', 'by' => 'Minh Tran', 'at' => '2026-10-19T08:15', 'action' => 'updated', 'key' => 'title', 'old' => 'Chapter 2 draft', 'new' => 'Write chapter 2 draft'],
                ['id' => 'h8', 'by' => 'Huy Le', 'at' => '2026-10-18T20:30', 'action' => 'updated', 'key' => 'description', 'old' => $before, 'new' => 'Cover the use cases and the ERD. Check the survey notes before writing the flow section.'],
                ['id' => 'h7', 'by' => 'Lan Pham', 'at' => '2026-10-17T14:12', 'action' => 'updated', 'key' => 'pts-WDG', 'old' => 3, 'new' => 5],
                ['id' => 'h6', 'by' => 'Minh Tran', 'at' => '2026-10-16T21:40', 'action' => 'reopened'],
                ['id' => 'h5', 'by' => 'Huy Le', 'at' => '2026-10-16T21:05', 'action' => 'completed'],
                ['id' => 'h4', 'by' => 'Minh Tran', 'at' => '2026-10-15T08:30', 'action' => 'updated', 'key' => 'due', 'old' => '2026-10-20T17:00', 'new' => '2026-10-24T17:00'],
                ['id' => 'h3', 'by' => 'Lan Pham', 'at' => '2026-10-14T16:20', 'action' => 'updated', 'key' => 'due', 'old' => '2026-10-22T17:00', 'new' => '2026-10-20T17:00'],
                // Bao Nguyen has left the project: this old value can no longer be restored (BR37)
                ['id' => 'h2', 'by' => 'Lan Pham', 'at' => '2026-10-13T09:10', 'action' => 'updated', 'key' => 'assignee', 'old' => 'Bao Nguyen', 'new' => 'Minh Tran'],
                ['id' => 'h1', 'by' => 'Minh Tran', 'at' => '2026-10-12T10:00', 'action' => 'created'],
            ],
        ];
    }

    /** Messages tab of a project: topics that belong to no task. Replies are comments, like a task's. */
    public static function messages(): array
    {
        return [
            ['id' => 'm1', 'project' => 'WDG', 'by' => 'Lan Pham', 'at' => '2026-10-17T19:40', 'title' => 'Sprint 2 plan',
                'body' => "Sprint 2 ends with the review on Oct 28. Please move your tasks to In progress when you start them.\n@Huy Le the login page is the first thing the demo needs.",
                'replies' => [
                    ['id' => 'c4', 'by' => 'Huy Le', 'at' => '2026-10-17T21:02', 'body' => 'Got it, I will start tomorrow.'],
                    ['id' => 'c5', 'by' => 'An Vo', 'at' => '2026-10-18T08:15', 'body' => 'I can write the usability test plan once the login page is done.'],
                ]],
            ['id' => 'm2', 'project' => 'WDG', 'by' => 'Minh Tran', 'at' => '2026-10-19T09:50', 'title' => 'Meeting with the lecturer on Thursday',
                'body' => 'We meet Dr. Nguyen at 14:00 in room B4.02 to show the proposal changes. Bring your questions.', 'replies' => []],
        ];
    }

    public static function pages(): array
    {
        $p = fn (int $id, string $scope, string $title, string $icon, array $values, string $html, string $by, string $at) => [
            'id' => $id, 'scope' => $scope, 'title' => $title, 'icon' => $icon, 'values' => $values, 'content' => $html,
            // content_text: one line per block, like the editor writes it
            'contentText' => trim(preg_replace(['/[ \t]+/', '/\s*\n\s*/'], [' ', "\n"], html_entity_decode(strip_tags(preg_replace('/<\/(p|h\d|li|pre|th|td)>/', "\n", $html))))),
            'files' => [], 'createdBy' => $by, 'createdAt' => $at, 'updatedAt' => $at,
        ];
        $task = fn (string $text, bool $done = false) => '<li data-type="taskItem" data-checked="'.($done ? 'true' : 'false').'"><p>'.$text.'</p></li>';

        return [
            $p(1, 'my', 'Lecture 6: indexes', 'book-open', ['f-course' => 'dbs'],
                '<h2>Key ideas</h2><ul><li><p>An index trades disk space and slower writes for faster reads.</p></li><li><p>B+ trees keep keys sorted, so they also serve range queries and <code>ORDER BY</code>.</p></li><li><p>A composite index helps only when the query uses its leftmost columns.</p></li></ul>'
                .'<h2>Example</h2><pre><code>CREATE INDEX tasks_assignee_due ON tasks (assignee_id, due_at);</code></pre>'
                .'<h2>Questions to ask</h2><ul data-type="taskList">'.$task('When is a hash index better than a B+ tree?').$task('Does the planner use an index for LIKE \'%word\'?', true).'</ul>',
                'Minh Tran', '2026-10-12T10:15'),
            $p(2, 'my', 'TCP congestion control', 'graduation-cap', ['f-course' => 'net'],
                '<h2>Key ideas</h2><ul><li><p>Slow start doubles the window every round trip until the threshold.</p></li><li><p>Congestion avoidance then grows it by one segment per round trip.</p></li><li><p>Three duplicate ACKs: fast retransmit, then fast recovery.</p></li></ul>'
                .'<blockquote><p>Exam tip: draw the window size over time and label each phase.</p></blockquote>',
                'Minh Tran', '2026-10-14T09:40'),
            $p(3, 'my', 'Midterm revision plan', 'target', ['f-course' => 'dbs', 'f-labels' => ['exam']],
                '<p>Midterm: <strong>Thursday Oct 22, 13:30</strong>. Two hours, closed book.</p>'
                .'<table><tbody><tr><th><p>Topic</p></th><th><p>Day</p></th><th><p>Done</p></th></tr><tr><td><p>ER modelling</p></td><td><p>Mon</p></td><td><p>yes</p></td></tr><tr><td><p>Normal forms</p></td><td><p>Tue</p></td><td><p></p></td></tr><tr><td><p>Indexes and joins</p></td><td><p>Wed</p></td><td><p></p></td></tr></tbody></table>'
                .'<ul data-type="taskList">'.$task('Redo the lab 2 queries', true).$task('Past paper 2025').$task('Read the lecture 6 notes').'</ul>',
                'Minh Tran', '2026-10-18T20:05'),
            $p(4, 'WDG', 'Sprint 2 planning, Oct 14', 'users', ['f-sprint' => 's2'],
                '<p><strong>Attendees:</strong> Minh Tran, Lan Pham, Huy Le, An Vo</p><h2>Agenda</h2><ol><li><p>Review sprint 1</p></li><li><p>Split the sprint 2 work</p></li></ol>'
                .'<h2>Decisions</h2><ul><li><p>Login page first, then the API routes.</p></li><li><p>Sprint review on <strong>Oct 28, 15:00</strong>.</p></li></ul>'
                .'<h2>Action items</h2><ul data-type="taskList">'.$task('Huy: login page mockup', true).$task('Lan: write the API routes').$task('Minh: chapter 2 draft').'</ul>',
                'Lan Pham', '2026-10-14T16:30'),
            $p(5, 'WDG', 'Project background', 'flag', [],
                '<h2>Goal</h2><p>A planner for students: catch work from calendars and email, plan it into the week, share group projects.</p>'
                .'<h2>Hand-in</h2><ul><li><p>Report, chapters 1 to 6</p></li><li><p>A working demo</p></li><li><p>The slides</p></li></ul>'
                .'<p>Course page: <a href="https://laravel.com/docs">Laravel documentation</a></p>',
                'Minh Tran', '2026-09-03T11:00') + ['pinned' => true], // pinned as a Page tab of the project
        ];
    }

    /** Subtasks per task id: title, done, due (ISO date or empty), assignee (a project member, or empty). */
    private static function subtasks(): array
    {
        $s = fn (int $id, string $title, bool $done, string $due = '', string $who = '') => ['id' => $id, 'title' => $title, 'done' => $done, 'due' => $due, 'assignee' => $who];

        return [
            1 => [
                $s(1001, 'Outline the use cases', true, '2026-10-21', 'Lan Pham'),
                $s(1002, 'Draw the ERD', true, '2026-10-22', 'Minh Tran'),
                $s(1003, 'Write the main flow', false, '2026-10-23', 'Minh Tran'),
                $s(1004, 'Describe the routes', false, '2026-10-23T12:00', 'An Vo'),
                $s(1005, 'Proofread', false, '2026-10-24'),
            ],
            4 => [
                $s(1011, 'Create the tables', true, '2026-10-20', 'Minh Tran'),
                $s(1012, 'Add the indexes', false, '2026-10-21', 'Minh Tran'),
                $s(1013, 'Write the join queries', false),
            ],
            7 => [
                $s(1021, 'Sketch the layout', true, '2026-10-19', 'Huy Le'),
                $s(1022, 'Pick the colors', true, '2026-10-19', 'Huy Le'),
                $s(1023, 'Export the mockup', true, '2026-10-20', 'Huy Le'),
            ],
            10 => [
                $s(1031, 'List the entities', true, '2026-10-08', 'Minh Tran'),
                $s(1032, 'Draw the ERD', true, '2026-10-09', 'Minh Tran'),
                $s(1033, 'Normalize to 3NF', true, '2026-10-10', 'Minh Tran'),
                $s(1034, 'Review with the team', true, '2026-10-12', 'Minh Tran'),
            ],
            12 => [
                $s(1041, 'List the endpoints', true, '2026-10-20', 'Lan Pham'),
                $s(1042, 'Write the controllers', false, '2026-10-22', 'Lan Pham'),
                $s(1043, 'Add validation', false, '2026-10-23', 'Huy Le'),
                $s(1044, 'Write feature tests', false),
            ],
        ];
    }

    /**
     * Everything the browser needs to draw tasks: the "tasks" Alpine store is filled from this on every screen
     * (detail panel, My tasks, project List and Board all read the same state, so an edit shows up everywhere).
     * Ids 15 and 16 are extra personal tasks that only My tasks and Schedule need (extraTasks()).
     */
    public static function clientState(): array
    {
        $me = self::user()['name'];
        $at = fn (string $iso, int $minutes) => (new \DateTimeImmutable($iso))->modify("$minutes minutes")->format('Y-m-d\TH:i');

        return [
            'me' => $me,
            'now' => self::NOW,
            'tasks' => array_map(function ($t) use ($at, $me) {
                // created_at as given, else 9 days before the due date, never later than yesterday
                $created = self::dueIso($t['created'] ?? null) ?: min($at(substr(self::dueIso($t['due']) ?: '2026-10-14', 0, 10), -9 * 24 * 60 + 9 * 60), $at(self::NOW, -24 * 60));
                $done = $t['status'] === 'done' ? self::dueIso($t['done']) : '';

                return [
                    'id' => $t['id'],
                    'title' => $t['title'],
                    'project' => $t['project'] ?? '',
                    'calendar' => $t['calendar'] ?? '',
                    'status' => $t['status'],
                    'start' => self::dueIso($t['start'] ?? null),
                    'due' => self::dueIso($t['due']),
                    'assignee' => $t['assignee'],
                    'pending' => $t['pending'] ?? false,
                    'assignedBy' => $t['assignedBy'] ?? '',
                    'assignedAt' => $t['assignedAt'] ?? '',
                    'milestone' => $t['milestone'] ?? false,
                    'blockedBy' => $t['blockedBy'] ?? [],
                    // field_values (D1): custom values (Story points too) plus the two system Section fields (the project's and My tasks')
                    'values' => ($t['values'] ?? []) + ($t['project'] ? ['sec-'.$t['project'] => 'untitled'] : []) + ($t['assignee'] === $me && empty($t['pending']) ? ['sec-my' => 'recent'] : []),
                    'subtasks' => $t['subtasks'],
                    'description' => $t['description'],
                    'files' => $t['files'],
                    'comments' => self::comments()[$t['id']] ?? [],
                    'createdBy' => $t['by'] ?? $me,
                    'createdAt' => $created,
                    'updatedAt' => max($at(self::NOW, -95 * $t['id']), $created, $done),
                    'completedAt' => $done,
                ];
            }, array_merge(self::tasks(), self::extraTasks())),
            // Time blocks from Schedule: My tasks reads them for the Planned column.
            'blocks' => collect(self::events())->where('extendedProps.kind', 'block')->map(fn ($e) => ['id' => $e['id'], 'task' => $e['extendedProps']['taskId'], 'start' => $e['start'], 'end' => $e['end']])->values()->all(),
            'projects' => collect(self::projects())->where('archived', false)->map(fn ($p) => [
                'code' => $p['code'],
                'name' => $p['name'],
                'route' => self::route($p['code']),
                'role' => $p['role'],
                'members' => $p['code'] === 'WDG' ? array_column(self::members(), 'name') : [$me],
                // Contribution (BR39): who left the project, and per person the log rows they made on its tasks and pages
                // (updates) and their comments, messages and replies; the real app counts these from audit_logs.
                'former' => $p['code'] === 'WDG' ? ['Bao Nguyen'] : [],
                'counts' => $p['code'] === 'WDG'
                    ? ['Minh Tran' => [64, 23], 'Lan Pham' => [71, 31], 'Huy Le' => [38, 9], 'An Vo' => [12, 4], 'Bao Nguyen' => [17, 6]]
                    : [$me => [9, 0]],
                'files' => self::spaceFiles($p['code']),
            ])->values()->all(),
            'myFiles' => self::spaceFiles('me'),
            'pages' => self::pages(),
            'messages' => self::messages(),
            'history' => self::history(),
            'fields' => self::fields(),
            'library' => self::fieldLibrary(),
        ];
    }

    /** Personal tasks that only My tasks and Schedule need (ids 15 and 16). */
    private static function extraTasks(): array
    {
        $personal = ['project' => null, 'status' => 'todo', 'assignee' => self::user()['name'], 'est' => 0, 'subtasks' => [], 'description' => '', 'files' => []];

        return [
            ['id' => 15, 'title' => "Plan this week's study schedule", 'due' => 'Oct 20'] + $personal,
            ['id' => 16, 'title' => 'Book a dentist appointment', 'due' => null] + $personal,
        ];
    }

    /** "Oct 24, 17:00" -> "2026-10-24T17:00", "Oct 23" -> "2026-10-23" (a date-only due keeps no time). */
    public static function dueIso(?string $due): string
    {
        if (! $due) {
            return '';
        }
        if ($d = \DateTimeImmutable::createFromFormat('M j, H:i Y', $due.' 2026')) {
            return $d->format('Y-m-d\TH:i');
        }
        $d = \DateTimeImmutable::createFromFormat('M j Y', $due.' 2026');

        return $d ? $d->format('Y-m-d') : '';
    }

    /** "Oct 24, 17:00" or "Oct 23" (date only counts until the end of that day) to an ISO local time. */
    public static function dueAt(?string $due): ?string
    {
        if (! $due) {
            return null;
        }
        $d = \DateTimeImmutable::createFromFormat('M j, H:i Y', $due.' 2026') ?: \DateTimeImmutable::createFromFormat('M j H:i Y', $due.' 23:59 2026');

        return $d ? $d->format('Y-m-d\TH:i:s') : null;
    }

    /**
     * The Schedule queue: every open task of mine, nearest due date first (overdue ones too). The page decides
     * per task whether it still needs a slot or already has a block ahead. mins = default block length. Milestones are left
     * out: a milestone is a date to reach, not work that needs time.
     */
    public static function waiting(): array
    {
        $me = self::user()['name'];
        $rows = array_values(array_filter(array_merge(self::tasks(), self::extraTasks()), fn ($t) => $t['status'] === 'todo' && $t['assignee'] === $me && empty($t['milestone']) && empty($t['pending'])));
        usort($rows, fn ($a, $b) => strcmp(self::dueAt($a['due']) ?? '9999', self::dueAt($b['due']) ?? '9999'));

        return array_map(fn ($t) => $t + ['mins' => min($t['est'] ?: 60, 120)], $rows);
    }

    public static function inbox(): array
    {
        return [
            ['id' => 101, 'title' => 'Assignment 2 due', 'from' => 'ics', 'source' => 'TT', 'meta' => 'Calendar event, all day Oct 23', 'at' => '2026-10-16T08:00', 'due' => 'Oct 23, 23:59', 'dueAt' => '2026-10-23T23:59', 'attachments' => 0, 'body' => 'Submit through the course page before midnight.'],
            ['id' => 102, 'title' => 'Project proposal feedback', 'from' => 'email', 'source' => null, 'meta' => 'dr.nguyen@example.edu, 09:12', 'at' => '2026-10-19T09:12', 'due' => null, 'dueAt' => null, 'attachments' => 1, 'body' => 'Please revise section 3 and resubmit the proposal by next Friday.'],
            ['id' => 103, 'title' => 'Quiz 4 opens', 'from' => 'ics', 'source' => 'TT', 'meta' => 'Calendar event, Oct 21 10:00', 'at' => '2026-10-15T08:00', 'due' => 'Oct 21, 10:00', 'dueAt' => '2026-10-21T10:00', 'attachments' => 0, 'body' => ''],
            ['id' => 104, 'title' => 'Scholarship form deadline', 'from' => 'email', 'source' => null, 'meta' => 'office@example.edu, yesterday', 'at' => '2026-10-18T14:00', 'due' => 'Oct 30', 'dueAt' => '2026-10-30', 'attachments' => 2, 'body' => 'Forwarded: the form and the guidelines are attached.'],
            ['id' => 106, 'title' => 'Databases midterm exam', 'from' => 'ics', 'source' => 'EXM', 'meta' => 'Calendar event, Oct 28 09:00', 'at' => '2026-10-14T08:00', 'due' => 'Oct 28, 09:00', 'dueAt' => '2026-10-28T09:00', 'attachments' => 0, 'body' => ''],
            ['id' => 107, 'title' => 'Review the ERD draft', 'from' => 'assigned', 'source' => 'WDG', 'by' => 'An Vo', 'meta' => 'Assigned by An Vo, 2 hours ago', 'at' => '2026-10-19T08:40', 'due' => 'Oct 22, 18:00', 'dueAt' => '2026-10-22T18:00', 'attachments' => 0, 'body' => 'Check the relations and the cardinality before Thursday.'],
            ['id' => 108, 'title' => 'Write the sprint 2 report', 'from' => 'assigned', 'source' => 'WDG', 'by' => 'An Vo', 'meta' => 'Assigned by An Vo, yesterday', 'at' => '2026-10-18T16:30', 'due' => null, 'dueAt' => null, 'attachments' => 0, 'body' => ''],
        ];
    }

    /**
     * Calendar items for the planner. kind: busy (read-only) or block (placed by the user).
     * The timetable repeats weekly (weeks -2 to +3 around the shown week) so the month view is not empty.
     */
    public static function events(): array
    {
        $e = [];
        $day = fn (int $off) => (new \DateTimeImmutable('2026-10-19'))->modify(($off >= 0 ? '+' : '').$off.' days')->format('Y-m-d');
        $busy = function (string $id, int $off, string $s, string $en, string $title, string $code, string $src) use (&$e, $day) {
            $e[] = ['id' => $id, 'title' => $title, 'start' => $day($off)."T$s:00", 'end' => $day($off)."T$en:00", 'extendedProps' => ['kind' => 'busy', 'code' => $code, 'route' => self::route($src), 'source' => self::routes()[$src]['name'], 'sourceCode' => $src], 'editable' => false];
        };
        $ids = array_column(array_merge(self::tasks(), self::extraTasks()), 'id', 'title');
        $block = function (string $id, int $off, string $s, string $en, string $title, string $code) use (&$e, $day, $ids) {
            $e[] = ['id' => $id, 'title' => $title, 'start' => $day($off)."T$s:00", 'end' => $day($off)."T$en:00", 'extendedProps' => ['kind' => 'block', 'code' => $code, 'route' => self::route($code), 'taskId' => $ids[$title]]];
        };

        // [weekday offset from Monday, start, end, title, course code]
        $timetable = [
            [0, '08:00', '10:00', 'Database Systems', 'DBS'],
            [0, '13:00', '15:00', 'Software Engineering lab', 'SWE'],
            [1, '09:30', '11:30', 'Computer Networks', 'NET'],
            [1, '13:30', '15:30', 'Web Development', 'WDV'],
            [2, '08:00', '10:00', 'Software Engineering', 'SWE'],
            [3, '08:00', '10:00', 'Computer Networks lab', 'NET'],
            [4, '08:00', '10:00', 'Database Systems', 'DBS'],
        ];
        foreach ([-2, -1, 0, 1, 2, 3] as $w) {
            foreach ($timetable as $i => [$dow, $s, $en, $title, $code]) {
                $busy($w === 0 ? 'b'.($i + 1) : "w{$w}_$i", $w * 7 + $dow, $s, $en, $title, $code, 'TT');
            }
        }
        $busy('b8', 3, '13:30', '15:30', 'Midterm: Database Systems', 'DBS', 'EXM');
        $e[] = ['id' => 'b9', 'title' => 'Assignment 2 due', 'start' => $day(4), 'allDay' => true, 'extendedProps' => ['kind' => 'busy', 'code' => 'SWE', 'route' => 4, 'source' => 'University Timetable', 'sourceCode' => 'TT'], 'editable' => false];

        $block('k0', 0, '07:30', '08:00', "Plan this week's study schedule", ''); // ended before "now", task still open: missed
        $block('k1', 0, '10:30', '12:30', 'Write chapter 2 draft', 'WDG');
        $block('k2', 0, '14:30', '15:30', 'Prepare demo slides', 'WDG');
        $block('k3', 0, '15:30', '17:00', 'Review database design', 'DBL');
        $block('k4', 1, '07:30', '09:30', 'Lab 3: indexes and joins', 'DBL');
        $block('k5', 1, '12:00', '12:45', 'Read paper on caching', '');
        $block('k6', 2, '10:30', '12:30', 'Write chapter 2 draft', 'WDG');
        $block('k7', 3, '10:30', '13:00', 'Revise for midterm', 'DBL');
        $block('k8', 4, '10:00', '11:00', 'Prepare demo slides', 'WDG');
        $block('k9', 8, '11:30', '12:30', 'Prepare demo slides', 'WDG');
        $block('k10', 9, '12:00', '12:45', 'Read paper on caching', '');
        $block('k11', -3, '19:00', '20:00', 'Submit lab 2 report', 'DBL'); // last Friday, the report is still not in: missed

        return $e;
    }

    public static function sources(): array
    {
        return [
            ['code' => 'TT', 'name' => 'University Timetable', 'route' => 4, 'host' => 'courses.example.edu', 'synced' => '12 minutes ago', 'events' => 38, 'error' => null],
            ['code' => 'EXM', 'name' => 'Exam Schedule', 'route' => 5, 'host' => 'exams.example.edu', 'synced' => '1 hour ago', 'events' => 6, 'error' => null],
            ['code' => 'CRS', 'name' => 'Coursera', 'route' => 2, 'host' => 'calendar.example.com', 'synced' => '2 days ago', 'events' => 0, 'error' => 'The response from calendar.example.com is not an iCalendar file. Your earlier events are kept.'],
        ];
    }

    /** Upcoming events per calendar source, for the calendars drawer. */
    public static function upcoming(): array
    {
        return [
            'TT' => [
                ['id' => 'u1', 'date' => 'Wed, Oct 21', 'time' => '10:00', 'title' => 'Quiz 4 opens'],
                ['id' => 'u2', 'date' => 'Fri, Oct 23', 'time' => 'All day', 'title' => 'Assignment 2 due'],
                ['id' => 'u3', 'date' => 'Sat, Oct 24', 'time' => '23:59', 'title' => 'Lab report 3 due'],
                ['id' => 'u4', 'date' => 'Tue, Oct 27', 'time' => '14:00', 'title' => 'Group presentation, Web Development'],
            ],
            'EXM' => [
                ['id' => 'u5', 'date' => 'Thu, Oct 22', 'time' => '13:30', 'title' => 'Midterm: Database Systems'],
                ['id' => 'u6', 'date' => 'Thu, Oct 29', 'time' => '09:00', 'title' => 'Midterm: Computer Networks'],
                ['id' => 'u7', 'date' => 'Thu, Nov 12', 'time' => '10:00', 'title' => 'Final project demo'],
            ],
            'CRS' => [],
        ];
    }

    public static function members(): array
    {
        return [
            ['name' => 'Minh Tran', 'email' => 'minh.tran@example.edu', 'role' => 'owner', 'since' => 'Sep 02'],
            ['name' => 'Lan Pham', 'email' => 'lan.pham@example.edu', 'role' => 'editor', 'since' => 'Sep 02'],
            ['name' => 'Huy Le', 'email' => 'huy.le@example.edu', 'role' => 'editor', 'since' => 'Sep 05'],
            ['name' => 'An Vo', 'email' => 'an.vo@example.edu', 'role' => 'viewer', 'since' => 'Oct 01'],
        ];
    }

    public static function adminUsers(): array
    {
        return [
            ['name' => 'Minh Tran', 'email' => 'minh.tran@example.edu', 'role' => 'user', 'projects' => 3, 'last' => 'Today, 09:05', 'locked' => false],
            ['name' => 'Lan Pham', 'email' => 'lan.pham@example.edu', 'role' => 'user', 'projects' => 2, 'last' => 'Today, 08:41', 'locked' => false],
            ['name' => 'Huy Le', 'email' => 'huy.le@example.edu', 'role' => 'user', 'projects' => 1, 'last' => 'Yesterday', 'locked' => false],
            ['name' => 'An Vo', 'email' => 'an.vo@example.edu', 'role' => 'user', 'projects' => 2, 'last' => 'Oct 12', 'locked' => true],
            ['name' => 'Admin Ops', 'email' => 'admin@example.edu', 'role' => 'admin', 'projects' => 0, 'last' => 'Today, 07:50', 'locked' => false],
        ];
    }

    /**
     * Audit log for the administrator (UC35, FR35, BR36): audit_logs rows as GET /admin/audit-logs returns them, newest
     * first. Metadata only: who (null = the system), action, type and id of the object, when, IP. The titles and the old
     * and new values stay in the table but never leave the server for this page. Times follow the mockup's fake "now".
     */
    public static function audit(): array
    {
        $rows = [
            ['2026-10-19T10:31', 'Minh Tran', 'task.completed', 'task', 1042, '203.0.113.24'],
            ['2026-10-19T10:12', 'Minh Tran', 'task.updated', 'task', 1042, '203.0.113.24'],
            ['2026-10-19T09:12', null, 'task.created', 'task', 1051, null],
            ['2026-10-19T09:05', 'Minh Tran', 'time_block.deleted', 'time_block', 388, '203.0.113.24'],
            ['2026-10-19T08:40', 'Lan Pham', 'task.deleted', 'task', 1030, '198.51.100.7'],
            ['2026-10-18T21:10', 'Minh Tran', 'import.csv', 'project', 12, '203.0.113.24'],
            ['2026-10-18T20:30', 'Lan Pham', 'task.created', 'task', 1049, '198.51.100.7'],
            ['2026-10-18T17:40', 'Lan Pham', 'member.role_changed', 'project_member', 57, '198.51.100.7'],
            ['2026-10-18T11:05', 'Huy Le', 'page.updated', 'page', 204, '192.0.2.88'],
            ['2026-10-17T16:05', 'Huy Le', 'task.deleted', 'task', 1021, '192.0.2.88'],
            ['2026-10-17T11:20', 'Admin Ops', 'user.locked', 'user', 4, '203.0.113.9'],
            ['2026-10-17T09:00', 'Minh Tran', 'calendar_source.created', 'calendar_source', 9, '203.0.113.24'],
            ['2026-10-16T21:05', 'Huy Le', 'task.completed', 'task', 1017, '192.0.2.88'],
            ['2026-10-16T14:22', 'Lan Pham', 'comment.deleted', 'comment', 662, '198.51.100.7'],
            ['2026-10-15T19:00', 'Minh Tran', 'member.role_changed', 'project_member', 58, '203.0.113.24'],
            ['2026-10-15T08:30', 'Minh Tran', 'task.updated', 'task', 1001, '203.0.113.24'],
            ['2026-10-14T16:00', 'Minh Tran', 'message.created', 'message', 77, '203.0.113.24'],
            ['2026-10-14T09:47', 'Admin Ops', 'user.unlocked', 'user', 6, '203.0.113.9'],
            ['2026-10-13T11:20', 'Huy Le', 'attachment.created', 'attachment', 310, '192.0.2.88'],
            ['2026-10-13T09:10', 'Minh Tran', 'member.removed', 'project_member', 52, '203.0.113.24'],
            ['2026-10-13T08:02', null, 'task.created', 'task', 998, null],
            ['2026-10-12T22:15', 'Lan Pham', 'task.restored', 'task', 990, '198.51.100.7'],
            ['2026-10-12T15:30', 'Lan Pham', 'project.created', 'project', 13, '198.51.100.7'],
            ['2026-10-12T10:44', 'Huy Le', 'calendar_source.deleted', 'calendar_source', 7, '192.0.2.88'],
            ['2026-10-11T18:30', 'Huy Le', 'page.deleted', 'page', 198, '192.0.2.88'],
            ['2026-10-10T12:00', 'Minh Tran', 'member.invited', 'project_member', 61, '203.0.113.24'],
            ['2026-10-09T20:18', 'An Vo', 'task.updated', 'task', 973, '198.51.100.31'],
            ['2026-10-08T07:50', 'Admin Ops', 'user.locked', 'user', 3, '203.0.113.9'],
        ];

        return array_map(fn ($r) => ['id' => 'l'.$r[4].substr($r[0], -5, 2).substr($r[0], -2), 'at' => $r[0], 'user' => $r[1], 'action' => $r[2], 'type' => $r[3], 'oid' => $r[4], 'ip' => $r[5]], $rows);
    }

    public static function emailAddress(): string
    {
        return 'k7x2m9qa4tf8@in.kairo.example';
    }

    public static function exportUrl(): string
    {
        return 'https://kairo.example/calendar/7Hq2vN0Xk4pRm9TcBw1sYdE6uLj3AaZf.ics';
    }
}
