# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

Primary: university students. Two personas from the project report (Chapter 1) stand for the audience:

- **Minh, third-year student.** Has a timetable and exam schedule on the school's system, receives emails reminding him of submission deadlines, and works on a group project. Every morning he needs to see what is on today, which deadlines are close, and which hours are still free.
- **Lan, group-project leader.** Splits work among teammates and tracks who is doing what and in which status. Needs to assign work and read a Kanban board.

Secondary roles in the product: project members (editor, viewer) and an administrator who manages accounts and reads the audit log. Used mostly on a desktop browser at a desk, in short daily planning sessions.

## Product Purpose

A web app that manages tasks and plans the day by time slot in one place. Work arrives from three sources (typed in, calendar events from `.ics` links, forwarded emails) into one **Inbox**. The user classifies each item, attaches it to a project, tracks its status, and drags it into the right hour of the day. Success: the user can answer "what is today, what is due, and when will I do it" in one screen, and nothing from the school calendar or email is copied over by hand.

## Positioning

The chain **outside source (calendar link, email) -> Inbox -> status -> time slot** inside one application. Surveyed products cover parts of it (Asana: projects and email-to-task; Super Productivity: time slots and `.ics`; Vikunja: clean project model; ClickUp: everything but heavy). None connects the whole chain. Two ideas a neighbour could not copy cheaply: a deadline (when it must be done) is kept separate from time blocks (when I will work on it, possibly several per task), and read-only busy time from external calendars is always visible while planning.

## Operating Context

- School calendar and exam schedule arrive as `.ics` subscription links (for example an LMS export or a Coursera calendar); the link itself is a secret.
- Deadline emails are forwarded to a personal receiving address that belongs to the user.
- The user's plan can be exported one-way as a secret `.ics` link that Google Calendar subscribes to.
- Weekly rhythm: Inbox triage, planning the day or week, doing the work, marking done. Project work follows `todo -> in_progress -> review -> done`.
- Built as a university course project (PHP backend required; MVC; server-side permission checks), demonstrated locally.

## Capabilities and Constraints

- Statuses are fixed: `inbox`, `todo`, `in_progress`, `review`, `done`. Project tasks must pass through `review`; personal tasks may skip it. No custom columns.
- Project roles: owner, editor, viewer. One owner per project. Personal tasks are visible only to their assignee. The administrator never reads other people's task content.
- Overlapping a time block with busy time or another block warns but never blocks.
- External `.ics` events are read-only; an event can be converted into exactly one task. Sync window: 7 days back to 90 days ahead.
- Every drag-and-drop action needs a form-based alternative.
- Stack (existing codebase): Laravel 13 on PHP 8.4, Blade, Tailwind CSS 4, Alpine.js, FullCalendar 6.x for the time grid, MySQL.
- Terminology: Inbox, Today, Week, Project, Task, Subtask, Time block, Busy block, Calendar source, Planned / Available hours.
- Undecided: light theme, mobile and responsive behaviour, final product name.

## Brand Commitments

- Working name: **Kairo**. Proposed by the assistant at the owner's request ("a short name in the style of Notion, Jira, Trello, Linear"); **not confirmed**. Treat as a placeholder that must be easy to change.
- Binding for the current stage, stated by the owner: **dark theme is the default** (a light theme comes later); **interface copy is in English**; the mockup stage targets **desktop only**.
- No logo, brand colours, or voice have been chosen. Reference taken: one product only (Linear, for information density and restraint), without copying it.

## Evidence on Hand

- Full design documents: `docs/chapter_01_overview.md` to `docs/chapter_03_implementation.md` (requirements, use cases, ERD, flows, screen list, wireframe), and the survey report `docs/bao_cao_khao_sat_ung_dung_lien_quan.md`.
- Survey notes and screenshots of Vikunja, Super Productivity, Asana, FullCalendar under `docs/assets/<app>/`.
- Not available and not to be invented: real users, testimonials, benchmarks, pricing, logo, deployed environment. All demonstration data is synthetic and must be labelled so.

## Product Principles

1. **Everything enters through the Inbox.** No source writes straight into a plan; the user decides what an item becomes.
2. **A deadline is not a work slot.** Show when something is due and when it will be done as two different things.
3. **Busy time is fact.** Calendar events from outside are always shown, read-only, where the user plans.
4. **Warn, do not block.** Overlaps and overload are surfaced clearly; the user stays in control.
5. **Failures keep the past.** A failed sync or a rejected email leaves existing data untouched and says what went wrong, without exposing secrets.

## Accessibility & Inclusion

Required by the course brief: labelled form fields, sufficient contrast (the dark theme must meet it), keyboard operation for the main flows, status and source never conveyed by colour alone, and a non-drag alternative for every drag action. Mobile and touch targets are deferred with the mobile stage.
