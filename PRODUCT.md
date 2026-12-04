# Product

<!-- impeccable:product-schema 1 -->

## Platform

web (responsive: desktop and mobile browser)

## Users

Primary: university students, starting with one university (UIT). Two personas from the project report (Chapter 1) stand for the audience:

- **Minh, third-year student.** His deadlines are spread over Moodle, school email and the group chat. He knows something is due on Friday but not when he will do it. Every morning he needs to see what is on today, which deadlines are close, and which hours are still free.
- **Lan, group-project leader.** Splits work among 4–7 teammates (today in a Google Sheet and Zalo), tracks who is doing what, and at the end of term must prove who contributed what. Teammates sometimes delete or overwrite content by mistake.

Later, secondary: lecturers who need contribution data to grade individuals in a group (read-only).

Roles in the product: project members (owner, editor, viewer) and an administrator who manages accounts and reads the audit log. Planning happens mostly on a laptop in short daily sessions; quick checks happen on a phone.

## Product Purpose

A web app that manages tasks and plans the day by time slot in one place, aimed at real users (students and project groups), not only a course demo. Work arrives from three sources (typed in, calendar events from `.ics` links such as the Moodle calendar export, forwarded emails) straight into **My tasks** (the Inbox is a notification box that reports each arrival). The user plans the day, attaches items to a project, tracks them, and drags them into the right hour of the day. For groups, every important change is recorded so it can be undone, restored, and turned into a contribution report.

Success: the user can answer "what is today, what is due, and when will I do it" in one screen; nothing from the school calendar or email is copied over by hand; a group leader never loses work to a mistake and can show who did what.

## Positioning

One line: **Kairo helps students never miss a deadline and helps project groups see clearly who did what.**

Two differentiators:

1. **Moodle `.ics` / email -> My tasks -> time slot.** Paste one Moodle calendar link and the whole term's deadlines arrive; forward an email and it becomes a task in My tasks, or straight in a project through that project's address; then drag it into an hour. Surveyed products cover parts of the chain (Asana: projects and email-to-task; Super Productivity: time slots and `.ics`; Vikunja: clean project model; ClickUp: everything but heavy). None connects the whole chain. A deadline (when it must be done) is kept separate from time blocks (when I will work on it, possibly several per task), and read-only busy time from external calendars is always visible while planning.
2. **Transparent groups through the audit trail.** Undo right after a mistake, a History tab per task and page, project Activity, a Trash that keeps items for 30 days, and a Contribution report in the project dashboard that can be exported as evidence.

Project Messages stay: in a Zalo group, a leader's announcement scrolls away under chatter; here each topic is its own thread with replies below, traceable through the audit trail.

## Operating Context

- The school's Moodle exports its calendar as an `.ics` subscription link (checked); this is the main entry point. Other calendars (exam schedule, Coursera) arrive the same way. The link itself is a secret.
- Deadline emails are forwarded to a personal receiving address that belongs to the user; each project the user can edit also has its own address (`token+p<id>`).
- The user's plan can be exported one-way as a secret `.ics` link that Google Calendar subscribes to (the cheapest way to get reminders on a phone).
- Weekly rhythm: new work lands in My tasks (the Inbox only notifies), planning the day or week, doing the work, marking done. Project work moves across sections on the board.
- Built as a university course project (PHP backend required; MVC; server-side permission checks), and deployed online so real groups can use it.

## Capabilities and Constraints

- Statuses are fixed: `todo`, `done`. Project boards are organised by sections (for example To do / In progress / Review / Done), not by extra statuses. No custom statuses.
- A task assigned to someone goes straight to the top section of their My tasks as `todo`; their Inbox gets an "X assigned you this task" row (none when they assign it to themselves). No Accept or Decline.
- Project roles: owner, editor, viewer. One owner per project. Invite by any email address or by an invite link; a person without an account joins the project right after signing up. Personal tasks are visible only to their assignee. The administrator never reads other people's task content.
- Schedule has Day and Week modes only; the month view lives in the Calendar tab.
- Views: add, remove, rename, reorder; options (filter, sort, group, columns). In a project, view changes are temporary and personal until **Save view**; **Revert** drops them.
- Import CSV into a project (preview, column mapping, row errors; the whole import is one batch that can be undone). Export CSV of the current filtered list and of the Contribution table (UTF-8 with BOM). No built-in templates: people save a project they have set up as their own template (sections, fields, saved views, milestones) and a field as a saved field, then reuse them.
- Notifications: four deadline reminders, sent only within working hours; a morning email "Your day"; @mentions and replies batched at most every 2 hours. No pause, no frequency picker.
- Pages: no real-time co-editing; show "X is editing" and recover older versions through the audit trail.
- Dependencies: drag to connect on the Timeline; a "Blocked by" field in the task panel is the non-drag alternative.
- Overlapping a time block with busy time or another block warns but never blocks.
- External `.ics` events are read-only; an event can be converted into exactly one task. Sync window: 7 days back to 90 days ahead.
- Every drag-and-drop action needs a form-based alternative.
- Stack (existing codebase): Laravel 13 on PHP 8.4, Blade, Tailwind CSS 4, Alpine.js, FullCalendar 6.x for the time grid, MySQL 8.
- Terminology: Inbox, Today, Week, Project, Section, Task, Subtask, Time block, Busy block, Calendar source, Planned / Available hours, History, Activity, Trash, Contribution.
- Undecided: light theme (not built: `data-theme="dark"` is fixed and no light override exists), final product name (decide before buying a domain).

## Brand Commitments

- Working name: **Kairo**. Proposed by the assistant at the owner's request ("a short name in the style of Notion, Jira, Trello, Linear"); **not confirmed**. Treat as a placeholder that must be easy to change.
- Binding: **dark theme is the only theme today** (a light theme may come later by overriding the tokens in `resources/css/app.css`); **interface copy is in English**; every screen works on desktop and mobile, with most care on Today, Inbox and task detail.
- No logo or voice has been chosen: the shell shows the name as plain text, `public/favicon.svg` is the three-bar mark (`public/favicon.ico` is still empty), and `application-logo` is still Laravel's default mark. A working colour system exists as tokens in `resources/css/app.css` (neutral hue 225, blue accent hue 248, Atkinson Hyperlegible Next font) but is not a confirmed brand palette. Reference taken: one product only (Linear, for information density and restraint), without copying it.

## Evidence on Hand

- Design documents: `docs/notes/reports/02_chuong_1_tong_quan.md` to `docs/notes/reports/04_chuong_3_cai_dat.md` (requirements, use cases, ERD, flows, screen list, wireframe); the course brief `docs/project_requirement.md`.
- Decisions already made: `docs/decision.md`.
- Shared Blade views of My tasks and projects under `resources/views/shared/` (the static mockup was removed on 2026-11-17).
- Not available and not to be invented: real users, testimonials, benchmarks, pricing, logo. All demonstration data is synthetic and must be labelled so.

## Product Principles

1. **Everything enters My tasks, and the Inbox tells you.** New items land in My tasks and the user plans the day; only a timed event from a Task calendar arrives with its own time block. The Inbox (Asana-style notifications) only reports what arrived.
2. **A deadline is not a work slot.** Show when something is due and when it will be done as two different things.
3. **Busy time is fact.** Calendar events from outside are always shown, read-only, where the user plans.
4. **Warn, do not block.** Overlaps and overload are surfaced clearly; the user stays in control.
5. **Nothing is lost silently.** Deletes can be undone, changes have history, and who did what is visible to the group.
6. **Failures keep the past.** A failed sync or a rejected email leaves existing data untouched and says what went wrong, without exposing secrets.

## Accessibility & Inclusion

Required by the course brief: labelled form fields, sufficient contrast (the dark theme must meet it), keyboard operation for the main flows, status and source never conveyed by colour alone, a non-drag alternative for every drag action, and usable touch targets on mobile.
