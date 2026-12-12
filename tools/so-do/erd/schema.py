# -*- coding: utf-8 -*-
"""
Nguồn dữ liệu duy nhất (Single Source of Truth) cho sơ đồ ERD Kairo.
Đối chiếu 100% với CSDL thực tế MySQL `kairo_solo` và `docs/agent/erd.dbml` (cập nhật 2026-12-02,
bao gồm cả bảng `project_meetings`, các cột mới của `calendar_events` và quan hệ `timers`).

Quy ước học theo mẫu IS201 Working/Studying (Chen + bản số Merise UIT):
- Thực thể (Entity): hình chữ nhật bo góc, tên IN HOA.
- Mối kết hợp (Relationship): hình thoi, tên động từ tiếng Việt ngắn gọn hoặc tên IN HOA cho
  5 bảng kết hợp N-N / 1-N có thuộc tính riêng (PROJECT_MEMBER, PROJECT_RATE, COLLABORATOR,
  DEPENDS_ON, TIMER).
- Thuộc tính (Attribute): hình bầu dục, khóa chính (PK) in đậm + gạch chân; KHÔNG vẽ cột FK.
- Thuộc tính phức hợp (Composite Attribute): dùng cho 5 nhóm cột cài đặt của USER (chuẩn Chen).
- Bản số Merise (min,max): đặt gần thực thể tham gia, cho biết 1 thực thể tham gia tối thiểu
  min, tối đa max lần vào mối kết hợp đó.
"""

from __future__ import annotations

# Bảng màu phân hệ (chỉ dùng khi bật chế độ "Tô màu theo phân hệ" trong HTML; mặc định trắng-đen học thuật)
GROUPS = {
    "tai_khoan": {"label": "Tài khoản & Lịch cá nhân", "color": "#4A6FA5", "bg": "#F1F5FB"},
    "du_an": {"label": "Dự án & Trao đổi", "color": "#3D8B68", "bg": "#EFF8F3"},
    "viec": {"label": "Công việc, Kế hoạch & Chi phí", "color": "#C07628", "bg": "#FDF5EC"},
    "to_chuc": {"label": "Tổ chức việc & Mẫu", "color": "#7D5BA6", "bg": "#F6F2FA"},
    "tai_lieu": {"label": "Tài liệu & Bình luận", "color": "#B3554A", "bg": "#FBF2F1"},
    "tich_hop": {"label": "Lịch ngoài, Cuộc họp & Email", "color": "#2E8699", "bg": "#EFF7F9"},
    "thong_bao": {"label": "Thông báo, Nhắc nhở & Lịch sử", "color": "#646E78", "bg": "#F4F5F7"},
}

# 32 Thực thể chính (tương ứng 32 bảng thực thể trong kairo_solo; 5 bảng trung gian nằm ở RELATIONSHIPS)
ENTITIES = {
    # ---------- 1. Tài khoản & Lịch cá nhân ----------
    "USER": {
        "table": "users",
        "group": "tai_khoan",
        "pk": ["id"],
        "attrs": [
            "name", "email", "email_verified_at", "password", "must_change_password",
            "role", "is_locked", "timezone", "about", "inbox_token",
            "calendar_token", "created_at", "updated_at",
        ],
        "composites": [
            {
                "name": "NhacHan",
                "children": [
                    "remind_day_before", "remind_hour_before", "remind_at_due",
                    "remind_week_before", "daily_digest", "daily_digest_sent_on",
                    "weekly_overdue", "weekly_overdue_sent_on",
                ],
            },
            {
                "name": "ThongBao",
                "children": [
                    "mention_digest", "notify_unblocked", "email_assigned",
                    "email_comments", "email_completed", "inbox_digest_sent_at",
                    "browser_notify", "away_pause", "notify_paused_until",
                ],
            },
            {
                "name": "GioImLang",
                "children": ["quiet_on", "quiet_from", "quiet_to", "quiet_days"],
            },
            {
                "name": "CaiDatTimesheet",
                "children": [
                    "time_tracking", "timesheet_reminder", "timesheet_remind_day",
                    "timesheet_remind_at", "timesheet_prepopulate", "timesheet_reminded_on",
                ],
            },
            {
                "name": "HienThiVaLich",
                "children": [
                    "week_start", "lunch_from", "lunch_to", "day_review", "day_review_on",
                    "compact", "row_numbers", "toast_seconds", "nav", "doc_categories",
                ],
            },
        ],
        "brief_attrs": ["name", "email", "role", "timezone"],
    },
    "USER_EMAIL": {
        "table": "user_emails",
        "group": "tai_khoan",
        "pk": ["id"],
        "attrs": ["email", "verified_at", "created_at", "updated_at"],
    },
    "WORKING_HOUR": {
        "table": "working_hours",
        "group": "tai_khoan",
        "pk": ["id"],
        "attrs": ["weekday", "start_time", "end_time"],
    },
    "AWAY_RANGE": {
        "table": "away_ranges",
        "group": "tai_khoan",
        "pk": ["id"],
        "attrs": ["start_date", "end_date", "created_at", "updated_at"],
    },
    "GOOGLE_CONNECTION": {
        "table": "google_connections",
        "group": "tich_hop",
        "pk": ["id"],
        "attrs": [
            "email", "scopes", "refresh_token", "access_token", "expires_at",
            "needs_reconnect", "push_calendar", "imported_at", "created_at", "updated_at",
        ],
    },
    "PROJECT_TEMPLATE": {
        "table": "project_templates",
        "group": "to_chuc",
        "pk": ["id"],
        "attrs": ["name", "content", "used_at", "created_at", "updated_at"],
    },
    "FIELD_TEMPLATE": {
        "table": "field_templates",
        "group": "to_chuc",
        "pk": ["id"],
        "attrs": ["name", "type", "options", "format", "created_at", "updated_at"],
    },

    # ---------- 2. Dự án & Trao đổi ----------
    "PROJECT": {
        "table": "projects",
        "group": "du_an",
        "pk": ["id"],
        "attrs": [
            "name", "color", "status", "description", "due_date", "archived_at",
            "dependency_shift", "work_days", "time_tracking", "column_access",
            "doc_categories", "created_at", "updated_at", "deleted_at",
        ],
        "brief_attrs": ["name", "status", "due_date", "time_tracking"],
    },
    "PROJECT_INVITATION": {
        "table": "project_invitations",
        "group": "du_an",
        "pk": ["id"],
        "attrs": ["email", "role", "token", "expires_at", "accepted_at", "created_at"],
    },
    "PROJECT_BUDGET": {
        "table": "project_budgets",
        "group": "viec",
        "weak": True,  # 1-1 phụ thuộc PROJECT (PK = project_id)
        "pk": ["project_id"],
        "attrs": [
            "enabled", "kind", "amount", "minutes", "entries", "currency",
            "alert_percent", "alerted", "created_at", "updated_at",
        ],
    },
    "STATUS_UPDATE": {
        "table": "status_updates",
        "group": "du_an",
        "pk": ["id"],
        "attrs": [
            "status", "title", "body", "highlights", "fields",
            "edited_at", "created_at", "updated_at", "deleted_at",
        ],
    },
    "STATUS_DRAFT": {
        "table": "status_drafts",
        "group": "du_an",
        "pk": ["id"],
        "attrs": [
            "status", "title", "body", "highlights", "fields",
            "collaborators", "base_at", "created_at", "updated_at",
        ],
    },
    "MESSAGE": {
        "table": "messages",
        "group": "du_an",
        "pk": ["id"],
        "attrs": [
            "title", "body", "body_text", "mentions", "edited_at",
            "last_activity_at", "created_at", "updated_at", "deleted_at",
        ],
    },

    # ---------- 3. Tổ chức việc & Tài liệu ----------
    "FIELD": {
        "table": "fields",
        "group": "to_chuc",
        "pk": ["id"],
        "attrs": [
            "name", "type", "options", "format", "system_key",
            "position", "edit_access", "editor_ids",
        ],
        "xor_note": "Thuộc đúng 1 trong USER hoặc PROJECT",
    },
    "VIEW": {
        "table": "views",
        "group": "to_chuc",
        "pk": ["id"],
        "attrs": ["name", "type", "config", "position", "is_default"],
        "xor_note": "Thuộc đúng 1 trong USER hoặc PROJECT",
    },
    "PAGE": {
        "table": "pages",
        "group": "tai_lieu",
        "pk": ["id"],
        "attrs": [
            "title", "icon", "content", "content_text", "version", "position",
            "wide", "category", "based_on_id", "created_at", "updated_at", "deleted_at",
        ],
        "brief_attrs": ["title", "version", "category"],
        "xor_note": "Sở hữu bởi đúng 1 trong USER hoặc PROJECT",
    },
    "COMMENT": {
        "table": "comments",
        "group": "tai_lieu",
        "pk": ["id"],
        "attrs": [
            "thread", "quote", "body", "body_text", "mentions",
            "edited_at", "resolved_at", "created_at", "updated_at", "deleted_at",
        ],
        "xor_note": "Gắn vào đúng 1 trong TASK, MESSAGE hoặc PAGE",
    },
    "ATTACHMENT": {
        "table": "attachments",
        "group": "tai_lieu",
        "pk": ["id"],
        "attrs": [
            "attachable_type", "attachable_id", "kind", "inline", "name", "path",
            "url", "size", "mime_type", "category", "created_at", "updated_at", "deleted_at",
        ],
        "morph_note": "Morph (không FK): attachable_type ∈ {task, page, project, user}",
    },

    # ---------- 4. Công việc, Kế hoạch & Chi phí ----------
    "TASK": {
        "table": "tasks",
        "group": "viec",
        "pk": ["id"],
        "attrs": [
            "title", "description", "description_text", "status", "start_date",
            "start_time", "due_at", "repeat", "estimate_minutes", "planned_on",
            "is_milestone", "position", "my_position", "source", "source_ref",
            "field_values", "completed_at", "created_at", "updated_at", "deleted_at",
        ],
        "brief_attrs": ["title", "status", "due_at", "is_milestone"],
    },
    "TIME_BLOCK": {
        "table": "time_blocks",
        "group": "viec",
        "pk": ["id"],
        "attrs": ["start_at", "end_at"],
    },
    "TIME_ENTRY": {
        "table": "time_entries",
        "group": "viec",
        "pk": ["id"],
        "attrs": [
            "minutes", "spent_on", "billable", "description",
            "general", "created_at", "updated_at",
        ],
    },
    "TIMESHEET_SUBMISSION": {
        "table": "timesheet_submissions",
        "group": "viec",
        "pk": ["id"],
        "attrs": ["week", "status", "note", "submitted_at", "reviewed_at", "review_note"],
    },
    "TIMESHEET_ROW": {
        "table": "timesheet_rows",
        "group": "viec",
        "pk": ["id"],
        "attrs": ["week", "removed"],
    },

    # ---------- 5. Tích hợp Lịch, Cuộc họp & Email ----------
    "CALENDAR_SOURCE": {
        "table": "calendar_sources",
        "group": "tich_hop",
        "pk": ["id"],
        "attrs": [
            "name", "url", "google_calendar_id", "color", "kind", "sync_minutes",
            "skip_words", "only_words", "last_synced_at", "last_error",
            "created_at", "updated_at", "deleted_at",
        ],
    },
    "CALENDAR_EVENT": {
        "table": "calendar_events",
        "group": "tich_hop",
        "pk": ["id"],
        "attrs": [
            "uid", "recurrence_id", "title", "start_at", "end_at", "all_day",
            "description", "location", "url", "categories", "organizer",
            "attendees", "attendee_emails", "conference_url", "is_meeting", "hidden_at",
        ],
    },
    "MEETING": {
        "table": "meetings",
        "group": "tich_hop",
        "pk": ["id"],
        "attrs": [
            "source", "external_id", "title", "started_at", "ended_at", "status",
            "error", "attendees", "transcript", "suggestions", "parts",
            "last_chunk_at", "created_at", "updated_at",
        ],
    },
    "PROJECT_MEETING": {
        "table": "project_meetings",
        "group": "tich_hop",
        "pk": ["id"],
        "attrs": [
            "uid", "recurrence_id", "google_event_id", "title", "start_at", "end_at",
            "conference_url", "agenda", "attendees", "attendee_emails",
            "created_at", "updated_at",
        ],
    },
    "INBOUND_EMAIL": {
        "table": "inbound_emails",
        "group": "tich_hop",
        "pk": ["id"],
        "attrs": ["message_id", "subject", "sender", "recipient", "received_at"],
    },

    # ---------- 6. Thông báo, Nhắc nhở & Lịch sử ----------
    "REMINDER_LOG": {
        "table": "reminder_logs",
        "group": "thong_bao",
        "pk": ["id"],
        "attrs": ["stage", "due_at", "sent_at"],
    },
    "MENTION_LOG": {
        "table": "mention_logs",
        "group": "thong_bao",
        "pk": ["id"],
        "attrs": ["mentionable_type", "mentionable_id", "created_at"],
        "morph_note": "Morph (không FK): mentionable_type ∈ {task, page}",
    },
    "INBOX_NOTIFICATION": {
        "table": "inbox_notifications",
        "group": "thong_bao",
        "pk": ["id"],
        "attrs": [
            "type", "data", "read_at", "bookmarked_at",
            "archived_at", "created_at", "updated_at",
        ],
    },
    "AUDIT_LOG": {
        "table": "audit_logs",
        "group": "thong_bao",
        "pk": ["id"],
        "attrs": [
            "action", "auditable_type", "auditable_id", "old_values",
            "new_values", "batch_id", "ip", "user_agent", "created_at",
        ],
        "morph_note": "Morph (không FK): auditable_type ghi tên model thay đổi",
    },
}


# Toàn bộ 70 mối kết hợp (gồm 5 bảng kết hợp N-N / 1-N có thuộc tính riêng + 65 khóa ngoại còn lại)
# Chuẩn Merise (min,max): card_a đặt ở đầu nối cạnh entity a; card_b đặt ở đầu nối cạnh entity b.
RELATIONSHIPS = [
    # --- Nhóm Tài khoản & Lịch cá nhân ---
    {"id": "R_USER_REVIEWER", "label": "Duyệt\ntimesheet", "a": "USER", "card_a": "(0,1)", "b": "USER", "card_b": "(0,n)", "role_a": "được duyệt", "role_b": "người duyệt", "fk": "users.timesheet_reviewer_id"},
    {"id": "R_USER_EMAIL", "label": "Có email phụ", "a": "USER", "card_a": "(0,n)", "b": "USER_EMAIL", "card_b": "(1,1)", "fk": "user_emails.user_id"},
    {"id": "R_USER_WH", "label": "Làm việc theo", "a": "USER", "card_a": "(0,n)", "b": "WORKING_HOUR", "card_b": "(1,1)", "fk": "working_hours.user_id"},
    {"id": "R_USER_AWAY", "label": "Nghỉ phép", "a": "USER", "card_a": "(0,n)", "b": "AWAY_RANGE", "card_b": "(1,1)", "fk": "away_ranges.user_id"},
    {"id": "R_USER_GOOGLE", "label": "Kết nối", "a": "USER", "card_a": "(0,1)", "b": "GOOGLE_CONNECTION", "card_b": "(1,1)", "fk": "google_connections.user_id"},
    {"id": "R_USER_PTPL", "label": "Lưu mẫu DA", "a": "USER", "card_a": "(0,n)", "b": "PROJECT_TEMPLATE", "card_b": "(1,1)", "fk": "project_templates.user_id"},
    {"id": "R_USER_FTPL", "label": "Lưu mẫu trường", "a": "USER", "card_a": "(0,n)", "b": "FIELD_TEMPLATE", "card_b": "(1,1)", "fk": "field_templates.user_id"},

    # --- Nhóm Dự án & Thành viên ---
    {
        "id": "R_PROJ_MEMBER", "label": "PROJECT_MEMBER", "assoc": True, "table": "project_members",
        "a": "USER", "card_a": "(0,n)", "b": "PROJECT", "card_b": "(1,n)",
        "attrs": ["role", "starred", "status_reminder", "status_reminded_on"],
        "fk": "project_members (N-N)",
    },
    {
        "id": "R_PROJ_RATE", "label": "PROJECT_RATE", "assoc": True, "table": "project_rates",
        "a": "USER", "card_a": "(0,n)", "b": "PROJECT", "card_b": "(0,n)",
        "attrs": ["rate", "created_at", "updated_at"],
        "fk": "project_rates (N-N)",
    },
    {"id": "R_INV_PROJ", "label": "Mời vào", "a": "PROJECT", "card_a": "(0,n)", "b": "PROJECT_INVITATION", "card_b": "(1,1)", "fk": "project_invitations.project_id"},
    {"id": "R_INV_USER", "label": "Gửi lời mời", "a": "USER", "card_a": "(0,n)", "b": "PROJECT_INVITATION", "card_b": "(1,1)", "fk": "project_invitations.invited_by"},
    {"id": "R_BUDGET_PROJ", "label": "Có ngân sách", "a": "PROJECT", "card_a": "(0,1)", "b": "PROJECT_BUDGET", "card_b": "(1,1)", "fk": "project_budgets.project_id"},

    # --- Nhóm Trạng thái & Thảo luận ---
    {"id": "R_SU_PROJ", "label": "Cập nhật", "a": "PROJECT", "card_a": "(0,n)", "b": "STATUS_UPDATE", "card_b": "(1,1)", "fk": "status_updates.project_id"},
    {"id": "R_SU_USER", "label": "Đăng bài", "a": "USER", "card_a": "(0,n)", "b": "STATUS_UPDATE", "card_b": "(1,1)", "fk": "status_updates.author_id"},
    {"id": "R_SD_PROJ", "label": "Nháp của", "a": "PROJECT", "card_a": "(0,n)", "b": "STATUS_DRAFT", "card_b": "(1,1)", "fk": "status_drafts.project_id"},
    {"id": "R_SD_USER", "label": "Soạn nháp", "a": "USER", "card_a": "(0,n)", "b": "STATUS_DRAFT", "card_b": "(1,1)", "fk": "status_drafts.author_id"},
    {"id": "R_SD_SU", "label": "Sửa từ", "a": "STATUS_UPDATE", "card_a": "(0,n)", "b": "STATUS_DRAFT", "card_b": "(0,1)", "fk": "status_drafts.update_id"},
    {"id": "R_MSG_PROJ", "label": "Có thảo luận", "a": "PROJECT", "card_a": "(0,n)", "b": "MESSAGE", "card_b": "(1,1)", "fk": "messages.project_id"},
    {"id": "R_MSG_USER", "label": "Viết tin", "a": "USER", "card_a": "(0,n)", "b": "MESSAGE", "card_b": "(1,1)", "fk": "messages.author_id"},

    # --- Nhóm Tổ chức việc (Field, View) ---
    {"id": "R_FLD_PROJ", "label": "Trường DA", "a": "PROJECT", "card_a": "(0,n)", "b": "FIELD", "card_b": "(0,1)", "fk": "fields.project_id"},
    {"id": "R_FLD_USER", "label": "Trường riêng", "a": "USER", "card_a": "(0,n)", "b": "FIELD", "card_b": "(0,1)", "fk": "fields.user_id"},
    {"id": "R_VW_PROJ", "label": "Tab DA", "a": "PROJECT", "card_a": "(0,n)", "b": "VIEW", "card_b": "(0,1)", "fk": "views.project_id"},
    {"id": "R_VW_USER", "label": "Tab riêng", "a": "USER", "card_a": "(0,n)", "b": "VIEW", "card_b": "(0,1)", "fk": "views.user_id"},

    # --- Nhóm Tài liệu & Bình luận ---
    {"id": "R_PAGE_PROJ", "label": "Trang DA", "a": "PROJECT", "card_a": "(0,n)", "b": "PAGE", "card_b": "(0,1)", "fk": "pages.project_id"},
    {"id": "R_PAGE_USER", "label": "Trang riêng", "a": "USER", "card_a": "(0,n)", "b": "PAGE", "card_b": "(0,1)", "fk": "pages.user_id"},
    {"id": "R_PAGE_CREATOR", "label": "Tạo trang", "a": "USER", "card_a": "(0,n)", "b": "PAGE", "card_b": "(1,1)", "fk": "pages.creator_id"},
    {"id": "R_CMT_USER", "label": "Viết BL", "a": "USER", "card_a": "(0,n)", "b": "COMMENT", "card_b": "(1,1)", "fk": "comments.author_id"},
    {"id": "R_CMT_TASK", "label": "BL việc", "a": "TASK", "card_a": "(0,n)", "b": "COMMENT", "card_b": "(0,1)", "fk": "comments.task_id"},
    {"id": "R_CMT_MSG", "label": "Trả lời tin", "a": "MESSAGE", "card_a": "(0,n)", "b": "COMMENT", "card_b": "(0,1)", "fk": "comments.message_id"},
    {"id": "R_CMT_PAGE", "label": "BL trang", "a": "PAGE", "card_a": "(0,n)", "b": "COMMENT", "card_b": "(0,1)", "fk": "comments.page_id"},
    {"id": "R_ATT_USER", "label": "Tải tệp lên", "a": "USER", "card_a": "(0,n)", "b": "ATTACHMENT", "card_b": "(1,1)", "fk": "attachments.creator_id"},

    # --- Nhóm Công việc ---
    {"id": "R_TASK_PROJ", "label": "Gồm việc", "a": "PROJECT", "card_a": "(0,n)", "b": "TASK", "card_b": "(0,1)", "fk": "tasks.project_id"},
    {"id": "R_TASK_PARENT", "label": "Việc con", "a": "TASK", "card_a": "(0,n)", "b": "TASK", "card_b": "(0,1)", "role_a": "cha", "role_b": "con", "fk": "tasks.parent_id"},
    {"id": "R_TASK_CREATOR", "label": "Tạo việc", "a": "USER", "card_a": "(0,n)", "b": "TASK", "card_b": "(1,1)", "fk": "tasks.creator_id"},
    {"id": "R_TASK_ASSIGNEE", "label": "Phụ trách", "a": "USER", "card_a": "(0,n)", "b": "TASK", "card_b": "(0,1)", "fk": "tasks.assignee_id"},
    {
        "id": "R_TASK_ASSIGNER", "label": "Giao việc",
        "a": "USER", "card_a": "(0,n)", "b": "TASK", "card_b": "(0,1)",
        "attrs": ["assigned_at"],
        "fk": "tasks.assigned_by",
    },
    {
        "id": "R_TASK_DEP", "label": "DEPENDS_ON", "assoc": True, "table": "task_dependencies",
        "a": "TASK", "card_a": "(0,n)", "b": "TASK", "card_b": "(0,n)",
        "role_a": "bị chặn", "role_b": "chặn",
        "fk": "task_dependencies (N-N)",
    },
    {
        "id": "R_TASK_COLLAB", "label": "COLLABORATOR", "assoc": True, "table": "task_collaborators",
        "a": "USER", "card_a": "(0,n)", "b": "TASK", "card_b": "(0,n)",
        "attrs": ["created_at"],
        "fk": "task_collaborators (N-N)",
    },
    {
        "id": "R_TIMER", "label": "TIMER", "assoc": True, "table": "timers",
        "a": "USER", "card_a": "(0,1)", "b": "TASK", "card_b": "(0,n)",
        "attrs": ["started_at"],
        "fk": "timers (1-N)",
    },

    # --- Nhóm Kế hoạch khung giờ & Ghi giờ / Timesheet ---
    {"id": "R_TB_TASK", "label": "Xếp khối giờ", "a": "TASK", "card_a": "(0,n)", "b": "TIME_BLOCK", "card_b": "(1,1)", "fk": "time_blocks.task_id"},
    {"id": "R_TB_USER", "label": "Lập lịch", "a": "USER", "card_a": "(0,n)", "b": "TIME_BLOCK", "card_b": "(1,1)", "fk": "time_blocks.user_id"},
    {"id": "R_TE_USER", "label": "Ghi giờ", "a": "USER", "card_a": "(0,n)", "b": "TIME_ENTRY", "card_b": "(1,1)", "fk": "time_entries.user_id"},
    {"id": "R_TE_TASK", "label": "Giờ của việc", "a": "TASK", "card_a": "(0,n)", "b": "TIME_ENTRY", "card_b": "(0,1)", "fk": "time_entries.task_id"},
    {"id": "R_TE_PROJ", "label": "Giờ của DA", "a": "PROJECT", "card_a": "(0,n)", "b": "TIME_ENTRY", "card_b": "(0,1)", "fk": "time_entries.project_id"},
    {"id": "R_TS_USER", "label": "Nộp tuần", "a": "USER", "card_a": "(0,n)", "b": "TIMESHEET_SUBMISSION", "card_b": "(1,1)", "fk": "timesheet_submissions.user_id"},
    {"id": "R_TS_SUBBY", "label": "Người nộp", "a": "USER", "card_a": "(0,n)", "b": "TIMESHEET_SUBMISSION", "card_b": "(0,1)", "fk": "timesheet_submissions.submitted_by"},
    {"id": "R_TS_REVBY", "label": "Người duyệt", "a": "USER", "card_a": "(0,n)", "b": "TIMESHEET_SUBMISSION", "card_b": "(0,1)", "fk": "timesheet_submissions.reviewed_by"},
    {"id": "R_TR_USER", "label": "Dòng bảng giờ", "a": "USER", "card_a": "(0,n)", "b": "TIMESHEET_ROW", "card_b": "(1,1)", "fk": "timesheet_rows.user_id"},
    {"id": "R_TR_PROJ", "label": "Dòng của DA", "a": "PROJECT", "card_a": "(0,n)", "b": "TIMESHEET_ROW", "card_b": "(0,1)", "fk": "timesheet_rows.project_id"},
    {"id": "R_TR_TASK", "label": "Dòng của việc", "a": "TASK", "card_a": "(0,n)", "b": "TIMESHEET_ROW", "card_b": "(0,1)", "fk": "timesheet_rows.task_id"},

    # --- Nhóm Tích hợp Lịch, Cuộc họp & Email ---
    {"id": "R_CS_USER", "label": "Gắn lịch", "a": "USER", "card_a": "(0,n)", "b": "CALENDAR_SOURCE", "card_b": "(1,1)", "fk": "calendar_sources.user_id"},
    {"id": "R_CE_CS", "label": "Đồng bộ", "a": "CALENDAR_SOURCE", "card_a": "(0,n)", "b": "CALENDAR_EVENT", "card_b": "(1,1)", "fk": "calendar_events.source_id"},
    {"id": "R_CE_TASK", "label": "Chuyển việc", "a": "TASK", "card_a": "(0,1)", "b": "CALENDAR_EVENT", "card_b": "(0,1)", "fk": "calendar_events.task_id"},
    {"id": "R_MTG_USER", "label": "Tạo cuộc họp", "a": "USER", "card_a": "(0,n)", "b": "MEETING", "card_b": "(1,1)", "fk": "meetings.user_id"},
    {"id": "R_MTG_PROJ", "label": "Họp của DA", "a": "PROJECT", "card_a": "(0,n)", "b": "MEETING", "card_b": "(0,1)", "fk": "meetings.project_id"},
    {"id": "R_MTG_PAGE", "label": "Biên bản", "a": "PAGE", "card_a": "(0,1)", "b": "MEETING", "card_b": "(0,1)", "fk": "meetings.page_id"},
    {"id": "R_MTG_CE", "label": "Khớp lịch", "a": "CALENDAR_EVENT", "card_a": "(0,n)", "b": "MEETING", "card_b": "(0,1)", "fk": "meetings.calendar_event_id"},
    {"id": "R_PM_PROJ", "label": "Lên lịch họp", "a": "PROJECT", "card_a": "(0,n)", "b": "PROJECT_MEETING", "card_b": "(1,1)", "fk": "project_meetings.project_id"},
    {"id": "R_PM_USER", "label": "Tổ chức họp", "a": "USER", "card_a": "(0,n)", "b": "PROJECT_MEETING", "card_b": "(0,1)", "fk": "project_meetings.user_id"},
    {"id": "R_IE_USER", "label": "Nhận email", "a": "USER", "card_a": "(0,n)", "b": "INBOUND_EMAIL", "card_b": "(1,1)", "fk": "inbound_emails.user_id"},
    {"id": "R_IE_TASK", "label": "Tạo từ thư", "a": "TASK", "card_a": "(0,n)", "b": "INBOUND_EMAIL", "card_b": "(0,1)", "fk": "inbound_emails.task_id"},

    # --- Nhóm Thông báo, Nhắc nhở & Lịch sử ---
    {"id": "R_REM_USER", "label": "Nhận nhắc", "a": "USER", "card_a": "(0,n)", "b": "REMINDER_LOG", "card_b": "(1,1)", "fk": "reminder_logs.user_id"},
    {"id": "R_REM_TASK", "label": "Nhắc việc", "a": "TASK", "card_a": "(0,n)", "b": "REMINDER_LOG", "card_b": "(1,1)", "fk": "reminder_logs.task_id"},
    {"id": "R_MEN_USER", "label": "Được nhắc", "a": "USER", "card_a": "(0,n)", "b": "MENTION_LOG", "card_b": "(1,1)", "fk": "mention_logs.user_id"},
    {"id": "R_MEN_ACTOR", "label": "Người nhắc", "a": "USER", "card_a": "(0,n)", "b": "MENTION_LOG", "card_b": "(1,1)", "fk": "mention_logs.actor_id"},
    {"id": "R_INB_USER", "label": "Nhận TB", "a": "USER", "card_a": "(0,n)", "b": "INBOX_NOTIFICATION", "card_b": "(1,1)", "fk": "inbox_notifications.user_id"},
    {"id": "R_INB_ACTOR", "label": "Tác nhân TB", "a": "USER", "card_a": "(0,n)", "b": "INBOX_NOTIFICATION", "card_b": "(0,1)", "fk": "inbox_notifications.actor_id"},
    {"id": "R_INB_TASK", "label": "TB về việc", "a": "TASK", "card_a": "(0,n)", "b": "INBOX_NOTIFICATION", "card_b": "(0,1)", "fk": "inbox_notifications.task_id"},
    {"id": "R_AUD_USER", "label": "Thực hiện", "a": "USER", "card_a": "(0,n)", "b": "AUDIT_LOG", "card_b": "(0,1)", "fk": "audit_logs.user_id"},
    {"id": "R_AUD_PROJ", "label": "Ghi vết DA", "a": "PROJECT", "card_a": "(0,n)", "b": "AUDIT_LOG", "card_b": "(0,1)", "fk": "audit_logs.project_id"},
]

REL_BY_ID = {r["id"]: r for r in RELATIONSHIPS}


# ======================================================================================
# CẤU HÌNH BỐ CỤC CHO 6 TRANG SƠ ĐỒ (Curated Coordinates — sạch, thoáng, không chồng đè)
# ======================================================================================
# Mỗi trang định nghĩa:
# - key, title, subtitle, filename
# - show_attrs: True/False (Overview ẩn bầu dục thuộc tính)
# - entities: dict[entity_name] -> {x, y, w?, h?, brief?, attr_arcs?, comp_dirs?}
# - rels: dict[rel_id] -> {x, y, side_a?, side_b?, via_a?, via_b?, attr_arcs?}
#   Lưu ý: via_a = list[(x,y)] các điểm uốn từ Entity A -> Diamond; via_b = từ Diamond -> Entity B.

PAGES = [
    # ----------------------------------------------------------------------------------
    # TRANG 3 (ưu tiên thiết kế từng phân hệ siêu gọn sạch, rồi mới ghép Full & Overview)
    # ----------------------------------------------------------------------------------
    {
        "key": "01-tai-khoan",
        "tab": "1. Tài khoản & Lịch cá nhân",
        "title": "ERD KAIRO — PHÂN HỆ 1: TÀI KHOẢN, CÀI ĐẶT, LỊCH LÀM VIỆC & MẪU CÁ NHÂN",
        "subtitle": "Chuẩn Chen / Merise (UIT) — 7 thực thể, 7 mối kết hợp, 100% thuộc tính từ CSDL thực tế kairo_solo",
        "filename": "kairo-erd-01-tai-khoan",
        "show_attrs": True,
        "entities": {
            "USER": {
                "x": 1520, "y": 1020, "w": 240, "h": 80,
                "attr_arcs": [(185, 240), (14, 52)], "ring_r": (195, 280),
                "composites": {
                    "NhacHan":         {"x": 850,  "y": 430,  "arc": (150, 390), "r": (155, 225)},
                    "ThongBao":        {"x": 1520, "y": 350,  "arc": (175, 365), "r": (155, 230)},
                    "HienThiVaLich":   {"x": 2200, "y": 430,  "arc": (185, 405), "r": (155, 230)},
                    "GioImLang":       {"x": 2360, "y": 930,  "arc": (-65, 65),  "r": (145, 200)},
                    "CaiDatTimesheet": {"x": 2220, "y": 1270, "arc": (-55, 75),  "r": (155, 220)},
                },
            },
            "USER_EMAIL": {
                "x": 560, "y": 960, "attr_arcs": [(120, 260)], "ring_r": (165, 225),
            },
            "WORKING_HOUR": {
                "x": 560, "y": 1360, "attr_arcs": [(120, 250)], "ring_r": (160, 215),
            },
            "AWAY_RANGE": {
                "x": 740, "y": 1760, "attr_arcs": [(100, 255)], "ring_r": (165, 225),
            },
            "GOOGLE_CONNECTION": {
                "x": 1440, "y": 1820, "attr_arcs": [(15, 165)], "ring_r": (175, 255),
            },
            "PROJECT_TEMPLATE": {
                "x": 2130, "y": 1770, "attr_arcs": [(-10, 145)], "ring_r": (170, 235),
            },
            "FIELD_TEMPLATE": {
                "x": 2660, "y": 1520, "attr_arcs": [(-75, 95)], "ring_r": (170, 235),
            },
        },
        "rels": {
            "R_USER_REVIEWER": {"x": 1835, "y": 780, "self_dir": "tr"},
            "R_USER_EMAIL":    {"x": 1020, "y": 990},
            "R_USER_WH":       {"x": 1030, "y": 1235},
            "R_USER_AWAY":     {"x": 1130, "y": 1495},
            "R_USER_GOOGLE":   {"x": 1480, "y": 1465},
            "R_USER_PTPL":     {"x": 1805, "y": 1480},
            "R_USER_FTPL":     {"x": 2180, "y": 1520, "via_a": [(1630, 1060), (1950, 1520)]},
        },
    },

    # ----------------------------------------------------------------------------------
    # TRANG 4 — Phân hệ 2: Dự án, Thành viên, Trạng thái, Thảo luận & Tài liệu
    # ----------------------------------------------------------------------------------
    {
        "key": "02-du-an-tai-lieu",
        "tab": "2. Dự án, Trao đổi & Tài liệu",
        "title": "ERD KAIRO — PHÂN HỆ 2: DỰ ÁN, THÀNH VIÊN, TRẠNG THÁI, THẢO LUẬN & TÀI LIỆU",
        "subtitle": "Chuẩn Chen / Merise (UIT) — 13 thực thể (USER, TASK rút gọn tham chiếu), 24 mối kết hợp (gồm PROJECT_MEMBER, PROJECT_RATE)",
        "filename": "kairo-erd-02-du-an-tai-lieu",
        "show_attrs": True,
        "entities": {
            "USER":               {"x": 520,  "y": 1160, "w": 240, "h": 92, "brief": True, "attr_arcs": [(135, 225)], "ring_r": (165, 225)},
            "PROJECT":            {"x": 1760, "y": 1020, "w": 240, "h": 92, "attr_arcs": [(-45, 55), (125, 165)], "ring_r": (175, 255)},
            "FIELD":              {"x": 1140, "y": 330,  "attr_arcs": [(200, 340)], "ring_r": (165, 235)},
            "VIEW":               {"x": 1760, "y": 330,  "attr_arcs": [(205, 335)], "ring_r": (160, 220)},
            "PROJECT_INVITATION": {"x": 1140, "y": 1350, "attr_arcs": [(20, 160)],  "ring_r": (165, 230)},
            "PROJECT_BUDGET":     {"x": 2580, "y": 470,  "attr_arcs": [(-85, 85)],  "ring_r": (175, 250)},
            "STATUS_UPDATE":      {"x": 2580, "y": 1040, "attr_arcs": [(-70, 70)],  "ring_r": (175, 250)},
            "STATUS_DRAFT":       {"x": 2580, "y": 1650, "attr_arcs": [(-50, 105)], "ring_r": (175, 250)},
            "MESSAGE":            {"x": 1820, "y": 1860, "attr_arcs": [(-25, 125)], "ring_r": (175, 250)},
            "PAGE":               {"x": 1120, "y": 2310, "attr_arcs": [(25, 175)],  "ring_r": (180, 260)},
            "COMMENT":            {"x": 1820, "y": 2490, "attr_arcs": [(-20, 135)], "ring_r": (175, 255)},
            "TASK":               {"x": 2560, "y": 2490, "w": 195, "h": 72, "brief": True, "attr_arcs": [(-60, 60)], "ring_r": (155, 215)},
            "ATTACHMENT":         {"x": 420,  "y": 1990, "attr_arcs": [(85, 275)],  "ring_r": (180, 260)},
        },
        "rels": {
            "R_FLD_USER":     {"x": 790,  "y": 540},
            "R_FLD_PROJ":     {"x": 1440, "y": 590},
            "R_VW_USER":      {"x": 1110, "y": 650, "via_a": [(640, 1118), (880, 650)]},
            "R_VW_PROJ":      {"x": 1760, "y": 660},
            "R_PROJ_MEMBER":  {"x": 1140, "y": 870, "attr_arcs": [(215, 325)], "ring_r": (135, 190)},
            "R_PROJ_RATE":    {"x": 1140, "y": 1110, "attr_arcs": [(25, 155)], "ring_r": (125, 180)},
            "R_INV_USER":     {"x": 830,  "y": 1350},
            "R_INV_PROJ":     {"x": 1470, "y": 1245},
            "R_BUDGET_PROJ":  {"x": 2150, "y": 660},
            "R_SU_PROJ":      {"x": 2180, "y": 1040},
            "R_SU_USER":      {"x": 2180, "y": 180, "via_a": [(520, 1114), (520, 100), (2180, 100)], "via_b": [(2985, 180), (2985, 1040)]},
            "R_SD_PROJ":      {"x": 2160, "y": 1380},
            "R_SD_SU":        {"x": 2580, "y": 1345},
            "R_SD_USER":      {"x": 1620, "y": 1625, "via_a": [(640, 1200), (850, 1625)]},
            "R_MSG_PROJ":     {"x": 1820, "y": 1445},
            "R_MSG_USER":     {"x": 1340, "y": 1785, "via_a": [(640, 1190), (960, 1785)]},
            "R_PAGE_PROJ":    {"x": 1480, "y": 1995},
            "R_PAGE_USER":    {"x": 790,  "y": 1950},
            "R_PAGE_CREATOR": {"x": 875,  "y": 2160},
            "R_CMT_USER":     {"x": 1160, "y": 2690, "via_a": [(580, 1206), (660, 2690)]},
            "R_CMT_MSG":      {"x": 1820, "y": 2180},
            "R_CMT_PAGE":     {"x": 1480, "y": 2430},
            "R_CMT_TASK":     {"x": 2190, "y": 2490},
            "R_ATT_USER":     {"x": 465,  "y": 1575},
        },
    },

    # ----------------------------------------------------------------------------------
    # TRANG 5 — Phân hệ 3: Công việc, Phụ thuộc, Kế hoạch khung giờ & Chi phí
    # ----------------------------------------------------------------------------------
    {
        "key": "03-cong-viec-chi-phi",
        "tab": "3. Công việc, Kế hoạch & Chi phí",
        "title": "ERD KAIRO — PHÂN HỆ 3: CÔNG VIỆC, PHỤ THUỘC, KẾ HOẠCH KHUNG GIỜ & TIMESHEET",
        "subtitle": "Chuẩn Chen / Merise (UIT) — 7 thực thể, 19 mối kết hợp (gồm DEPENDS_ON, COLLABORATOR, TIMER và thuộc tính assigned_at)",
        "filename": "kairo-erd-03-cong-viec-chi-phi",
        "show_attrs": True,
        "entities": {
            "USER":                 {"x": 480,  "y": 1060, "w": 225, "h": 92, "brief": True, "attr_arcs": [(125, 235)], "ring_r": (165, 220)},
            "TASK":                 {"x": 1700, "y": 870,  "w": 240, "h": 92, "attr_arcs": [(195, 312)], "ring_r": (185, 270)},
            "PROJECT":              {"x": 2600, "y": 1060, "w": 225, "h": 88, "brief": True, "attr_arcs": [(-55, 55)], "ring_r": (165, 220)},
            "TIME_BLOCK":           {"x": 1120, "y": 1580, "attr_arcs": [(40, 140)], "ring_r": (150, 205)},
            "TIME_ENTRY":           {"x": 1760, "y": 1790, "attr_arcs": [(20, 160)], "ring_r": (170, 240)},
            "TIMESHEET_ROW":        {"x": 2460, "y": 1790, "attr_arcs": [(-20, 120)], "ring_r": (155, 210)},
            "TIMESHEET_SUBMISSION": {"x": 480,  "y": 1870, "attr_arcs": [(55, 215)], "ring_r": (175, 245)},
        },
        "rels": {
            "R_TASK_PARENT":   {"x": 2150, "y": 545, "self_dir": "tr"},
            "R_TASK_DEP":      {"x": 2285, "y": 760, "self_dir": "r"},
            "R_TASK_PROJ":     {"x": 2200, "y": 985},
            "R_TASK_CREATOR":  {"x": 1080, "y": 490},
            "R_TASK_ASSIGNEE": {"x": 1080, "y": 655},
            "R_TASK_ASSIGNER": {"x": 1080, "y": 825, "attr_arcs": [(240, 300)], "ring_r": (105, 150)},
            "R_TASK_COLLAB":   {"x": 1080, "y": 1010, "attr_arcs": [(60, 120)], "ring_r": (105, 150)},
            "R_TIMER":         {"x": 1080, "y": 1200, "attr_arcs": [(60, 120)], "ring_r": (105, 150)},
            "R_TB_USER":       {"x": 790,  "y": 1410},
            "R_TB_TASK":       {"x": 1420, "y": 1340},
            "R_TE_USER":       {"x": 1150, "y": 1825, "via_a": [(592, 1095), (840, 1825)]},
            "R_TE_TASK":       {"x": 1740, "y": 1380},
            "R_TE_PROJ":       {"x": 2200, "y": 1420},
            "R_TR_USER":       {"x": 1480, "y": 2180, "via_a": [(560, 1106), (760, 2180)], "via_b": [(2460, 2180)]},
            "R_TR_TASK":       {"x": 2060, "y": 1525},
            "R_TR_PROJ":       {"x": 2520, "y": 1435},
            "R_TS_USER":       {"x": 310,  "y": 1480},
            "R_TS_SUBBY":      {"x": 480,  "y": 1480},
            "R_TS_REVBY":      {"x": 650,  "y": 1480},
        },
    },

    # ----------------------------------------------------------------------------------
    # TRANG 6 — Phân hệ 4: Tích hợp Lịch ngoài, Cuộc họp, Email & Thông báo / Lịch sử
    # ----------------------------------------------------------------------------------
    {
        "key": "04-tich-hop-thong-bao",
        "tab": "4. Tích hợp, Họp & Thông báo",
        "title": "ERD KAIRO — PHÂN HỆ 4: LỊCH NGOÀI, CUỘC HỌP, EMAIL-TO-TASK, THÔNG BÁO & LỊCH SỬ",
        "subtitle": "Chuẩn Chen / Merise (UIT) — 13 thực thể (gồm PROJECT_MEETING mới 2026-12-02), 20 mối kết hợp",
        "filename": "kairo-erd-04-tich-hop-thong-bao",
        "show_attrs": True,
        "entities": {
            "USER":               {"x": 1480, "y": 1180, "w": 240, "h": 92, "brief": True, "attr_arcs": [(225, 315)], "ring_r": (155, 210)},
            "PROJECT":            {"x": 2460, "y": 1000, "w": 225, "h": 84, "brief": True, "attr_arcs": [(-50, 50)], "ring_r": (160, 210)},
            "TASK":               {"x": 1480, "y": 1950, "w": 225, "h": 84, "brief": True, "attr_arcs": [(45, 135)], "ring_r": (155, 210)},
            "PAGE":               {"x": 2460, "y": 1950, "w": 195, "h": 74, "brief": True, "attr_arcs": [(-35, 75)], "ring_r": (155, 210)},
            "CALENDAR_SOURCE":    {"x": 540,  "y": 1220, "attr_arcs": [(110, 265)], "ring_r": (180, 260)},
            "CALENDAR_EVENT":     {"x": 540,  "y": 2030, "attr_arcs": [(80, 250)],  "ring_r": (185, 270)},
            "MEETING":            {"x": 1980, "y": 2460, "attr_arcs": [(15, 165)],  "ring_r": (185, 265)},
            "PROJECT_MEETING":    {"x": 2460, "y": 380,  "attr_arcs": [(-155, 35)], "ring_r": (180, 260)},
            "INBOUND_EMAIL":      {"x": 960,  "y": 1610, "attr_arcs": [(130, 240)], "ring_r": (160, 220)},
            "REMINDER_LOG":       {"x": 1480, "y": 1560, "attr_arcs": [(-35, 35)],  "ring_r": (145, 200)},
            "INBOX_NOTIFICATION": {"x": 2020, "y": 1560, "attr_arcs": [(-35, 45)],  "ring_r": (175, 245)},
            "MENTION_LOG":        {"x": 760,  "y": 440,  "attr_arcs": [(140, 280)], "ring_r": (155, 215)},
            "AUDIT_LOG":          {"x": 1620, "y": 400,  "attr_arcs": [(190, 350)], "ring_r": (175, 245)},
        },
        "rels": {
            "R_CS_USER":   {"x": 1000, "y": 1180},
            "R_CE_CS":     {"x": 540,  "y": 1615},
            "R_CE_TASK":   {"x": 1015, "y": 1990},
            "R_IE_USER":   {"x": 1190, "y": 1390},
            "R_IE_TASK":   {"x": 1190, "y": 1795},
            "R_REM_USER":  {"x": 1480, "y": 1370},
            "R_REM_TASK":  {"x": 1480, "y": 1760},
            "R_INB_USER":  {"x": 1730, "y": 1320},
            "R_INB_ACTOR": {"x": 1875, "y": 1420},
            "R_INB_TASK":  {"x": 1765, "y": 1790},
            "R_MTG_CE":    {"x": 1240, "y": 2460, "via_a": [(540, 2065), (540, 2460)]},
            "R_MTG_PAGE":  {"x": 2255, "y": 2220},
            "R_MTG_PROJ":  {"x": 2840, "y": 1720, "via_a": [(2575, 1000), (2840, 1000)], "via_b": [(2840, 2460)]},
            "R_MTG_USER":  {"x": 1940, "y": 2160, "via_a": [(1600, 1215), (2420, 1215), (2420, 1790), (2060, 2050)], "via_b": [(1960, 2320)]},
            "R_PM_PROJ":   {"x": 2460, "y": 690},
            "R_PM_USER":   {"x": 2110, "y": 780},
            "R_MEN_USER":  {"x": 1080, "y": 755},
            "R_MEN_ACTOR": {"x": 1205, "y": 890},
            "R_AUD_USER":  {"x": 1530, "y": 790},
            "R_AUD_PROJ":  {"x": 2000, "y": 510},
        },
    },

    # ----------------------------------------------------------------------------------
    # TRANG 2 — Sơ đồ Tổng quan toàn hệ thống (32 Thực thể + 70 Mối kết hợp, ẩn bầu dục)
    # Bố cục Tri-Hub (USER trung tâm-trái, PROJECT trung tâm-phải, TASK trung tâm-dưới)
    # ----------------------------------------------------------------------------------
    {
        "key": "overview",
        "tab": "Tổng quan (32 thực thể, 70 quan hệ)",
        "title": "ERD KAIRO — TỔNG QUAN KIẾN TRÚC THỰC THỂ & MỐI KẾT HỢP (37 BẢNG NGHIỆP VỤ)",
        "subtitle": "Chuẩn Chen / Merise (UIT) — 32 Thực thể + 5 Mối kết hợp có bảng trung gian + 65 Quan hệ FK (ẩn bầu dục thuộc tính để nhìn rõ mạch liên kết)",
        "filename": "kairo-erd-overview",
        "show_attrs": False,
        "entities": {
            # 3 Super-Hubs trung tâm (nới rộng để 35+ cổng nối có khoảng thở thoáng)
            "USER":    {"x": 1220, "y": 1160, "w": 360, "h": 100},
            "PROJECT": {"x": 2500, "y": 1160, "w": 290, "h": 96},
            "TASK":    {"x": 1840, "y": 2140, "w": 290, "h": 96},

            # Cánh TRÁI (7 thực thể chỉ nối USER)
            "USER_EMAIL":        {"x": 280, "y": 320},
            "WORKING_HOUR":      {"x": 280, "y": 590},
            "AWAY_RANGE":        {"x": 280, "y": 860},
            "GOOGLE_CONNECTION": {"x": 280, "y": 1130},
            "PROJECT_TEMPLATE":  {"x": 280, "y": 1400},
            "FIELD_TEMPLATE":    {"x": 280, "y": 1670},
            "MENTION_LOG":       {"x": 760, "y": 320},

            # Hành lang TRÊN (giữa USER và PROJECT)
            "AUDIT_LOG":          {"x": 1260, "y": 320},
            "FIELD":              {"x": 1680, "y": 320},
            "VIEW":               {"x": 2080, "y": 320},
            "PROJECT_MEETING":    {"x": 2500, "y": 320},
            "PROJECT_INVITATION": {"x": 1860, "y": 760},

            # Cánh PHẢI (chỉ nối PROJECT / USER / MESSAGE)
            "PROJECT_BUDGET": {"x": 3260, "y": 640},
            "STATUS_UPDATE":  {"x": 3260, "y": 980},
            "STATUS_DRAFT":   {"x": 3260, "y": 1340},
            "MESSAGE":        {"x": 3260, "y": 1760},

            # Cánh DƯỚI-PHẢI (Tài liệu & Bình luận)
            "PAGE":       {"x": 2740, "y": 2140},
            "COMMENT":    {"x": 2740, "y": 2560},
            "ATTACHMENT": {"x": 760,  "y": 1820},

            # Lõi tam giác USER – PROJECT – TASK (Chi phí & Kế hoạch)
            "TIME_BLOCK":           {"x": 1240, "y": 1760},
            "TIME_ENTRY":           {"x": 2120, "y": 1680},
            "TIMESHEET_ROW":        {"x": 2480, "y": 1680},
            "TIMESHEET_SUBMISSION": {"x": 740,  "y": 1520},

            # Cánh DƯỚI-TRÁI & DƯỚI (Lịch, Cuộc họp, Email, Thông báo)
            "CALENDAR_SOURCE":    {"x": 280,  "y": 2060},
            "CALENDAR_EVENT":     {"x": 680,  "y": 2560},
            "MEETING":            {"x": 1840, "y": 2820},
            "INBOUND_EMAIL":      {"x": 1160, "y": 2480},
            "REMINDER_LOG":       {"x": 1480, "y": 2480},
            "INBOX_NOTIFICATION": {"x": 2295, "y": 2610},
        },
        "rels": {
            # Cánh trái (chỉ USER)
            "R_USER_REVIEWER": {"x": 960, "y": 970, "self_dir": "tl"},
            "R_USER_EMAIL":    {"x": 650, "y": 540},
            "R_USER_WH":       {"x": 650, "y": 735},
            "R_USER_AWAY":     {"x": 650, "y": 935},
            "R_USER_GOOGLE":   {"x": 650, "y": 1140},
            "R_USER_PTPL":     {"x": 650, "y": 1320},
            "R_USER_FTPL":     {"x": 510, "y": 1500},
            "R_MEN_USER":      {"x": 850, "y": 650},
            "R_MEN_ACTOR":     {"x": 985, "y": 650},

            # Hành lang trên (USER <-> PROJECT)
            "R_AUD_USER":      {"x": 1235, "y": 660},
            "R_AUD_PROJ":      {"x": 1560, "y": 510},
            "R_FLD_USER":      {"x": 1435, "y": 660},
            "R_FLD_PROJ":      {"x": 1960, "y": 560},
            "R_VW_USER":       {"x": 1615, "y": 620},
            "R_VW_PROJ":       {"x": 2200, "y": 620},
            "R_PM_USER":       {"x": 2060, "y": 490},
            "R_PM_PROJ":       {"x": 2500, "y": 680},

            # Giữa USER và PROJECT
            "R_INV_USER":      {"x": 1540, "y": 875},
            "R_INV_PROJ":      {"x": 2180, "y": 875},
            "R_PROJ_MEMBER":   {"x": 1860, "y": 1055},
            "R_PROJ_RATE":     {"x": 1860, "y": 1245},

            # Cánh phải (PROJECT & Status & Message)
            "R_BUDGET_PROJ":   {"x": 2880, "y": 820},
            "R_SU_PROJ":       {"x": 2880, "y": 1045},
            "R_SU_USER":       {"x": 2880, "y": 160, "via_a": [(1220, 1110), (1220, 160)], "via_b": [(3460, 160), (3460, 980)]},
            "R_SD_PROJ":       {"x": 2880, "y": 1275},
            "R_SD_SU":         {"x": 3260, "y": 1160},
            "R_SD_USER":       {"x": 2880, "y": 1465, "via_a": [(1400, 1210), (1660, 1465), (2750, 1465)]},
            "R_MSG_PROJ":      {"x": 2880, "y": 1645},
            "R_MSG_USER":      {"x": 2880, "y": 1825, "via_a": [(1400, 1210), (1710, 1825), (2750, 1825)]},

            # USER <-> TASK
            "R_TASK_CREATOR":  {"x": 1480, "y": 1410},
            "R_TASK_ASSIGNEE": {"x": 1610, "y": 1520},
            "R_TASK_ASSIGNER": {"x": 1735, "y": 1630},
            "R_TASK_COLLAB":   {"x": 1520, "y": 1765},
            "R_TIMER":         {"x": 1665, "y": 1875},
            "R_TASK_PROJ":     {"x": 2180, "y": 1905},
            "R_TASK_PARENT":   {"x": 2125, "y": 2020, "self_dir": "tr"},
            "R_TASK_DEP":      {"x": 2150, "y": 2235, "self_dir": "br"},

            # Kế hoạch & Chi phí
            "R_TB_USER":       {"x": 1245, "y": 1490},
            "R_TB_TASK":       {"x": 1390, "y": 1975},
            "R_TE_USER":       {"x": 1885, "y": 1495},
            "R_TE_PROJ":       {"x": 2285, "y": 1435},
            "R_TE_TASK":       {"x": 1985, "y": 1900},
            "R_TR_USER":       {"x": 2070, "y": 1390},
            "R_TR_PROJ":       {"x": 2480, "y": 1435},
            "R_TR_TASK":       {"x": 2385, "y": 1955},
            "R_TS_USER":       {"x": 825,  "y": 1315},
            "R_TS_SUBBY":      {"x": 945,  "y": 1385},
            "R_TS_REVBY":      {"x": 1060, "y": 1455},

            # Tài liệu & Bình luận
            "R_PAGE_PROJ":     {"x": 2700, "y": 1645},
            "R_PAGE_USER":     {"x": 2640, "y": 1945, "via_a": [(1350, 1210), (1760, 1945), (2550, 1945)]},
            "R_PAGE_CREATOR":  {"x": 3080, "y": 2140, "via_a": [(1220, 1110), (1220, 95), (3530, 95), (3530, 2140)]},
            "R_CMT_USER":      {"x": 3080, "y": 2560, "via_a": [(1220, 1110), (1220, 45), (3600, 45), (3600, 2560)]},
            "R_CMT_TASK":      {"x": 2380, "y": 2370},
            "R_CMT_MSG":       {"x": 3040, "y": 2280},
            "R_CMT_PAGE":      {"x": 2740, "y": 2350},
            "R_ATT_USER":      {"x": 945,  "y": 1650},

            # Lịch, Cuộc họp, Email, Thông báo
            "R_CS_USER":       {"x": 540,  "y": 1825},
            "R_CE_CS":         {"x": 450,  "y": 2340},
            "R_CE_TASK":       {"x": 1080, "y": 2255},
            "R_IE_USER":       {"x": 1060, "y": 1990},
            "R_IE_TASK":       {"x": 1420, "y": 2295},
            "R_REM_USER":      {"x": 1320, "y": 2090},
            "R_REM_TASK":      {"x": 1650, "y": 2315},
            "R_INB_USER":      {"x": 1825, "y": 2485, "via_a": [(1260, 1210), (1260, 2485)]},
            "R_INB_ACTOR":     {"x": 2030, "y": 2505, "via_a": [(1290, 1210), (1290, 2505)]},
            "R_INB_TASK":      {"x": 2045, "y": 2365},
            "R_MTG_CE":        {"x": 1220, "y": 2820},
            "R_MTG_USER":      {"x": 920,  "y": 2820, "via_a": [(1100, 1210), (920, 1980)]},
            "R_MTG_PAGE":      {"x": 2340, "y": 2750},
            "R_MTG_PROJ":      {"x": 3180, "y": 2820, "via_a": [(2645, 1190), (3420, 1520), (3420, 2820)]},
        },
    },

    # ----------------------------------------------------------------------------------
    # TRANG 1 — Sơ đồ ERD Tổng thể Đầy đủ 100% (32 Thực thể + 70 Quan hệ + Toàn bộ thuộc tính)
    # ----------------------------------------------------------------------------------
    {
        "key": "full",
        "tab": "Tổng thể (Full 37 bảng)",
        "title": "MÔ HÌNH THỰC THỂ KẾT HỢP (ERD) TỔNG THỂ HỆ THỐNG KAIRO — ĐẦY ĐỦ 37 BẢNG NGHIỆP VỤ",
        "subtitle": "Chuẩn Chen / Merise (UIT) — 32 Thực thể, 5 Bảng trung gian (hình thoi N-N/1-N), 65 Mối kết hợp FK, 100% thuộc tính CSDL kairo_solo (2026-12-02)",
        "filename": "kairo-erd-full",
        "show_attrs": True,
        "entities": {
            # 3 Super-Hubs (nới rộng để 35+ cổng nối có khoảng thở thoáng)
            "USER": {
                "x": 2500, "y": 2240, "w": 420, "h": 110,
                "attr_arcs": [(195, 315)], "ring_r": (205, 295),
                "composites": {
                    "NhacHan":         {"x": 1420, "y": 1140, "arc": (150, 385), "r": (145, 215)},
                    "ThongBao":        {"x": 1910, "y": 1050, "arc": (175, 365), "r": (150, 225)},
                    "HienThiVaLich":   {"x": 2420, "y": 1050, "arc": (180, 365), "r": (150, 225)},
                    "GioImLang":       {"x": 2870, "y": 1180, "arc": (200, 340), "r": (135, 190)},
                    "CaiDatTimesheet": {"x": 1720, "y": 1680, "arc": (140, 255), "r": (145, 210)},
                },
            },
            "PROJECT": {
                "x": 4950, "y": 2200, "w": 320, "h": 102,
                "attr_arcs": [(-35, 45), (145, 215)], "ring_r": (200, 285),
            },
            "TASK": {
                "x": 3650, "y": 4000, "w": 320, "h": 102,
                "attr_arcs": [(20, 160)], "ring_r": (210, 300),
            },

            # Cánh TRÁI (chỉ nối USER)
            "USER_EMAIL":        {"x": 620, "y": 640,  "attr_arcs": [(120, 270)], "ring_r": (165, 225)},
            "WORKING_HOUR":      {"x": 620, "y": 1260, "attr_arcs": [(120, 250)], "ring_r": (160, 215)},
            "AWAY_RANGE":        {"x": 620, "y": 1880, "attr_arcs": [(115, 255)], "ring_r": (165, 225)},
            "GOOGLE_CONNECTION": {"x": 620, "y": 2580, "attr_arcs": [(100, 265)], "ring_r": (180, 260)},
            "PROJECT_TEMPLATE":  {"x": 620, "y": 3300, "attr_arcs": [(110, 255)], "ring_r": (170, 235)},
            "FIELD_TEMPLATE":    {"x": 620, "y": 3940, "attr_arcs": [(105, 255)], "ring_r": (170, 235)},
            "MENTION_LOG":       {"x": 1460, "y": 440, "attr_arcs": [(185, 355)], "ring_r": (155, 210)},

            # Hành lang TRÊN (giữa USER & PROJECT)
            "AUDIT_LOG":          {"x": 2280, "y": 440,  "attr_arcs": [(190, 350)], "ring_r": (175, 250)},
            "FIELD":              {"x": 3180, "y": 440,  "attr_arcs": [(195, 345)], "ring_r": (170, 240)},
            "VIEW":               {"x": 4020, "y": 440,  "attr_arcs": [(195, 345)], "ring_r": (165, 225)},
            "PROJECT_MEETING":    {"x": 4950, "y": 440,  "attr_arcs": [(195, 350)], "ring_r": (185, 265)},
            "PROJECT_INVITATION": {"x": 3720, "y": 1340, "attr_arcs": [(215, 325)], "ring_r": (165, 230)},

            # Cánh PHẢI (PROJECT + Trạng thái + Thảo luận)
            "PROJECT_BUDGET": {"x": 6260, "y": 980,  "attr_arcs": [(-85, 85)],  "ring_r": (180, 255)},
            "STATUS_UPDATE":  {"x": 6260, "y": 1920, "attr_arcs": [(-75, 75)],  "ring_r": (180, 255)},
            "STATUS_DRAFT":   {"x": 6260, "y": 2880, "attr_arcs": [(-70, 80)],  "ring_r": (180, 255)},
            "MESSAGE":        {"x": 6260, "y": 3820, "attr_arcs": [(-65, 85)],  "ring_r": (180, 255)},

            # Cánh DƯỚI-PHẢI (Tài liệu & Bình luận)
            "PAGE":       {"x": 5280, "y": 4200, "attr_arcs": [(-45, 75)],  "ring_r": (185, 265)},
            "COMMENT":    {"x": 5280, "y": 5060, "attr_arcs": [(-25, 130)], "ring_r": (180, 260)},
            "ATTACHMENT": {"x": 1460, "y": 3620, "attr_arcs": [(100, 260)], "ring_r": (185, 265)},

            # Lõi tam giác USER – PROJECT – TASK (Kế hoạch & Chi phí)
            "TIME_BLOCK":           {"x": 2480, "y": 3280, "attr_arcs": [(135, 225)], "ring_r": (150, 205)},
            "TIME_ENTRY":           {"x": 4050, "y": 3020, "attr_arcs": [(210, 330)], "ring_r": (170, 240)},
            "TIMESHEET_ROW":        {"x": 4720, "y": 3060, "attr_arcs": [(-35, 35)],  "ring_r": (150, 200)},
            "TIMESHEET_SUBMISSION": {"x": 1460, "y": 2840, "attr_arcs": [(115, 245)], "ring_r": (175, 245)},

            # Cánh DƯỚI-TRÁI & DƯỚI (Lịch, Cuộc họp, Email, Thông báo)
            "CALENDAR_SOURCE":    {"x": 620,  "y": 4680, "attr_arcs": [(100, 260)], "ring_r": (185, 265)},
            "CALENDAR_EVENT":     {"x": 1460, "y": 5120, "attr_arcs": [(95, 250)],  "ring_r": (190, 275)},
            "MEETING":            {"x": 3650, "y": 5340, "attr_arcs": [(15, 165)],  "ring_r": (190, 275)},
            "INBOUND_EMAIL":      {"x": 2280, "y": 4420, "attr_arcs": [(135, 235)], "ring_r": (165, 225)},
            "REMINDER_LOG":       {"x": 2860, "y": 4680, "attr_arcs": [(40, 145)],  "ring_r": (150, 205)},
            "INBOX_NOTIFICATION": {"x": 4440, "y": 4960, "attr_arcs": [(30, 145)],  "ring_r": (175, 245)},
        },
        "rels": {
            # Tự nối & cánh trái (chỉ USER)
            "R_USER_REVIEWER": {"x": 2160, "y": 2010, "self_dir": "tl"},
            "R_USER_EMAIL":    {"x": 1150, "y": 1520, "via_a": [(2290, 2200), (1400, 1520)]},
            "R_USER_WH":       {"x": 1150, "y": 1760},
            "R_USER_AWAY":     {"x": 1150, "y": 2030},
            "R_USER_GOOGLE":   {"x": 1150, "y": 2360},
            "R_USER_PTPL":     {"x": 1060, "y": 2740},
            "R_USER_FTPL":     {"x": 1020, "y": 3180},
            "R_MEN_USER":      {"x": 1720, "y": 780},
            "R_MEN_ACTOR":     {"x": 1910, "y": 780},

            # Hành lang trên (USER <-> PROJECT)
            "R_AUD_USER":      {"x": 2440, "y": 780},
            "R_AUD_PROJ":      {"x": 2850, "y": 740},
            "R_FLD_USER":      {"x": 3100, "y": 980},
            "R_FLD_PROJ":      {"x": 3620, "y": 920},
            "R_VW_USER":       {"x": 3440, "y": 1110},
            "R_VW_PROJ":       {"x": 4380, "y": 1080},
            "R_PM_USER":       {"x": 4050, "y": 960},
            "R_PM_PROJ":       {"x": 4950, "y": 1220},

            # Giữa USER và PROJECT
            "R_INV_USER":      {"x": 3240, "y": 1620},
            "R_INV_PROJ":      {"x": 4320, "y": 1620},
            "R_PROJ_MEMBER":   {"x": 3720, "y": 2020, "attr_arcs": [(225, 315)], "ring_r": (140, 195)},
            "R_PROJ_RATE":     {"x": 3720, "y": 2410, "attr_arcs": [(30, 150)], "ring_r": (130, 185)},

            # Cánh phải (PROJECT + Trạng thái + Thảo luận) — 4 đường ray hành lang phải tách biệt
            "R_BUDGET_PROJ":   {"x": 5620, "y": 1460},
            "R_SU_PROJ":       {"x": 5620, "y": 2040},
            "R_SU_USER":       {"x": 5620, "y": 150, "via_a": [(2500, 2185), (2500, 150)], "via_b": [(6750, 150), (6750, 1920)]},
            "R_SD_PROJ":       {"x": 5620, "y": 2520},
            "R_SD_SU":         {"x": 6260, "y": 2400},
            "R_SD_USER":       {"x": 5460, "y": 2740, "via_a": [(2710, 2295), (3360, 2740), (5280, 2740)]},
            "R_MSG_PROJ":      {"x": 5620, "y": 3360},
            "R_MSG_USER":      {"x": 5620, "y": 3560, "via_a": [(2710, 2295), (3500, 3560), (5440, 3560)]},

            # USER <-> TASK
            "R_TASK_CREATOR":  {"x": 2980, "y": 2780},
            "R_TASK_ASSIGNEE": {"x": 3140, "y": 2980},
            "R_TASK_ASSIGNER": {"x": 3300, "y": 3180, "attr_arcs": [(240, 300)], "ring_r": (105, 150)},
            "R_TASK_COLLAB":   {"x": 3020, "y": 3440, "attr_arcs": [(120, 240)], "ring_r": (110, 155)},
            "R_TIMER":         {"x": 3240, "y": 3640, "attr_arcs": [(120, 240)], "ring_r": (110, 155)},
            "R_TASK_PROJ":     {"x": 4380, "y": 3680},
            "R_TASK_PARENT":   {"x": 4120, "y": 3830, "self_dir": "tr"},
            "R_TASK_DEP":      {"x": 4140, "y": 4170, "self_dir": "br"},

            # Kế hoạch & Chi phí
            "R_TB_USER":       {"x": 2490, "y": 2770},
            "R_TB_TASK":       {"x": 2860, "y": 3740},
            "R_TE_USER":       {"x": 3550, "y": 2690},
            "R_TE_PROJ":       {"x": 4480, "y": 2660},
            "R_TE_TASK":       {"x": 3920, "y": 3480},
            "R_TR_USER":       {"x": 4080, "y": 2580},
            "R_TR_PROJ":       {"x": 4860, "y": 2640},
            "R_TR_TASK":       {"x": 4560, "y": 3560},
            "R_TS_USER":       {"x": 1820, "y": 2480},
            "R_TS_SUBBY":      {"x": 1950, "y": 2610},
            "R_TS_REVBY":      {"x": 2080, "y": 2740},

            # Tài liệu & Bình luận
            "R_PAGE_PROJ":     {"x": 5180, "y": 3240},
            "R_PAGE_USER":     {"x": 4960, "y": 3860, "via_a": [(2710, 2295), (3660, 3860), (4820, 3860)]},
            "R_PAGE_CREATOR":  {"x": 5940, "y": 4200, "via_a": [(2500, 2185), (2500, 95), (6840, 95), (6840, 4200)]},
            "R_CMT_USER":      {"x": 5940, "y": 5060, "via_a": [(2500, 2185), (2500, 45), (6930, 45), (6930, 5060)]},
            "R_CMT_TASK":      {"x": 4680, "y": 4620},
            "R_CMT_MSG":       {"x": 5860, "y": 4540},
            "R_CMT_PAGE":      {"x": 5280, "y": 4640},
            "R_ATT_USER":      {"x": 1960, "y": 3180},

            # Lịch, Cuộc họp, Email, Thông báo
            "R_CS_USER":       {"x": 1120, "y": 3980, "via_a": [(2290, 2260), (1120, 3520)]},
            "R_CE_CS":         {"x": 1000, "y": 4920},
            "R_CE_TASK":       {"x": 2360, "y": 4760},
            "R_IE_USER":       {"x": 2120, "y": 3740},
            "R_IE_TASK":       {"x": 2920, "y": 4220},
            "R_REM_USER":      {"x": 2660, "y": 3960},
            "R_REM_TASK":      {"x": 3260, "y": 4380},
            "R_INB_USER":      {"x": 3960, "y": 4740, "via_a": [(2560, 2295), (2560, 4740)]},
            "R_INB_ACTOR":     {"x": 4140, "y": 4840, "via_a": [(2600, 2295), (2600, 4840)]},
            "R_INB_TASK":      {"x": 4120, "y": 4520},
            "R_MTG_CE":        {"x": 2480, "y": 5340},
            "R_MTG_USER":      {"x": 1820, "y": 5580, "via_a": [(2440, 2295), (1820, 4560)], "via_b": [(3460, 5580)]},
            "R_MTG_PAGE":      {"x": 4660, "y": 5260},
            "R_MTG_PROJ":      {"x": 5940, "y": 5580, "via_a": [(5110, 2225), (6740, 2225), (6740, 5580)], "via_b": [(3850, 5580)]},
        },
    },
]
