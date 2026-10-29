@php
    $u = fn (string $s) => url('/mockup/' . $s);
    $groups = [
        'Planning' => [
            ['schedule', 'Schedule: Day', 'Waiting list plus hour grid, Planned / Available, busy classes, overlap warning, drag and drop'],
            ['schedule?view=week', 'Schedule: Week', 'Seven days, per-day totals, all-day row'],
            ['schedule?convert', 'Convert an event to a task', 'Schedule with a busy event selected'],
            ['schedule', 'Top bar: Calendars drawer', 'On every screen: calendars drawer with one tab per source and a switch to send its new events to the Inbox'],
            ['inbox', 'Inbox', 'Filter by calendar, email or assigned to me; sort; delete what is not a task'],
            ['my-tasks', 'My tasks: List', 'Tabs (+, rename, remove, drag), filter, sort and group by field, Options panel (Export CSV), columns, subtasks in the list, drag to reorder'],
            ['my-tasks?view=board', 'My tasks: Board', 'One column per section or per option of a single-select field, drag between columns'],
            ['my-tasks', 'Fields', 'Personal fields Course and Labels; + at the end of the header adds a field or one from the library'],
            ['task', 'Task details', 'Side panel: Mark complete, due date, project and its section, fields, subtasks with due date and assignee, files'],
        ],
        'Projects' => [
            ['projects', 'Projects', 'List, role, progress, archived (read-only)'],
            ['project', 'Project: List', 'Sections, assignee, due date, Sprint field; changes stay yours until Save view'],
            ['project?view=board', 'Project: Board', 'Sections as columns (one to start, add your own), or group by Sprint; drag cards between columns'],
            ['project', 'Project: Share', 'Share button next to the avatars: invite by email or invite link, pending invitations, roles, remove'],
            ['project', 'Project: Activity', 'Clock button at the top of a project: side panel, filter by person, Restore what others deleted, Undo import'],
            ['project', 'Project: Import and Export CSV', 'In the Options panel: Import CSV opens a two-column dialog with a preview; Export CSV asks Rows, Columns, Include subtasks'],
            ['project?view=dashboard', 'Project: Dashboard and Contribution', 'Contribution table, Activity of a person, Export CSV, Export evidence'],
            ['evidence', 'Contribution evidence', 'Printable page of the Contribution table, saved as PDF by the browser'],
            ['trash', 'Trash', 'One per person, in the sidebar: what you deleted anywhere, filter by place, Restore'],
        ],
        'Settings (account menu, five tabs)' => [
            ['profile', 'Profile and working hours', 'Time zone, days you work and hours per day'],
            ['sources', 'Calendar sources', 'Add, color, sync, failure state'],
            ['email', 'Inbox address', 'Private address, regenerate, recent emails'],
            ['export', 'Calendar export', 'Private .ics link for Google Calendar'],
            ['reminders', 'Notifications', 'Four due date reminders, Your day email, mentions and replies, test email; only during working hours'],
        ],
        'Account and admin' => [
            ['admin-users', 'Admin: Users', 'Lock and unlock accounts'],
            ['audit', 'Admin: Audit log', 'Filterable, read-only'],
        ],
        'Entry and states' => [
            ['login', 'Sign in', ''],
            ['onboarding', 'Getting started', 'First sign-in guide: working hours, .ics link, first task planned; Skip and Skip all'],
            ['register', 'Create account', 'With a field error'],
            ['invite', 'Project invitation', 'Join page of an email invitation or invite link; eight outcomes'],
            ['errors', 'Error pages', '403, 404, 419, 500'],
            ['states', 'Empty, loading, error states', 'Empty Inbox, no sources, skeleton, sync failure, overlap'],
        ],
    ];
    // User stories of docs Chapter 2 (section 2.1.2) and where to see each one in the mockup.
    $coverage = [
        ['US01', 'Add a task', 'Add task button or row in a My tasks / project section'],
        ['US02', 'Subtasks with their own due date and person', 'Task details, project List (rows under the task)'],
        ['US03', 'Milestones and dependencies', 'Add task > Milestone, Task details (Dependencies), project Timeline'],
        ['US04', 'Sort out the Inbox', 'Inbox (Filter, Sort, Convert to task)'],
        ['US05', 'Tasks assigned to me arrive in Inbox', 'Inbox (Assigned to me)'],
        ['US06', 'All my tasks in one place', 'My tasks: List, Board, sections, Planned column'],
        ['US07', 'Drag cards between sections', 'Project: Board'],
        ['US08', 'Search and filter tasks', 'My tasks / project: Filter, search'],
        ['US09', 'Sort tasks by course or topic', 'Fields Course and Labels: columns, Task details, Filter and Group'],
        ['US10', 'Several saved views', 'Tabs, + menu, Options, Save view (project)'],
        ['US11', 'Tasks on a calendar', 'Calendar tab (Week, Month, No date tray)'],
        ['US12', 'Timeline with dependencies', 'Project: Timeline'],
        ['US13', 'Create a project, invite members', 'Projects, Project: Share'],
        ['US14', 'Find and star projects', 'Projects page, sidebar Starred'],
        ['US15', 'Comment on a task, @mention', 'Task details of a project task (Comments)'],
        ['US16', 'Messages to the whole team', 'Project: Messages'],
        ['US17', 'Files, links and pages in one place', 'Documents tab, Page tab'],
        ['US18', 'Drag a task into a time slot', 'Schedule (Day, Week), Due row'],
        ['US19', 'Move or resize a block', 'Schedule (Day, Week); first free slot button'],
        ['US20', 'Planned / Available hours', 'Schedule (Day, Week), Profile and working hours'],
        ['US21', 'Missed blocks', 'Schedule (missed bar, Reschedule all), My tasks Planned column'],
        ['US22', 'What I planned for right now', 'Top bar on every screen: countdown of the block under way, or the next one'],
        ['US23', 'Add an .ics link', 'Calendar sources (form, error), calendar drawer'],
        ['US24', 'Convert an event to a task', 'Schedule (Convert to task), Inbox (calendar events arrive there)'],
        ['US25', 'Email becomes a task', 'Inbox address, Inbox'],
        ['US26', 'Plan in Google Calendar', 'Calendar export'],
        ['US27', 'Reminders, Your day and mention emails', 'Settings: Notifications, Profile and working hours'],
        ['US28', 'Dashboards', 'My tasks / project: Dashboard'],
        ['US29', 'Lock accounts, read the log', 'Admin: Users, Admin: Audit log'],
        ['US30', 'First-run guide', 'Getting started'],
        ['US31', 'Export tasks to CSV', 'My tasks / project List: Options > Export CSV'],
        ['US32', 'Import tasks from CSV', 'Project: Options > Import CSV'],
        ['US33', 'Join by an invitation', 'Project: Share, Project invitation'],
        ['US34', 'Undo a delete', 'My tasks (delete a task, toast Undo), Inbox'],
        ['US35', 'History of a task or page', 'Task details (History tab), project Page (History button)'],
        ['US36', 'Everything that changed in a project', 'Project: Activity'],
        ['US37', 'Find what was deleted', 'Trash'],
        ['US38', 'Evidence of who did what', 'Project: Dashboard (Contribution), Contribution evidence'],
        ['NFR09', 'Non-drag alternative', 'Waiting list schedule button, Task details form'],
        ['NFR10', 'Friendly errors', 'Error pages'],
    ];
@endphp
<!DOCTYPE html>
<html lang="en" data-theme="dark" class="min-h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mockup screens · {{ config('app.name', 'Kairo') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-bg text-fg">
<main class="max-w-[1120px] mx-auto px-8 py-10">
    <div class="flex items-center gap-3 mb-1">
        <svg width="26" height="26" viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="3" width="13" height="5" rx="1.5" fill="var(--r1)"/><rect x="2" y="10" width="20" height="5" rx="1.5" fill="var(--accent)"/><rect x="8" y="17" width="14" height="4" rx="1.5" fill="var(--r4)"/></svg>
        <h1 class="text-2xl font-semibold tracking-tight">{{ config('app.name', 'Kairo') }} mockup</h1>
    </div>
    <p class="text-fg-3 text-[13px] max-w-[70ch]">Desktop, dark theme, English copy, synthetic data. “Kairo” is a placeholder name. Nothing here saves; the time grid and the Board are interactive so you can feel the main flows.</p>

    <div class="mt-9 grid grid-cols-[minmax(0,1fr)_minmax(0,1fr)] gap-x-12 gap-y-8">
        @foreach ($groups as $name => $items)
            <section>
                <h2 class="text-[11px] font-bold tracking-wider uppercase text-fg-3 mb-2">{{ $name }}</h2>
                <ul class="flex flex-col">
                    @foreach ($items as [$slug, $label, $note])
                        <li><a href="{{ $u($slug) }}" class="row-hover flex items-baseline gap-3 py-2 border-b border-line">
                            <span class="font-semibold text-accent-text">{{ $label }}</span>
                            <span class="text-[12px] text-fg-3 truncate">{{ $note }}</span>
                            <span class="ml-auto text-[12px] text-fg-3 num shrink-0">/mockup/{{ $slug }}</span>
                        </a></li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    </div>

    <section class="mt-12" aria-label="Feature coverage">
        <h2 class="text-[15px] font-semibold mb-1">Does it cover the features? Requirement to screen</h2>
        <p class="text-fg-3 text-[13px] mb-3">From Chapter 2. If a row is missing or wrong, tell me the code.</p>
        <table class="tbl">
            <thead><tr><th class="w-24">Code</th><th>Requirement</th><th>Where to see it</th></tr></thead>
            <tbody>
                @foreach ($coverage as [$code, $req, $where])
                    <tr><td class="num font-semibold">{{ $code }}</td><td>{{ $req }}</td><td class="text-fg-2">{{ $where }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </section>
</main>
</body>
</html>
