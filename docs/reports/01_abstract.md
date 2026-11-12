# Abstract

[Tóm tắt bằng tiếng Anh, khoảng 1/3–1/2 trang A4: problem, solution, main features, architecture/technologies, results. Bản nháp bên dưới; phần kết quả viết khi hoàn thành.]

**Problem.** University students receive work from many separate places: the school timetable and exam schedule, deadline emails, group projects and personal to-dos. Existing tools cover only part of the chain: project tools track status but do not plan hours, personal planners plan hours but lack projects and email intake.

**Solution.** Kairo connects the whole chain in one web application: outside sources (`.ics` calendar links, forwarded emails, manual entry) → Inbox → project and status → time blocks in the day. A deadline (when work must be done) is kept separate from time blocks (when the user will work on it), and busy time from external calendars is always visible while planning.

**Main features.** Inbox and task classification; projects with owner, editor and viewer roles, comments and topic messages; List, Board, Calendar, Timeline and Dashboard views; drag-and-drop day and week planning with missed-block handling; `.ics` import and export; email-to-task; email reminders; an audit trail with undo, trash and per-member contribution reports; an administration area for accounts and audit logs.

**Architecture and technologies.** PHP 8.3+ (developed on 8.4) and Laravel 13 following MVC with a Service layer, MySQL 8.4, Blade, Tailwind CSS, Alpine.js and FullCalendar; permissions are enforced on the server with Laravel Policies.

**Results.** [To be written after implementation and testing.]
