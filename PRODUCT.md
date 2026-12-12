# Product

<!-- impeccable:product-schema 1 -->

## Platform

web (responsive: desktop first; tablet 768–1023px and phone below 768px are supported, 375×812 is the phone reference)

## Users

Primary: university students, starting with one university (UIT). Two personas from the project report (Chapter 1) stand for the audience:

- **Minh, third-year student.** His deadlines are spread over Moodle, school email and the group chat. He knows something is due on Friday but not when he will do it. Every morning he needs to see what is on today, which deadlines are close, and which hours are still free.
- **Lan, group-project leader.** Splits work among 4–7 teammates (today in a Google Sheet and Zalo), tracks who is doing what, and at the end of term must prove who contributed what. Teammates sometimes delete or overwrite content by mistake.

Later, secondary: lecturers who need contribution data to grade individuals in a group (read-only).

Roles in the product: project members (owner, editor, commenter, viewer), task collaborators, and an administrator who manages accounts and reads the audit log. Planning happens mostly on a laptop in short daily sessions; quick checks, completing a task, replying to a comment and reading a meeting summary happen on a phone.

## Product Purpose

A web app that manages tasks and plans the day by time slot in one place, used by real student groups (deployed at `kairo-mail.tech`), not only a course demo. Work arrives from several sources (typed in, calendar events from `.ics` links such as the Moodle export or from Google Calendar, forwarded emails, CSV import, an AI assistant through MCP) straight into **My tasks**; the Inbox is a notification box that reports each arrival. The user plans the day in Planner, drags work into hours on Schedule, tracks it in projects, logs time, and runs meetings whose AI summaries become tasks. For groups, every important change is recorded so it can be undone, restored, versioned and turned into a contribution report.

Success: the user can answer "what is today, what is due, and when will I do it" in one screen; nothing from the school calendar or email is copied over by hand; a group leader never loses work to a mistake and can show who did what.

## Positioning

One line: **Kairo helps students never miss a deadline and helps project groups see clearly who did what.**

The working frame is Asana's (layout, sizes, navigation, task panel, views), recoloured as Kairo. Three differentiators on top of it:

1. **Moodle `.ics` / Google Calendar / email → My tasks → time slot.** Paste one Moodle calendar link and the whole term's deadlines arrive; forward an email and it becomes a task; then plan it into an hour. A deadline (when it must be done) is kept separate from time blocks (when I will work on it, possibly several per task), and read-only busy time from external calendars is always visible while planning. Due dates can be written back to the user's Google Calendar.
2. **Transparent groups through the audit trail.** Undo right after a mistake, History per task, Version History per page and meeting summary, project Activity, a Trash that keeps items for 30 days, and a Contribution report that can be exported as evidence.
3. **Meetings and an AI assistant that act on the same data.** Meet transcripts and in-app recordings become summaries with suggested tasks; an MCP server lets Claude and other assistants read and change tasks, pages and schedules with the user's own permissions.

## Operating Context

- The school's Moodle exports its calendar as an `.ics` subscription link (checked); this is the main entry point. Google calendars connect through the Calendar API (read events in, write due dates out). The `.ics` link itself is a secret.
- Deadline emails are forwarded to a personal receiving address; each project the user can edit also has its own address (`token+p<id>`).
- Weekly rhythm: new work lands in My tasks (the Inbox only notifies), planning the day or week, doing the work (a timer and the dock show what is under way), marking done, submitting the weekly timesheet. Project work moves across sections on the board.
- Built as a university course project (PHP backend required; MVC; server-side permission checks), deployed on a VPS for real groups.

## Capabilities and Constraints

- Statuses are fixed: `todo`, `done`. Project boards are organised by sections, not by extra statuses. Done reads green (Asana), primary actions read blue.
- A task assigned to someone goes straight to the top section of their My tasks; their Inbox gets a row. No Accept or Decline.
- Project views (tabs): Overview, List, Board, Gantt, Calendar, Dashboard, Documents, Messages, Meetings, Timesheets, Workload, Embed, Page. Add, remove, rename, reorder; view options are personal until **Save view**.
- Planner (plan the day) and Schedule (time grid, Day / Week / Month, full 00:00–24:00 day with lunch break) are separate pages.
- Time: estimates, actual time, timer, weekly timesheets with submit and review, hourly rates and project budget (money visible to the owner only).
- Pages: rich text (Tiptap), no real-time co-editing; Version History groups autosaves per author in 30-minute windows and can restore.
- Bulk actions on selected tasks and documents (floating bar), right-click menus on tasks, tabs, sidebar projects; every drag action has a form-based alternative.
- Import CSV (preview, mapping, one undoable batch); Export CSV. Projects can be saved as templates.
- Notifications: deadline reminders within working hours, a morning "Your day" email, batched mentions; Out of office.
- Overlapping a time block with busy time or another block warns but never blocks. External events are read-only; an event converts into exactly one task.
- Stack: Laravel 13 on PHP 8.4, Blade, Tailwind CSS 4, Alpine.js, FullCalendar 6 for the time grid, Tiptap for pages, MySQL 8. MCP server through Laravel Passport OAuth.
- Terminology: Inbox, My tasks, Planner, Schedule, Project, Section, Task, Subtask, Milestone, Time block, Busy block, Calendar source, Planned / Available hours, Timesheet, Meeting, Page, History, Version History, Activity, Trash, Contribution.

## Brand Commitments

- Name: **Kairo** (in use; domain `kairo-mail.tech`). Mark: three stacked rounded bars (orange, blue, teal) in `public/favicon.svg` and on the sign-in card.
- Binding: **Light, Dark and System themes**, default System, stored in the browser (`kairo.theme`); Dark is neutral grey like Notion (no blue cast), Light is near-white with a faint cool tint; one blue accent in both. **Interface copy is in English.** Times are 24-hour (18:00) and date inputs use Kairo's own picker (`x-date-field`), never the browser's.
- Layout and sizes follow Asana (buttons and toolbars 28px with 12px text, list rows 36px, sidebar items 32px, page header 80px); colours, type and tokens are Kairo's (`resources/css/app.css`, documented in `DESIGN.md`). Font: Atkinson Hyperlegible Next. Projects pick one of 16 colours (`--r1..--r16`, Asana's order).
- Every screen works on desktop and phone; desktop (≥ 1024px) is the reference and must not change when phone or tablet layouts are adjusted.

## Evidence on Hand

- Business rules and use cases per module: `docs/agent/nghiep-vu/` (16 modules); shared decisions: `docs/agent/quyet-dinh.md`; the course brief `docs/agent/de-bai.md`.
- Design system: `DESIGN.md` and the tokens in `resources/css/app.css`; shared Blade components in `resources/views/components/` and `resources/views/shared/`.
- Not available and not to be invented: testimonials, benchmarks, pricing. All demonstration data is synthetic and must be labelled so.

## Product Principles

1. **Everything enters My tasks, and the Inbox tells you.** New items land in My tasks and the user plans the day; only a timed event from a Task calendar arrives with its own time block. The Inbox only reports what arrived.
2. **A deadline is not a work slot.** Show when something is due and when it will be done as two different things.
3. **Busy time is fact.** Calendar events from outside are always shown, read-only, where the user plans.
4. **Warn, do not block.** Overlaps and overload are surfaced clearly; the user stays in control.
5. **Nothing is lost silently.** Deletes can be undone, changes have history, and who did what is visible to the group.
6. **Failures keep the past.** A failed sync or a rejected email leaves existing data untouched and says what went wrong, without exposing secrets.

## Accessibility & Inclusion

Required by the course brief and checked in CI (axe, WCAG 2.1 A/AA, both themes): labelled form fields, sufficient contrast in Light and Dark, keyboard operation for the main flows, status and source never conveyed by colour alone, a non-drag alternative for every drag action, and touch targets of at least 44px on touch screens. Inputs are 16px on phones so iOS does not zoom.
