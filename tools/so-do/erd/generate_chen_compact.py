# -*- coding: utf-8 -*-
"""
Hướng 2: Sơ đồ ERD Chen / Merise (chuẩn mẫu IS201 UIT) RÚT GỌN cho báo cáo A4 ngang.
- Giữ 100% ký hiệu chuẩn mẫu: Thực thể (chữ nhật bo góc đen), Mối kết hợp (hình thoi đen),
  Thuộc tính (hình bầu dục, PK in đậm gạch chân, không vẽ FK), Bản số Merise (min,max).
- Lược bỏ cột cài đặt phụ (~40 cờ của users) và cột kỹ thuật (created_at, updated_at, deleted_at, *_text):
  mỗi thực thể chỉ giữ PK + 3-5 thuộc tính nghiệp vụ đại diện -> cực gọn, chữ to rõ trên A4 ngang.
- Gồm 5 trang:
    1. Tổng quan toàn hệ thống (33 thực thể + mối kết hợp lõi, ẩn bầu dục)
    2. Phân hệ 1: Tài khoản, Lịch làm việc & Mẫu cá nhân
    3. Phân hệ 2: Dự án, Thành viên, Trạng thái, Thảo luận & Tài liệu
    4. Phân hệ 3: Công việc, Phụ thuộc, Kế hoạch khung giờ & Chi phí
    5. Phân hệ 4: Tích hợp Lịch ngoài, Cuộc họp, Email & Thông báo / Lịch sử
- Xuất đồng thời: 5 SVG, 1 .drawio (5 tab), 1 .html tương tác.

Chạy:
  python tools/so-do/erd/generate_chen_compact.py
"""

from __future__ import annotations

import html
import json
import math
import sys
from pathlib import Path
from typing import Any
from xml.sax.saxutils import escape as xml_escape

ROOT = Path(__file__).resolve().parents[3]
sys.path.insert(0, str(Path(__file__).resolve().parent))

from generate import (  # noqa: E402
    aabb_overlap,
    compute_attr_oval_size,
    diamond_border_point,
    ellipse_border_point,
    measure_text,
    place_attrs_on_arcs,
    polyline_point_at_dist,
    rect_border_point,
    rounded_diamond_path,
    rounded_polyline_path,
)
from schema import GROUPS  # noqa: E402

OUT_DIR = ROOT / "docs" / "bao-cao" / "tai-nguyen" / "chuong-2" / "erd" / "chen-compact"

# ======================================================================================
# 1. THỰC THỂ VỚI THUỘC TÍNH CỐT LÕI (3-5 THUỘC TÍNH ĐẠI DIỆN / THỰC THỂ — SIÊU GỌN A4)
# ======================================================================================

COMPACT_ENTITIES: dict[str, dict[str, Any]] = {
    "USER":                 {"table": "users",                 "group": "tai_khoan", "pk": ["id"],         "attrs": ["name", "email", "role", "timezone", "is_locked", "inbox_token"]},
    "USER_EMAIL":           {"table": "user_emails",           "group": "tai_khoan", "pk": ["id"],         "attrs": ["email", "verified_at"]},
    "WORKING_HOUR":         {"table": "working_hours",         "group": "tai_khoan", "pk": ["id"],         "attrs": ["weekday", "start_time", "end_time"]},
    "AWAY_RANGE":           {"table": "away_ranges",           "group": "tai_khoan", "pk": ["id"],         "attrs": ["start_date", "end_date"]},
    "GOOGLE_CONNECTION":    {"table": "google_connections",    "group": "tich_hop",  "pk": ["id"],         "attrs": ["email", "scopes", "push_calendar", "needs_reconnect"]},
    "PROJECT_TEMPLATE":     {"table": "project_templates",     "group": "to_chuc",   "pk": ["id"],         "attrs": ["name", "content", "used_at"]},
    "FIELD_TEMPLATE":       {"table": "field_templates",       "group": "to_chuc",   "pk": ["id"],         "attrs": ["name", "type", "options", "format"]},

    "PROJECT":              {"table": "projects",              "group": "du_an",     "pk": ["id"],         "attrs": ["name", "status", "due_date", "work_days", "time_tracking"]},
    "PROJECT_INVITATION":   {"table": "project_invitations",   "group": "du_an",     "pk": ["id"],         "attrs": ["email", "role", "token", "expires_at"]},
    "PROJECT_BUDGET":       {"table": "project_budgets",       "group": "viec",      "pk": ["project_id"], "attrs": ["kind", "amount", "minutes", "currency", "alert_percent"], "weak": True},
    "STATUS_UPDATE":        {"table": "status_updates",        "group": "du_an",     "pk": ["id"],         "attrs": ["status", "title", "body", "highlights"]},
    "STATUS_DRAFT":         {"table": "status_drafts",         "group": "du_an",     "pk": ["id"],         "attrs": ["status", "title", "body", "collaborators"]},
    "MESSAGE":              {"table": "messages",              "group": "du_an",     "pk": ["id"],         "attrs": ["title", "body", "mentions", "last_activity_at"]},

    "FIELD":                {"table": "fields",                "group": "to_chuc",   "pk": ["id"],         "attrs": ["name", "type", "options", "system_key", "edit_access"]},
    "VIEW":                 {"table": "views",                 "group": "to_chuc",   "pk": ["id"],         "attrs": ["name", "type", "config", "is_default"]},
    "PAGE":                 {"table": "pages",                 "group": "tai_lieu",  "pk": ["id"],         "attrs": ["title", "content", "version", "category", "based_on_id"]},
    "PAGE_VERSION":         {"table": "page_versions",         "group": "tai_lieu",  "pk": ["id"],         "attrs": ["title", "content", "saved_at", "created_at"]},
    "COMMENT":              {"table": "comments",              "group": "tai_lieu",  "pk": ["id"],         "attrs": ["body", "thread", "quote", "resolved_at"]},
    "ATTACHMENT":           {"table": "attachments",           "group": "tai_lieu",  "pk": ["id"],         "attrs": ["attachable_type", "attachable_id", "kind", "name", "url"]},

    "TASK":                 {"table": "tasks",                 "group": "viec",      "pk": ["id"],         "attrs": ["title", "status", "due_at", "estimate_minutes", "planned_on", "is_milestone"]},
    "TIME_BLOCK":           {"table": "time_blocks",           "group": "viec",      "pk": ["id"],         "attrs": ["start_at", "end_at"]},
    "TIME_ENTRY":           {"table": "time_entries",          "group": "viec",      "pk": ["id"],         "attrs": ["minutes", "spent_on", "billable", "general"]},
    "TIMESHEET_SUBMISSION": {"table": "timesheet_submissions", "group": "viec",      "pk": ["id"],         "attrs": ["week", "status", "submitted_at", "reviewed_at"]},
    "TIMESHEET_ROW":        {"table": "timesheet_rows",        "group": "viec",      "pk": ["id"],         "attrs": ["week", "removed"]},

    "CALENDAR_SOURCE":      {"table": "calendar_sources",      "group": "tich_hop",  "pk": ["id"],         "attrs": ["name", "kind", "url", "google_calendar_id", "sync_minutes"]},
    "CALENDAR_EVENT":       {"table": "calendar_events",       "group": "tich_hop",  "pk": ["id"],         "attrs": ["uid", "title", "start_at", "end_at", "is_meeting", "conference_url"]},
    "MEETING":              {"table": "meetings",              "group": "tich_hop",  "pk": ["id"],         "attrs": ["title", "source", "status", "started_at", "transcript"]},
    "PROJECT_MEETING":      {"table": "project_meetings",      "group": "tich_hop",  "pk": ["id"],         "attrs": ["uid", "title", "start_at", "end_at", "conference_url", "agenda"]},
    "INBOUND_EMAIL":        {"table": "inbound_emails",        "group": "tich_hop",  "pk": ["id"],         "attrs": ["message_id", "subject", "sender", "received_at"]},

    "REMINDER_LOG":         {"table": "reminder_logs",         "group": "thong_bao", "pk": ["id"],         "attrs": ["stage", "due_at", "sent_at"]},
    "MENTION_LOG":          {"table": "mention_logs",          "group": "thong_bao", "pk": ["id"],         "attrs": ["mentionable_type", "mentionable_id", "created_at"]},
    "INBOX_NOTIFICATION":   {"table": "inbox_notifications",   "group": "thong_bao", "pk": ["id"],         "attrs": ["type", "data", "read_at", "archived_at"]},
    "AUDIT_LOG":            {"table": "audit_logs",            "group": "thong_bao", "pk": ["id"],         "attrs": ["action", "auditable_type", "auditable_id", "batch_id"]},
}

# Quan hệ cho các trang phân hệ (chuẩn Merise) + một số quan hệ gộp cho Overview siêu gọn
COMPACT_RELS: dict[str, dict[str, Any]] = {
    # Tài khoản
    "R_USER_REVIEWER": {"label": "Duyệt\ntimesheet", "a": "USER", "card_a": "(0,1)", "b": "USER", "card_b": "(0,n)", "role_a": "được duyệt", "role_b": "người duyệt"},
    "R_USER_EMAIL":    {"label": "Có email phụ", "a": "USER", "card_a": "(0,n)", "b": "USER_EMAIL", "card_b": "(1,1)"},
    "R_USER_WH":       {"label": "Làm việc theo", "a": "USER", "card_a": "(0,n)", "b": "WORKING_HOUR", "card_b": "(1,1)"},
    "R_USER_AWAY":     {"label": "Nghỉ phép", "a": "USER", "card_a": "(0,n)", "b": "AWAY_RANGE", "card_b": "(1,1)"},
    "R_USER_GOOGLE":   {"label": "Kết nối", "a": "USER", "card_a": "(0,1)", "b": "GOOGLE_CONNECTION", "card_b": "(1,1)"},
    "R_USER_PTPL":     {"label": "Lưu mẫu DA", "a": "USER", "card_a": "(0,n)", "b": "PROJECT_TEMPLATE", "card_b": "(1,1)"},
    "R_USER_FTPL":     {"label": "Lưu mẫu trường", "a": "USER", "card_a": "(0,n)", "b": "FIELD_TEMPLATE", "card_b": "(1,1)"},

    # Dự án & Tài liệu
    "R_PROJ_MEMBER":   {"label": "PROJECT_MEMBER", "assoc": True, "a": "USER", "card_a": "(0,n)", "b": "PROJECT", "card_b": "(1,n)", "attrs": ["role", "starred"]},
    "R_PROJ_RATE":     {"label": "PROJECT_RATE",   "assoc": True, "a": "USER", "card_a": "(0,n)", "b": "PROJECT", "card_b": "(0,n)", "attrs": ["rate"]},
    "R_INV_PROJ":      {"label": "Mời vào", "a": "PROJECT", "card_a": "(0,n)", "b": "PROJECT_INVITATION", "card_b": "(1,1)"},
    "R_INV_USER":      {"label": "Gửi mời", "a": "USER", "card_a": "(0,n)", "b": "PROJECT_INVITATION", "card_b": "(1,1)"},
    "R_BUDGET_PROJ":   {"label": "Ngân sách", "a": "PROJECT", "card_a": "(0,1)", "b": "PROJECT_BUDGET", "card_b": "(1,1)"},
    "R_SU_PROJ":       {"label": "Cập nhật", "a": "PROJECT", "card_a": "(0,n)", "b": "STATUS_UPDATE", "card_b": "(1,1)"},
    "R_SU_USER":       {"label": "Đăng bài", "a": "USER", "card_a": "(0,n)", "b": "STATUS_UPDATE", "card_b": "(1,1)"},
    "R_SD_PROJ":       {"label": "Nháp của", "a": "PROJECT", "card_a": "(0,n)", "b": "STATUS_DRAFT", "card_b": "(1,1)"},
    "R_SD_USER":       {"label": "Soạn nháp", "a": "USER", "card_a": "(0,n)", "b": "STATUS_DRAFT", "card_b": "(1,1)"},
    "R_SD_SU":         {"label": "Sửa từ", "a": "STATUS_UPDATE", "card_a": "(0,n)", "b": "STATUS_DRAFT", "card_b": "(0,1)"},
    "R_MSG_PROJ":      {"label": "Thảo luận", "a": "PROJECT", "card_a": "(0,n)", "b": "MESSAGE", "card_b": "(1,1)"},
    "R_MSG_USER":      {"label": "Viết tin", "a": "USER", "card_a": "(0,n)", "b": "MESSAGE", "card_b": "(1,1)"},
    "R_FLD_PROJ":      {"label": "Trường DA", "a": "PROJECT", "card_a": "(0,n)", "b": "FIELD", "card_b": "(0,1)"},
    "R_FLD_USER":      {"label": "Trường riêng", "a": "USER", "card_a": "(0,n)", "b": "FIELD", "card_b": "(0,1)"},
    "R_VW_PROJ":       {"label": "Tab DA", "a": "PROJECT", "card_a": "(0,n)", "b": "VIEW", "card_b": "(0,1)"},
    "R_VW_USER":       {"label": "Tab riêng", "a": "USER", "card_a": "(0,n)", "b": "VIEW", "card_b": "(0,1)"},
    "R_PAGE_PROJ":     {"label": "Trang DA", "a": "PROJECT", "card_a": "(0,n)", "b": "PAGE", "card_b": "(0,1)"},
    "R_PAGE_USER":     {"label": "Sở hữu / tạo", "a": "USER", "card_a": "(0,n)", "b": "PAGE", "card_b": "(1,1)"},
    "R_PV_PAGE":       {"label": "Lịch sử bản", "a": "PAGE", "card_a": "(0,n)", "b": "PAGE_VERSION", "card_b": "(1,1)"},
    "R_PV_USER":       {"label": "Lưu bản", "a": "USER", "card_a": "(0,n)", "b": "PAGE_VERSION", "card_b": "(0,1)"},
    "R_CMT_USER":      {"label": "Viết BL", "a": "USER", "card_a": "(0,n)", "b": "COMMENT", "card_b": "(1,1)"},
    "R_CMT_TASK":      {"label": "BL việc", "a": "TASK", "card_a": "(0,n)", "b": "COMMENT", "card_b": "(0,1)"},
    "R_CMT_MSG":       {"label": "Trả lời", "a": "MESSAGE", "card_a": "(0,n)", "b": "COMMENT", "card_b": "(0,1)"},
    "R_CMT_PAGE":      {"label": "BL trang", "a": "PAGE", "card_a": "(0,n)", "b": "COMMENT", "card_b": "(0,1)"},
    "R_ATT_USER":      {"label": "Tải tệp", "a": "USER", "card_a": "(0,n)", "b": "ATTACHMENT", "card_b": "(1,1)"},

    # Công việc & Chi phí
    "R_TASK_PROJ":     {"label": "Gồm việc", "a": "PROJECT", "card_a": "(0,n)", "b": "TASK", "card_b": "(0,1)"},
    "R_TASK_PARENT":   {"label": "Việc con", "a": "TASK", "card_a": "(0,n)", "b": "TASK", "card_b": "(0,1)", "role_a": "cha", "role_b": "con"},
    "R_TASK_DEP":      {"label": "DEPENDS_ON", "assoc": True, "a": "TASK", "card_a": "(0,n)", "b": "TASK", "card_b": "(0,n)", "role_a": "bị chặn", "role_b": "chặn"},
    "R_TASK_CREATOR":  {"label": "Tạo việc", "a": "USER", "card_a": "(0,n)", "b": "TASK", "card_b": "(1,1)"},
    "R_TASK_ASSIGNEE": {"label": "Phụ trách", "a": "USER", "card_a": "(0,n)", "b": "TASK", "card_b": "(0,1)"},
    "R_TASK_ASSIGNER": {"label": "Giao việc", "a": "USER", "card_a": "(0,n)", "b": "TASK", "card_b": "(0,1)", "attrs": ["assigned_at"]},
    "R_TASK_USER_ALL": {"label": "Tạo / Giao /\nPhụ trách", "a": "USER", "card_a": "(0,n)", "b": "TASK", "card_b": "(1,1)"},  # gộp trên Overview cho sạch
    "R_TASK_COLLAB":   {"label": "COLLABORATOR", "assoc": True, "a": "USER", "card_a": "(0,n)", "b": "TASK", "card_b": "(0,n)", "attrs": ["created_at"]},
    "R_TIMER":         {"label": "TIMER",        "assoc": True, "a": "USER", "card_a": "(0,1)", "b": "TASK", "card_b": "(0,n)", "attrs": ["started_at"]},
    "R_TB_TASK":       {"label": "Xếp khung giờ", "a": "TASK", "card_a": "(0,n)", "b": "TIME_BLOCK", "card_b": "(1,1)"},
    "R_TB_USER":       {"label": "Lập lịch", "a": "USER", "card_a": "(0,n)", "b": "TIME_BLOCK", "card_b": "(1,1)"},
    "R_TE_USER":       {"label": "Ghi giờ", "a": "USER", "card_a": "(0,n)", "b": "TIME_ENTRY", "card_b": "(1,1)"},
    "R_TE_TASK":       {"label": "Giờ việc", "a": "TASK", "card_a": "(0,n)", "b": "TIME_ENTRY", "card_b": "(0,1)"},
    "R_TE_PROJ":       {"label": "Giờ DA", "a": "PROJECT", "card_a": "(0,n)", "b": "TIME_ENTRY", "card_b": "(0,1)"},
    "R_TS_USER":       {"label": "Nộp tuần", "a": "USER", "card_a": "(0,n)", "b": "TIMESHEET_SUBMISSION", "card_b": "(1,1)"},
    "R_TS_REV":        {"label": "Nộp hộ / Duyệt", "a": "USER", "card_a": "(0,n)", "b": "TIMESHEET_SUBMISSION", "card_b": "(0,1)"},
    "R_TR_USER":       {"label": "Dòng bảng giờ", "a": "USER", "card_a": "(0,n)", "b": "TIMESHEET_ROW", "card_b": "(1,1)"},
    "R_TR_PROJ":       {"label": "Dòng DA", "a": "PROJECT", "card_a": "(0,n)", "b": "TIMESHEET_ROW", "card_b": "(0,1)"},
    "R_TR_TASK":       {"label": "Dòng việc", "a": "TASK", "card_a": "(0,n)", "b": "TIMESHEET_ROW", "card_b": "(0,1)"},

    # Tích hợp & Thông báo
    "R_CS_USER":       {"label": "Gắn lịch", "a": "USER", "card_a": "(0,n)", "b": "CALENDAR_SOURCE", "card_b": "(1,1)"},
    "R_CE_CS":         {"label": "Đồng bộ", "a": "CALENDAR_SOURCE", "card_a": "(0,n)", "b": "CALENDAR_EVENT", "card_b": "(1,1)"},
    "R_CE_TASK":       {"label": "Chuyển việc", "a": "TASK", "card_a": "(0,1)", "b": "CALENDAR_EVENT", "card_b": "(0,1)"},
    "R_MTG_USER":      {"label": "Tạo họp", "a": "USER", "card_a": "(0,n)", "b": "MEETING", "card_b": "(1,1)"},
    "R_MTG_PROJ":      {"label": "Họp DA", "a": "PROJECT", "card_a": "(0,n)", "b": "MEETING", "card_b": "(0,1)"},
    "R_MTG_PAGE":      {"label": "Biên bản", "a": "PAGE", "card_a": "(0,1)", "b": "MEETING", "card_b": "(0,1)"},
    "R_MTG_CE":        {"label": "Khớp lịch", "a": "CALENDAR_EVENT", "card_a": "(0,n)", "b": "MEETING", "card_b": "(0,1)"},
    "R_PM_PROJ":       {"label": "Lên lịch họp", "a": "PROJECT", "card_a": "(0,n)", "b": "PROJECT_MEETING", "card_b": "(1,1)"},
    "R_PM_USER":       {"label": "Tổ chức", "a": "USER", "card_a": "(0,n)", "b": "PROJECT_MEETING", "card_b": "(0,1)"},
    "R_IE_USER":       {"label": "Nhận thư", "a": "USER", "card_a": "(0,n)", "b": "INBOUND_EMAIL", "card_b": "(1,1)"},
    "R_IE_TASK":       {"label": "Tạo từ thư", "a": "TASK", "card_a": "(0,n)", "b": "INBOUND_EMAIL", "card_b": "(0,1)"},
    "R_REM_USER":      {"label": "Nhận nhắc", "a": "USER", "card_a": "(0,n)", "b": "REMINDER_LOG", "card_b": "(1,1)"},
    "R_REM_TASK":      {"label": "Nhắc việc", "a": "TASK", "card_a": "(0,n)", "b": "REMINDER_LOG", "card_b": "(1,1)"},
    "R_MEN_USER":      {"label": "Nhắc (@)", "a": "USER", "card_a": "(0,n)", "b": "MENTION_LOG", "card_b": "(1,1)"},
    "R_INB_USER":      {"label": "Nhận / Gây TB", "a": "USER", "card_a": "(0,n)", "b": "INBOX_NOTIFICATION", "card_b": "(1,1)"},
    "R_INB_TASK":      {"label": "TB việc", "a": "TASK", "card_a": "(0,n)", "b": "INBOX_NOTIFICATION", "card_b": "(0,1)"},
    "R_AUD_USER":      {"label": "Thực hiện", "a": "USER", "card_a": "(0,n)", "b": "AUDIT_LOG", "card_b": "(0,1)"},
    "R_AUD_PROJ":      {"label": "Ghi vết DA", "a": "PROJECT", "card_a": "(0,n)", "b": "AUDIT_LOG", "card_b": "(0,1)"},
}


# ======================================================================================
# 2. CẤU HÌNH 5 TRANG SƠ ĐỒ TỈ LỆ A4 NGANG (~1.45:1) SIÊU THOÁNG ĐẸP
# ======================================================================================

COMPACT_PAGES = [
    # --- Trang 1: Tổng quan 33 Thực thể (ẩn bầu dục, gộp gọn đường phụ -> siêu rõ A4 ngang!) ---
    {
        "key": "overview",
        "tab": "Tổng quan (33 thực thể)",
        "title": "ERD KAIRO — TỔNG QUAN THỰC THỂ & MỐI KẾT HỢP (CHUẨN CHEN / MERISE)",
        "subtitle": "33 Thực thể + 5 bảng trung gian (hình thoi viền đôi) · Bản rút gọn cho báo cáo A4 ngang (ẩn thuộc tính bầu dục để thấy rõ kiến trúc liên kết)",
        "filename": "kairo-erd-chen-tong-quan",
        "show_attrs": False,
        "entities": {
            "USER":    {"x": 1060, "y": 900,  "w": 300, "h": 88},
            "PROJECT": {"x": 2080, "y": 900,  "w": 250, "h": 84},
            "TASK":    {"x": 1560, "y": 1580, "w": 250, "h": 84},

            # Cánh trái (chỉ nối USER)
            "USER_EMAIL":           {"x": 240, "y": 240},
            "WORKING_HOUR":         {"x": 240, "y": 460},
            "AWAY_RANGE":           {"x": 240, "y": 680},
            "GOOGLE_CONNECTION":    {"x": 240, "y": 900},
            "PROJECT_TEMPLATE":     {"x": 240, "y": 1120},
            "FIELD_TEMPLATE":       {"x": 240, "y": 1340},
            "CALENDAR_SOURCE":      {"x": 240, "y": 1620},
            "CALENDAR_EVENT":       {"x": 620, "y": 1920},

            # Hàng trên (USER <-> PROJECT)
            "MENTION_LOG":          {"x": 660,  "y": 240},
            "AUDIT_LOG":            {"x": 1060, "y": 240},
            "FIELD":                {"x": 1440, "y": 240},
            "VIEW":                 {"x": 1800, "y": 240},
            "PROJECT_MEETING":      {"x": 2160, "y": 240},
            "PROJECT_INVITATION":   {"x": 1580, "y": 600},

            # Cánh phải (PROJECT)
            "PROJECT_BUDGET":       {"x": 2740, "y": 460},
            "STATUS_UPDATE":        {"x": 2740, "y": 760},
            "STATUS_DRAFT":         {"x": 2740, "y": 1080},
            "MESSAGE":              {"x": 2740, "y": 1400},

            # Cánh dưới-phải (Tài liệu & Bình luận)
            "PAGE":                 {"x": 2320, "y": 1620},
            "PAGE_VERSION":         {"x": 2740, "y": 1760},
            "COMMENT":              {"x": 2320, "y": 1940},

            # Lõi giữa (Kế hoạch & Chi phí)
            "TIMESHEET_SUBMISSION": {"x": 640,  "y": 1180},
            "ATTACHMENT":           {"x": 640,  "y": 1420},
            "TIME_BLOCK":           {"x": 1020, "y": 1340},
            "TIME_ENTRY":           {"x": 1800, "y": 1270},
            "TIMESHEET_ROW":        {"x": 2120, "y": 1270},

            # Đáy dưới (Email, Thông báo, Cuộc họp)
            "INBOUND_EMAIL":        {"x": 1020, "y": 1860},
            "REMINDER_LOG":         {"x": 1320, "y": 1860},
            "INBOX_NOTIFICATION":   {"x": 1900, "y": 1880},
            "MEETING":              {"x": 1560, "y": 2120},
        },
        "rels": {
            "R_USER_REVIEWER": {"x": 830,  "y": 730, "self_dir": "tl"},
            "R_USER_EMAIL":    {"x": 580,  "y": 460},
            "R_USER_WH":       {"x": 580,  "y": 620},
            "R_USER_AWAY":     {"x": 580,  "y": 765},
            "R_USER_GOOGLE":   {"x": 580,  "y": 900},
            "R_USER_PTPL":     {"x": 540,  "y": 1005},
            "R_USER_FTPL":     {"x": 450,  "y": 1245},

            "R_MEN_USER":      {"x": 820,  "y": 530},
            "R_AUD_USER":      {"x": 1060, "y": 545},
            "R_AUD_PROJ":      {"x": 1340, "y": 405},
            "R_FLD_USER":      {"x": 1235, "y": 530},
            "R_FLD_PROJ":      {"x": 1680, "y": 450},
            "R_VW_USER":       {"x": 1415, "y": 495},
            "R_VW_PROJ":       {"x": 1910, "y": 495},
            "R_PM_USER":       {"x": 1765, "y": 380},
            "R_PM_PROJ":       {"x": 2120, "y": 535},

            "R_INV_USER":      {"x": 1315, "y": 695},
            "R_INV_PROJ":      {"x": 1845, "y": 695},
            "R_PROJ_MEMBER":   {"x": 1580, "y": 825},
            "R_PROJ_RATE":     {"x": 1580, "y": 980},

            "R_BUDGET_PROJ":   {"x": 2420, "y": 635},
            "R_SU_PROJ":       {"x": 2420, "y": 830},
            "R_SU_USER":       {"x": 2440, "y": 125, "via_a": [(1060, 856), (1060, 125)], "via_b": [(2920, 125), (2920, 760)]},
            "R_SD_PROJ":       {"x": 2420, "y": 1015},
            "R_SD_SU":         {"x": 2740, "y": 920},
            "R_SD_USER":       {"x": 2420, "y": 1140, "via_a": [(1210, 944), (1440, 1140), (2320, 1140)]},
            "R_MSG_PROJ":      {"x": 2420, "y": 1280},
            "R_MSG_USER":      {"x": 2420, "y": 1400, "via_a": [(1210, 944), (1480, 1400), (2320, 1400)]},

            "R_TASK_USER_ALL": {"x": 1310, "y": 1170},
            "R_TASK_COLLAB":   {"x": 1285, "y": 1310},
            "R_TIMER":         {"x": 1410, "y": 1400},
            "R_TASK_PROJ":     {"x": 1850, "y": 1410},
            "R_TASK_PARENT":   {"x": 1835, "y": 1525, "self_dir": "tr"},
            "R_TASK_DEP":      {"x": 1835, "y": 1690, "self_dir": "br"},

            "R_TB_USER":       {"x": 1070, "y": 1160},
            "R_TB_TASK":       {"x": 1190, "y": 1495},
            "R_TE_USER":       {"x": 1590, "y": 1140},
            "R_TE_PROJ":       {"x": 1950, "y": 1095},
            "R_TE_TASK":       {"x": 1685, "y": 1435},
            "R_TR_USER":       {"x": 1750, "y": 1070},
            "R_TR_PROJ":       {"x": 2110, "y": 1095},
            "R_TR_TASK":       {"x": 2030, "y": 1475},
            "R_TS_USER":       {"x": 740,  "y": 1030},
            "R_TS_REV":        {"x": 910,  "y": 1085},

            "R_PAGE_PROJ":     {"x": 2275, "y": 1265},
            "R_PAGE_USER":     {"x": 2640, "y": 1560, "via_a": [(1060, 856), (1060, 75), (2980, 75), (2980, 1560)]},
            "R_PV_PAGE":       {"x": 2530, "y": 1690},
            "R_PV_USER":       {"x": 2940, "y": 1760, "via_a": [(1060, 856), (1060, 55), (3085, 55), (3085, 1760)]},
            "R_CMT_USER":      {"x": 2640, "y": 1940, "via_a": [(1060, 856), (1060, 35), (3135, 35), (3135, 1940)]},
            "R_CMT_TASK":      {"x": 2035, "y": 1790},
            "R_CMT_MSG":       {"x": 2550, "y": 1840},
            "R_CMT_PAGE":      {"x": 2320, "y": 1785},
            "R_ATT_USER":      {"x": 830,  "y": 1265},

            "R_CS_USER":       {"x": 450,  "y": 1405},
            "R_CE_CS":         {"x": 410,  "y": 1790},
            "R_CE_TASK":       {"x": 920,  "y": 1720},
            "R_IE_USER":       {"x": 900,  "y": 1525},
            "R_IE_TASK":       {"x": 1245, "y": 1745},
            "R_REM_USER":      {"x": 1150, "y": 1605},
            "R_REM_TASK":      {"x": 1430, "y": 1745},
            "R_INB_USER":      {"x": 1560, "y": 1825, "via_a": [(1095, 944), (1095, 1825)]},
            "R_INB_TASK":      {"x": 1730, "y": 1765},
            "R_MTG_CE":        {"x": 1060, "y": 2120},
            "R_MTG_USER":      {"x": 790,  "y": 2120, "via_a": [(960, 944), (790, 1520)]},
            "R_MTG_PAGE":      {"x": 1990, "y": 2065},
            "R_MTG_PROJ":      {"x": 2680, "y": 2120, "via_a": [(2205, 920), (2910, 1140), (2910, 2120)]},
        },
    },

    # --- Trang 2: Phân hệ 1 — Tài khoản, Lịch cá nhân & Mẫu (cực gọn A4 ngang!) ---
    {
        "key": "01-tai-khoan",
        "tab": "1. Tài khoản & Lịch cá nhân",
        "title": "ERD KAIRO — PHÂN HỆ 1: TÀI KHOẢN, LỊCH LÀM VIỆC & MẪU CÁ NHÂN (RÚT GỌN A4)",
        "subtitle": "Chuẩn Chen / Merise (UIT) — 7 thực thể, 7 mối kết hợp, hiển thị khóa chính và các thuộc tính nghiệp vụ cốt lõi",
        "filename": "kairo-erd-chen-01-tai-khoan",
        "show_attrs": True,
        "entities": {
            "USER":              {"x": 1020, "y": 620,  "w": 190, "h": 72, "attr_arcs": [(200, 325)], "ring_r": (150, 215)},
            "USER_EMAIL":        {"x": 380,  "y": 320,  "attr_arcs": [(125, 255)], "ring_r": (135, 185)},
            "WORKING_HOUR":      {"x": 340,  "y": 670,  "attr_arcs": [(115, 250)], "ring_r": (140, 190)},
            "AWAY_RANGE":        {"x": 460,  "y": 1010, "attr_arcs": [(95, 245)],  "ring_r": (135, 185)},
            "GOOGLE_CONNECTION": {"x": 1020, "y": 1070, "attr_arcs": [(20, 160)],  "ring_r": (150, 215)},
            "PROJECT_TEMPLATE":  {"x": 1620, "y": 1000, "attr_arcs": [(-20, 125)], "ring_r": (145, 200)},
            "FIELD_TEMPLATE":    {"x": 1720, "y": 665,  "attr_arcs": [(-70, 70)],  "ring_r": (145, 200)},
        },
        "rels": {
            "R_USER_REVIEWER": {"x": 1315, "y": 425, "self_dir": "tr"},
            "R_USER_EMAIL":    {"x": 695,  "y": 465},
            "R_USER_WH":       {"x": 680,  "y": 645},
            "R_USER_AWAY":     {"x": 740,  "y": 835},
            "R_USER_GOOGLE":   {"x": 1020, "y": 850},
            "R_USER_PTPL":     {"x": 1335, "y": 830},
            "R_USER_FTPL":     {"x": 1390, "y": 665},
        },
    },

    # --- Trang 3: Phân hệ 2 — Dự án, Trao đổi & Tài liệu (gọn A4 ngang!) ---
    {
        "key": "02-du-an-tai-lieu",
        "tab": "2. Dự án, Trao đổi & Tài liệu",
        "title": "ERD KAIRO — PHÂN HỆ 2: DỰ ÁN, THÀNH VIÊN, TRẠNG THÁI, THẢO LUẬN & TÀI LIỆU (RÚT GỌN A4)",
        "subtitle": "Chuẩn Chen / Merise (UIT) — 14 thực thể (gồm PAGE_VERSION mới 2026-12-05), 25 mối kết hợp (gồm PROJECT_MEMBER, PROJECT_RATE), thuộc tính cốt lõi",
        "filename": "kairo-erd-chen-02-du-an-tai-lieu",
        "show_attrs": True,
        "entities": {
            "USER":               {"x": 380,  "y": 880,  "w": 195, "h": 78, "brief": True, "attr_arcs": [(140, 220)], "ring_r": (140, 190)},
            "PROJECT":            {"x": 1340, "y": 770,  "w": 195, "h": 78, "attr_arcs": [(-45, 45), (135, 170)], "ring_r": (150, 210)},
            "FIELD":              {"x": 860,  "y": 240,  "attr_arcs": [(195, 345)], "ring_r": (145, 200)},
            "VIEW":               {"x": 1380, "y": 240,  "attr_arcs": [(200, 340)], "ring_r": (140, 195)},
            "PROJECT_INVITATION": {"x": 860,  "y": 1040, "attr_arcs": [(20, 160)],  "ring_r": (140, 190)},
            "PROJECT_BUDGET":     {"x": 1990, "y": 330,  "attr_arcs": [(-80, 75)],  "ring_r": (150, 210)},
            "STATUS_UPDATE":      {"x": 1990, "y": 770,  "attr_arcs": [(-65, 65)],  "ring_r": (145, 200)},
            "STATUS_DRAFT":       {"x": 1990, "y": 1220, "attr_arcs": [(-55, 95)],  "ring_r": (145, 200)},
            "MESSAGE":            {"x": 1400, "y": 1350, "attr_arcs": [(-25, 115)], "ring_r": (145, 200)},
            "PAGE":               {"x": 860,  "y": 1680, "attr_arcs": [(40, 145)],  "ring_r": (150, 205)},
            "PAGE_VERSION":       {"x": 360,  "y": 1960, "attr_arcs": [(110, 250)], "ring_r": (140, 195)},
            "COMMENT":            {"x": 1400, "y": 1820, "attr_arcs": [(10, 150)],  "ring_r": (145, 200)},
            "TASK":               {"x": 1960, "y": 1820, "w": 180, "h": 68, "brief": True, "attr_arcs": [(-55, 55)], "ring_r": (135, 185)},
            "ATTACHMENT":         {"x": 360,  "y": 1520, "attr_arcs": [(95, 265)],  "ring_r": (150, 210)},
        },
        "rels": {
            "R_FLD_USER":    {"x": 585,  "y": 420},
            "R_FLD_PROJ":    {"x": 1110, "y": 465},
            "R_VW_USER":     {"x": 845,  "y": 500, "via_a": [(478, 845), (665, 500)]},
            "R_VW_PROJ":     {"x": 1365, "y": 495},
            "R_PROJ_MEMBER": {"x": 860,  "y": 670, "attr_arcs": [(225, 315)], "ring_r": (105, 145)},
            "R_PROJ_RATE":   {"x": 860,  "y": 850, "attr_arcs": [(40, 140)],  "ring_r": (100, 140)},
            "R_INV_USER":    {"x": 620,  "y": 1030},
            "R_INV_PROJ":    {"x": 1120, "y": 955},
            "R_BUDGET_PROJ": {"x": 1665, "y": 505},
            "R_SU_PROJ":     {"x": 1675, "y": 770},
            "R_SU_USER":     {"x": 1675, "y": 115, "via_a": [(380, 841), (380, 75), (1675, 75)], "via_b": [(2295, 115), (2295, 770)]},
            "R_SD_PROJ":     {"x": 1665, "y": 1030},
            "R_SD_SU":       {"x": 1990, "y": 995},
            "R_SD_USER":     {"x": 1245, "y": 1220, "via_a": [(478, 910), (630, 1220)]},
            "R_MSG_PROJ":    {"x": 1390, "y": 1065},
            "R_MSG_USER":    {"x": 1035, "y": 1315, "via_a": [(478, 905), (720, 1315)]},
            "R_PAGE_PROJ":   {"x": 1130, "y": 1445},
            "R_PAGE_USER":   {"x": 620,  "y": 1445},
            "R_PV_PAGE":     {"x": 610,  "y": 1830},
            "R_PV_USER":     {"x": 68,   "y": 1205, "via_a": [(282, 880), (68, 880)], "via_b": [(68, 1960)]},
            "R_CMT_USER":    {"x": 1030, "y": 2030, "via_a": [(430, 919), (660, 2030)]},
            "R_CMT_MSG":     {"x": 1400, "y": 1595},
            "R_CMT_PAGE":    {"x": 1140, "y": 1775},
            "R_CMT_TASK":    {"x": 1685, "y": 1820},
            "R_ATT_USER":    {"x": 370,  "y": 1205},
        },
    },

    # --- Trang 4: Phân hệ 3 — Công việc, Kế hoạch khung giờ & Chi phí (gọn A4 ngang!) ---
    {
        "key": "03-cong-viec-chi-phi",
        "tab": "3. Công việc, Kế hoạch & Chi phí",
        "title": "ERD KAIRO — PHÂN HỆ 3: CÔNG VIỆC, PHỤ THUỘC, KẾ HOẠCH KHUNG GIỜ & CHI PHÍ (RÚT GỌN A4)",
        "subtitle": "Chuẩn Chen / Merise (UIT) — 7 thực thể, 18 mối kết hợp (gồm DEPENDS_ON, COLLABORATOR, TIMER và thuộc tính assigned_at)",
        "filename": "kairo-erd-chen-03-cong-viec-chi-phi",
        "show_attrs": True,
        "entities": {
            "USER":                 {"x": 380,  "y": 780,  "w": 195, "h": 80, "brief": True, "attr_arcs": [(135, 225)], "ring_r": (140, 190)},
            "TASK":                 {"x": 1340, "y": 640,  "w": 205, "h": 80, "attr_arcs": [(195, 315)], "ring_r": (155, 220)},
            "PROJECT":              {"x": 2040, "y": 780,  "w": 195, "h": 76, "brief": True, "attr_arcs": [(-50, 50)], "ring_r": (140, 190)},
            "TIME_BLOCK":           {"x": 880,  "y": 1180, "attr_arcs": [(40, 140)],  "ring_r": (130, 175)},
            "TIME_ENTRY":           {"x": 1380, "y": 1320, "attr_arcs": [(20, 160)],  "ring_r": (145, 200)},
            "TIMESHEET_ROW":        {"x": 1930, "y": 1320, "attr_arcs": [(-15, 115)], "ring_r": (135, 180)},
            "TIMESHEET_SUBMISSION": {"x": 380,  "y": 1390, "attr_arcs": [(50, 215)],  "ring_r": (145, 200)},
        },
        "rels": {
            "R_TASK_PARENT":   {"x": 1680, "y": 395, "self_dir": "tr"},
            "R_TASK_DEP":      {"x": 1795, "y": 560, "self_dir": "r"},
            "R_TASK_PROJ":     {"x": 1720, "y": 765},
            "R_TASK_CREATOR":  {"x": 860,  "y": 350},
            "R_TASK_ASSIGNEE": {"x": 860,  "y": 485},
            "R_TASK_ASSIGNER": {"x": 860,  "y": 625, "attr_arcs": [(240, 300)], "ring_r": (92, 130)},
            "R_TASK_COLLAB":   {"x": 860,  "y": 775, "attr_arcs": [(60, 120)],  "ring_r": (95, 130)},
            "R_TIMER":         {"x": 860,  "y": 930, "attr_arcs": [(60, 120)],  "ring_r": (92, 130)},
            "R_TB_USER":       {"x": 635,  "y": 1060},
            "R_TB_TASK":       {"x": 1120, "y": 1005},
            "R_TE_USER":       {"x": 910,  "y": 1365, "via_a": [(478, 815), (675, 1365)]},
            "R_TE_TASK":       {"x": 1365, "y": 1020},
            "R_TE_PROJ":       {"x": 1725, "y": 1060},
            "R_TR_USER":       {"x": 1165, "y": 1600, "via_a": [(450, 820), (610, 1600)], "via_b": [(1930, 1600)]},
            "R_TR_TASK":       {"x": 1625, "y": 1135},
            "R_TR_PROJ":       {"x": 1985, "y": 1060},
            "R_TS_USER":       {"x": 295,  "y": 1095},
            "R_TS_REV":        {"x": 465,  "y": 1095},
        },
    },

    # --- Trang 5: Phân hệ 4 — Lịch ngoài, Cuộc họp, Email & Thông báo (gọn A4 ngang!) ---
    {
        "key": "04-tich-hop-thong-bao",
        "tab": "4. Tích hợp, Họp & Thông báo",
        "title": "ERD KAIRO — PHÂN HỆ 4: LỊCH NGOÀI, CUỘC HỌP, EMAIL-TO-TASK & THÔNG BÁO (RÚT GỌN A4)",
        "subtitle": "Chuẩn Chen / Merise (UIT) — 13 thực thể (gồm PROJECT_MEETING mới 2026-12-02), 18 mối kết hợp, thuộc tính cốt lõi",
        "filename": "kairo-erd-chen-04-tich-hop-thong-bao",
        "show_attrs": True,
        "entities": {
            "USER":               {"x": 1140, "y": 870,  "w": 200, "h": 78, "brief": True, "attr_arcs": [(225, 315)], "ring_r": (135, 185)},
            "PROJECT":            {"x": 1900, "y": 740,  "w": 190, "h": 74, "brief": True, "attr_arcs": [(-45, 45)], "ring_r": (135, 185)},
            "TASK":               {"x": 1140, "y": 1450, "w": 190, "h": 74, "brief": True, "attr_arcs": [(45, 135)], "ring_r": (135, 185)},
            "PAGE":               {"x": 1900, "y": 1450, "w": 175, "h": 68, "brief": True, "attr_arcs": [(-35, 65)], "ring_r": (130, 180)},
            "CALENDAR_SOURCE":    {"x": 400,  "y": 890,  "attr_arcs": [(115, 255)], "ring_r": (150, 210)},
            "CALENDAR_EVENT":     {"x": 400,  "y": 1500, "attr_arcs": [(85, 245)],  "ring_r": (155, 220)},
            "MEETING":            {"x": 1520, "y": 1820, "attr_arcs": [(15, 165)],  "ring_r": (150, 210)},
            "PROJECT_MEETING":    {"x": 1900, "y": 280,  "attr_arcs": [(-155, 30)], "ring_r": (155, 215)},
            "INBOUND_EMAIL":      {"x": 740,  "y": 1190, "attr_arcs": [(135, 235)], "ring_r": (140, 190)},
            "REMINDER_LOG":       {"x": 1140, "y": 1160, "attr_arcs": [(-35, 35)],  "ring_r": (130, 175)},
            "INBOX_NOTIFICATION": {"x": 1560, "y": 1160, "attr_arcs": [(-35, 45)],  "ring_r": (145, 195)},
            "MENTION_LOG":        {"x": 580,  "y": 320,  "attr_arcs": [(140, 275)], "ring_r": (135, 185)},
            "AUDIT_LOG":          {"x": 1240, "y": 300,  "attr_arcs": [(190, 345)], "ring_r": (145, 200)},
        },
        "rels": {
            "R_CS_USER":  {"x": 770,  "y": 870},
            "R_CE_CS":    {"x": 400,  "y": 1195},
            "R_CE_TASK":  {"x": 775,  "y": 1475},
            "R_IE_USER":  {"x": 925,  "y": 1030},
            "R_IE_TASK":  {"x": 925,  "y": 1335},
            "R_REM_USER": {"x": 1140, "y": 1015},
            "R_REM_TASK": {"x": 1140, "y": 1305},
            "R_INB_USER": {"x": 1370, "y": 1020},
            "R_INB_TASK": {"x": 1365, "y": 1335},
            "R_MTG_CE":   {"x": 950,  "y": 1820, "via_a": [(400, 1533), (400, 1820)]},
            "R_MTG_PAGE": {"x": 1735, "y": 1645},
            "R_MTG_PROJ": {"x": 2180, "y": 1280, "via_a": [(1995, 740), (2180, 740)], "via_b": [(2180, 1820)]},
            "R_MTG_USER": {"x": 1500, "y": 1590, "via_a": [(1240, 895), (1860, 895), (1860, 1345), (1590, 1510)]},
            "R_PM_PROJ":  {"x": 1900, "y": 510},
            "R_PM_USER":  {"x": 1625, "y": 575},
            "R_MEN_USER": {"x": 850,  "y": 585},
            "R_AUD_USER": {"x": 1185, "y": 585},
            "R_AUD_PROJ": {"x": 1550, "y": 395},
        },
    },
]


# ======================================================================================
# 3. XÂY DỰNG SCENE, SVG, DRAWIO, HTML (DÙNG CHUNG STYLE CHUẨN MẪU IS201)
# ======================================================================================

def build_compact_scene(page_cfg: dict[str, Any]) -> dict[str, Any]:
    show_attrs = page_cfg["show_attrs"]
    ent_nodes: dict[str, dict[str, Any]] = {}
    rel_nodes: dict[str, dict[str, Any]] = {}
    attr_nodes: list[dict[str, Any]] = []

    for ename, cfg in page_cfg["entities"].items():
        edata = COMPACT_ENTITIES[ename]
        tw, _ = measure_text(ename, 15.0, bold=True)
        w = cfg.get("w", max(144.0, tw + 36.0))
        h = cfg.get("h", 62.0)
        ent_nodes[ename] = {
            "id": ename, "label": ename, "table": edata["table"],
            "group": edata["group"], "weak": edata.get("weak", False),
            "brief": cfg.get("brief", False),
            "x": float(cfg["x"]), "y": float(cfg["y"]), "w": float(w), "h": float(h),
        }

    for rid, rcfg in page_cfg["rels"].items():
        rdata = COMPACT_RELS[rid]
        label = rdata["label"]
        is_assoc = rdata.get("assoc", False)
        tw, th = measure_text(label, 12.6 if not is_assoc else 12.8, bold=is_assoc)
        w = rcfg.get("w", max(106.0 if not is_assoc else 148.0, tw * 1.46 + 38.0))
        h = rcfg.get("h", max(58.0 if not is_assoc else 70.0, th * 1.8 + 24.0))
        grp = COMPACT_ENTITIES[rdata["b"]]["group"]
        rel_nodes[rid] = {
            "id": rid, "label": label, "assoc": is_assoc,
            "a": rdata["a"], "b": rdata["b"],
            "card_a": rdata["card_a"], "card_b": rdata["card_b"],
            "role_a": rdata.get("role_a"), "role_b": rdata.get("role_b"),
            "group": grp, "x": float(rcfg["x"]), "y": float(rcfg["y"]),
            "w": float(w), "h": float(h),
            "self_dir": rcfg.get("self_dir"),
            "via_a": rcfg.get("via_a", []), "via_b": rcfg.get("via_b", []),
        }

    if show_attrs:
        for ename, cfg in page_cfg["entities"].items():
            enode = ent_nodes[ename]
            edata = COMPACT_ENTITIES[ename]
            is_brief = cfg.get("brief", False)
            items = [{"name": pk, "pk": True, "group": edata["group"]} for pk in edata["pk"]]
            src_attrs = edata["attrs"][:3] if is_brief else edata["attrs"]
            for a in src_attrs:
                items.append({"name": a, "pk": False, "group": edata["group"]})
            attr_nodes.extend(
                place_attrs_on_arcs(
                    ename, enode["x"], enode["y"], enode["w"], enode["h"],
                    items, cfg.get("attr_arcs", [(0, 340)]), cfg.get("ring_r", (145, 200)), "entity",
                )
            )
        for rid, rcfg in page_cfg["rels"].items():
            rattrs = COMPACT_RELS[rid].get("attrs", [])
            if not rattrs:
                continue
            rn = rel_nodes[rid]
            items = [{"name": a, "pk": False, "group": rn["group"]} for a in rattrs]
            attr_nodes.extend(
                place_attrs_on_arcs(
                    rid, rn["x"], rn["y"], rn["w"], rn["h"],
                    items, rcfg.get("attr_arcs", [(210, 330)]), rcfg.get("ring_r", (100, 140)), "rel",
                )
            )

    # Collision relaxation gọn nhanh
    fixed_boxes = (
        [(e["id"], (e["x"] - e["w"] / 2, e["y"] - e["h"] / 2, e["x"] + e["w"] / 2, e["y"] + e["h"] / 2)) for e in ent_nodes.values()]
        + [(r["id"], (r["x"] - r["w"] / 2, r["y"] - r["h"] / 2, r["x"] + r["w"] / 2, r["y"] + r["h"] / 2)) for r in rel_nodes.values()]
    )
    if attr_nodes:
        for it in range(80):
            step = 0.55 if it < 50 else 0.35
            forces = [[0.0, 0.0] for _ in attr_nodes]
            for i in range(len(attr_nodes)):
                a = attr_nodes[i]
                ba = (a["x"] - a["rx"], a["y"] - a["ry"], a["x"] + a["rx"], a["y"] + a["ry"])
                for j in range(i + 1, len(attr_nodes)):
                    b = attr_nodes[j]
                    bb = (b["x"] - b["rx"], b["y"] - b["ry"], b["x"] + b["rx"], b["y"] + b["ry"])
                    ox, oy = aabb_overlap(ba, bb, pad=5.0)
                    if ox > 0 and oy > 0:
                        dx, dy = a["x"] - b["x"], a["y"] - b["y"]
                        if ox < oy * 1.15:
                            p = (ox * 0.55) * (1.0 if dx >= 0 else -1.0)
                            forces[i][0] += p; forces[j][0] -= p
                        else:
                            p = (oy * 0.55) * (1.0 if dy >= 0 else -1.0)
                            forces[i][1] += p; forces[j][1] -= p
                for fid, fb in fixed_boxes:
                    ox, oy = aabb_overlap(ba, fb, pad=12.0)
                    if ox > 0 and oy > 0:
                        fcx, fcy = (fb[0] + fb[2]) / 2.0, (fb[1] + fb[3]) / 2.0
                        if ox < oy:
                            forces[i][0] += (ox + 3.0) * (1.0 if a["x"] >= fcx else -1.0)
                        else:
                            forces[i][1] += (oy + 3.0) * (1.0 if a["y"] >= fcy else -1.0)
            for i, a in enumerate(attr_nodes):
                if it < 45:
                    forces[i][0] += (a["ax0"] - a["x"]) * 0.045
                    forces[i][1] += (a["ay0"] - a["y"]) * 0.045
                a["x"] += max(-40.0, min(40.0, forces[i][0] * step))
                a["y"] += max(-40.0, min(40.0, forces[i][1] * step))

    # Đường nối quan hệ + chia cổng gọn
    port_requests: dict[tuple[str, str], list[dict[str, Any]]] = {}

    def pick_side(en: dict[str, Any], tx: float, ty: float) -> str:
        dx = (tx - en["x"]) / max(en["w"], 1.0)
        dy = (ty - en["y"]) / max(en["h"], 1.0)
        if abs(dx) >= abs(dy):
            return "E" if dx >= 0 else "W"
        return "S" if dy >= 0 else "N"

    rel_edges: list[dict[str, Any]] = []
    for rid, rn in rel_nodes.items():
        ea, eb = ent_nodes[rn["a"]], ent_nodes[rn["b"]]
        if rn["a"] == rn["b"]:
            sd = rn.get("self_dir") or "tr"
            if sd == "tr":
                p_a = (ea["x"] + ea["w"] * 0.25, ea["y"] - ea["h"] / 2.0)
                pts_a = [p_a, (p_a[0], rn["y"]), (rn["x"] - rn["w"] / 2.0, rn["y"])]
                p_b = (ea["x"] + ea["w"] / 2.0, ea["y"] - ea["h"] * 0.15)
                pts_b = [p_b, (rn["x"], p_b[1]), (rn["x"], rn["y"] + rn["h"] / 2.0)]
            elif sd == "tl":
                p_a = (ea["x"] - ea["w"] * 0.25, ea["y"] - ea["h"] / 2.0)
                pts_a = [p_a, (p_a[0], rn["y"]), (rn["x"] + rn["w"] / 2.0, rn["y"])]
                p_b = (ea["x"] - ea["w"] / 2.0, ea["y"] - ea["h"] * 0.15)
                pts_b = [p_b, (rn["x"], p_b[1]), (rn["x"], rn["y"] + rn["h"] / 2.0)]
            elif sd == "br":
                p_a = (ea["x"] + ea["w"] / 2.0, ea["y"] + ea["h"] * 0.15)
                pts_a = [p_a, (rn["x"], p_a[1]), (rn["x"], rn["y"] - rn["h"] / 2.0)]
                p_b = (ea["x"] + ea["w"] * 0.25, ea["y"] + ea["h"] / 2.0)
                pts_b = [p_b, (p_b[0], rn["y"]), (rn["x"] - rn["w"] / 2.0, rn["y"])]
            else:
                p_a = (ea["x"] + ea["w"] / 2.0, ea["y"] - ea["h"] * 0.24)
                pts_a = [p_a, (rn["x"], p_a[1]), (rn["x"], rn["y"] - rn["h"] / 2.0)]
                p_b = (ea["x"] + ea["w"] / 2.0, ea["y"] + ea["h"] * 0.24)
                pts_b = [p_b, (rn["x"], p_b[1]), (rn["x"], rn["y"] + rn["h"] / 2.0)]
            ca = f"{rn['card_a']} {rn['role_a']}" if rn.get("role_a") else rn["card_a"]
            cb = f"{rn['card_b']} {rn['role_b']}" if rn.get("role_b") else rn["card_b"]
            rel_edges.append({"rel_id": rid, "entity": rn["a"], "pts": pts_a, "card": ca, "group": rn["group"]})
            rel_edges.append({"rel_id": rid, "entity": rn["b"], "pts": pts_b, "card": cb, "group": rn["group"]})
            continue

        for end_key, en, card, via in [("a", ea, rn["card_a"], rn["via_a"]), ("b", eb, rn["card_b"], rn["via_b"])]:
            if via:
                ordered = list(via) if end_key == "a" else list(reversed(via))
                p_ent = rect_border_point(en["x"], en["y"], en["w"], en["h"], ordered[0][0], ordered[0][1])
                p_dia = diamond_border_point(rn["x"], rn["y"], rn["w"], rn["h"], ordered[-1][0], ordered[-1][1])
                rel_edges.append({"rel_id": rid, "entity": en["id"], "pts": [p_ent] + [(float(x), float(y)) for x, y in ordered] + [p_dia], "card": card, "group": rn["group"]})
            else:
                side = pick_side(en, rn["x"], rn["y"])
                rec = {"rel_id": rid, "entity": en["id"], "side": side, "tx": rn["x"], "ty": rn["y"], "card": card, "group": rn["group"]}
                port_requests.setdefault((en["id"], side), []).append(rec)
                rel_edges.append(rec)

    for (ename, side), reqs in port_requests.items():
        en = ent_nodes[ename]
        if side in ("N", "S"):
            reqs.sort(key=lambda r: r["tx"])
            n = len(reqs)
            for idx, r in enumerate(reqs):
                u = 0.0 if n == 1 else (idx / (n - 1) - 0.5)
                px = en["x"] + u * en["w"] * 0.78
                py = en["y"] - en["h"] / 2.0 if side == "N" else en["y"] + en["h"] / 2.0
                rn = rel_nodes[r["rel_id"]]
                r["pts"] = [(px, py), diamond_border_point(rn["x"], rn["y"], rn["w"], rn["h"], px, py)]
        else:
            reqs.sort(key=lambda r: r["ty"])
            n = len(reqs)
            for idx, r in enumerate(reqs):
                u = 0.0 if n == 1 else (idx / (n - 1) - 0.5)
                px = en["x"] + en["w"] / 2.0 if side == "E" else en["x"] - en["w"] / 2.0
                py = en["y"] + u * en["h"] * 0.76
                rn = rel_nodes[r["rel_id"]]
                r["pts"] = [(px, py), diamond_border_point(rn["x"], rn["y"], rn["w"], rn["h"], px, py)]

    # Nhãn bản số & chống đè
    for idx, edge in enumerate(rel_edges):
        d0 = 32.0 + (idx % 4) * 16.0
        cx, cy = polyline_point_at_dist(edge["pts"], d0)
        tw, th = measure_text(edge["card"], 11.5)
        edge["card_d"] = d0
        edge["card_x"], edge["card_y"] = cx, cy
        edge["card_w"], edge["card_h"] = tw + 8.0, th + 4.0

    attr_boxes = [(a["x"] - a["rx"], a["y"] - a["ry"], a["x"] + a["rx"], a["y"] + a["ry"]) for a in attr_nodes]
    for _ in range(30):
        moved = False
        for i, ei in enumerate(rel_edges):
            bi = (ei["card_x"] - ei["card_w"] / 2, ei["card_y"] - ei["card_h"] / 2,
                  ei["card_x"] + ei["card_w"] / 2, ei["card_y"] + ei["card_h"] / 2)
            for j in range(i + 1, len(rel_edges)):
                ej = rel_edges[j]
                bj = (ej["card_x"] - ej["card_w"] / 2, ej["card_y"] - ej["card_h"] / 2,
                      ej["card_x"] + ej["card_w"] / 2, ej["card_y"] + ej["card_h"] / 2)
                ox, oy = aabb_overlap(bi, bj, pad=3.0)
                if ox > 0 and oy > 0:
                    ej["card_d"] += 20.0
                    nx, ny = polyline_point_at_dist(ej["pts"], ej["card_d"])
                    if math.hypot(nx - ej["card_x"], ny - ej["card_y"]) > 1.0:
                        ej["card_x"], ej["card_y"] = nx, ny
                        moved = True
            for ab in attr_boxes:
                ox, oy = aabb_overlap(bi, ab, pad=2.0)
                if ox > 0 and oy > 0:
                    ei["card_d"] += 20.0
                    nx, ny = polyline_point_at_dist(ei["pts"], ei["card_d"])
                    if math.hypot(nx - ei["card_x"], ny - ei["card_y"]) > 1.0:
                        ei["card_x"], ei["card_y"] = nx, ny
                        moved = True
                        break
        if not moved:
            break

    # Normalize khung bao
    xs, ys = [], []
    for e in ent_nodes.values():
        xs.extend([e["x"] - e["w"] / 2, e["x"] + e["w"] / 2])
        ys.extend([e["y"] - e["h"] / 2, e["y"] + e["h"] / 2])
    for r in rel_nodes.values():
        xs.extend([r["x"] - r["w"] / 2, r["x"] + r["w"] / 2])
        ys.extend([r["y"] - r["h"] / 2, r["y"] + r["h"] / 2])
    for a in attr_nodes:
        xs.extend([a["x"] - a["rx"], a["x"] + a["rx"]])
        ys.extend([a["y"] - a["ry"], a["y"] + a["ry"]])
    for edge in rel_edges:
        for px, py in edge["pts"]:
            xs.append(px); ys.append(py)

    min_x, max_x = min(xs) - 70.0, max(xs) + 70.0
    min_y, max_y = min(ys) - 120.0, max(ys) + 128.0
    dx, dy = -min_x, -min_y
    width, height = max_x - min_x, max_y - min_y

    for e in ent_nodes.values():
        e["x"] += dx; e["y"] += dy
    for r in rel_nodes.values():
        r["x"] += dx; r["y"] += dy
    for a in attr_nodes:
        a["x"] += dx; a["y"] += dy
    for edge in rel_edges:
        edge["pts"] = [(px + dx, py + dy) for px, py in edge["pts"]]
        edge["card_x"] += dx; edge["card_y"] += dy

    # QA Audit
    ov = {"box": 0, "attr": 0, "attr_box": 0, "card": 0, "details": []}
    boxes = (
        [(e["id"], (e["x"] - e["w"] / 2, e["y"] - e["h"] / 2, e["x"] + e["w"] / 2, e["y"] + e["h"] / 2)) for e in ent_nodes.values()]
        + [(r["id"], (r["x"] - r["w"] / 2, r["y"] - r["h"] / 2, r["x"] + r["w"] / 2, r["y"] + r["h"] / 2)) for r in rel_nodes.values()]
    )
    for i in range(len(boxes)):
        for j in range(i + 1, len(boxes)):
            ox, oy = aabb_overlap(boxes[i][1], boxes[j][1], pad=0.0)
            if ox > 2 and oy > 2:
                ov["box"] += 1
                ov["details"].append(f"BOX {boxes[i][0]} <-> {boxes[j][0]} ({ox:.0f}x{oy:.0f})")
    for i, ai in enumerate(attr_nodes):
        bi = (ai["x"] - ai["rx"], ai["y"] - ai["ry"], ai["x"] + ai["rx"], ai["y"] + ai["ry"])
        for j in range(i + 1, len(attr_nodes)):
            aj = attr_nodes[j]
            bj = (aj["x"] - aj["rx"], aj["y"] - aj["ry"], aj["x"] + aj["rx"], aj["y"] + aj["ry"])
            ox, oy = aabb_overlap(bi, bj, pad=-1.0)
            if ox > 2 and oy > 2:
                ov["attr"] += 1
        for bid, bb in boxes:
            ox, oy = aabb_overlap(bi, bb, pad=-1.0)
            if ox > 2 and oy > 2:
                ov["attr_box"] += 1
    for i, ei in enumerate(rel_edges):
        bi = (ei["card_x"] - ei["card_w"] / 2, ei["card_y"] - ei["card_h"] / 2,
              ei["card_x"] + ei["card_w"] / 2, ei["card_y"] + ei["card_h"] / 2)
        for j in range(i + 1, len(rel_edges)):
            ej = rel_edges[j]
            bj = (ej["card_x"] - ej["card_w"] / 2, ej["card_y"] - ej["card_h"] / 2,
                  ej["card_x"] + ej["card_w"] / 2, ej["card_y"] + ej["card_h"] / 2)
            ox, oy = aabb_overlap(bi, bj, pad=-1.0)
            if ox > 2 and oy > 2:
                ov["card"] += 1

    return {
        "cfg": page_cfg, "width": width, "height": height,
        "entities": ent_nodes, "rels": rel_nodes, "attrs": attr_nodes,
        "rel_edges": rel_edges, "overlaps": ov,
    }


def render_compact_svg(scene: dict[str, Any], embed_id: str) -> str:
    cfg = scene["cfg"]
    W, H = scene["width"], scene["height"]
    ent_nodes, rel_nodes, attr_nodes, rel_edges = scene["entities"], scene["rels"], scene["attrs"], scene["rel_edges"]

    group_css = [
        f".colored .grp-{k} .node-shape {{ fill: {g['bg']}; stroke: {g['color']}; }}\n"
        f".colored .grp-{k} .attr-shape {{ fill: {g['bg']}; stroke: {g['color']}; }}\n"
        f".colored .grp-{k} .rel-line {{ stroke: {g['color']}; }}"
        for k, g in GROUPS.items()
    ]

    out = [
        f'<svg xmlns="http://www.w3.org/2000/svg" id="{embed_id}" width="{W:.0f}" height="{H:.0f}" viewBox="0 0 {W:.0f} {H:.0f}" class="erd-svg">',
        "<defs><style><![CDATA[",
        "  .erd-svg { background: #ffffff; font-family: 'Segoe UI', Arial, Helvetica, sans-serif; }",
        "  .erd-title { font-size: 20px; font-weight: 700; fill: #111111; }",
        "  .erd-sub { font-size: 13px; fill: #4a5568; }",
        "  .ent-box { fill: #ffffff; stroke: #000000; stroke-width: 2; }",
        "  .ent-box-brief { fill: #fafafa; stroke: #333333; stroke-width: 1.8; stroke-dasharray: 6 3; }",
        "  .ent-label { font-size: 14.5px; font-weight: 700; fill: #000000; text-anchor: middle; dominant-baseline: central; }",
        "  .ent-sub { font-size: 10px; fill: #555555; text-anchor: middle; dominant-baseline: central; }",
        "  .rel-shape { fill: #ffffff; stroke: #000000; stroke-width: 2; }",
        "  .rel-label { font-size: 12.5px; font-weight: 500; fill: #000000; text-anchor: middle; dominant-baseline: central; }",
        "  .rel-label-assoc { font-size: 12.2px; font-weight: 700; fill: #000000; text-anchor: middle; dominant-baseline: central; }",
        "  .attr-oval { fill: #ffffff; stroke: #3a414a; stroke-width: 1.15; }",
        "  .attr-label { font-size: 12.2px; fill: #111111; text-anchor: middle; dominant-baseline: central; }",
        "  .attr-label-pk { font-size: 12.4px; font-weight: 700; fill: #000000; text-anchor: middle; dominant-baseline: central; }",
        "  .attr-line { stroke: #3a414a; stroke-width: 1.05; fill: none; }",
        "  .rel-line { stroke: #3a414a; stroke-width: 1.25; fill: none; stroke-linecap: round; stroke-linejoin: round; }",
        "  .card-bg { fill: #ffffff; }",
        "  .card-txt { font-size: 11.5px; font-weight: 600; fill: #222222; text-anchor: middle; dominant-baseline: central; }",
        "  .legend-title { font-size: 11.5px; font-weight: 700; fill: #111111; }",
        "  .legend-txt { font-size: 11px; fill: #334155; }",
        "  .dimmed { opacity: 0.14 !important; }",
        "  .highlighted .rel-line { stroke: #0f4c81 !important; stroke-width: 2.4 !important; }",
        "  .highlighted .ent-box, .highlighted .rel-shape { stroke: #0f4c81 !important; stroke-width: 2.8 !important; }",
        "  .hide-attrs .attr-layer { display: none; }",
        *group_css,
        "]]></style></defs>",
        f'<rect x="0" y="0" width="{W:.0f}" height="{H:.0f}" fill="#ffffff"/>',
        f'<text x="40" y="40" class="erd-title">{xml_escape(cfg["title"])}</text>',
        f'<text x="40" y="64" class="erd-sub">{xml_escape(cfg["subtitle"])}</text>',
        f'<line x1="40" y1="78" x2="{W - 40:.0f}" y2="78" stroke="#e2e8f0" stroke-width="1.2"/>',
    ]

    # Đường nối thuộc tính
    out.append('<g class="attr-layer">')
    for a in attr_nodes:
        pid = a["parent"]
        if a["parent_kind"] == "entity":
            p = ent_nodes[pid]
            x1, y1 = rect_border_point(p["x"], p["y"], p["w"], p["h"], a["x"], a["y"])
        else:
            p = rel_nodes[pid]
            x1, y1 = diamond_border_point(p["x"], p["y"], p["w"], p["h"], a["x"], a["y"])
        x2, y2 = ellipse_border_point(a["x"], a["y"], a["rx"], a["ry"], x1, y1)
        out.append(f'  <line x1="{x1:.1f}" y1="{y1:.1f}" x2="{x2:.1f}" y2="{y2:.1f}" class="attr-line hoverable" data-owner="{xml_escape(pid)}"/>')
    out.append("</g>")

    # Đường nối quan hệ
    out.append('<g class="rel-edges">')
    for edge in rel_edges:
        out.append(f'  <g class="hoverable grp-{edge["group"]}" data-rel="{xml_escape(edge["rel_id"])}" data-entity="{xml_escape(edge["entity"])}">')
        out.append(f'    <path d="{rounded_polyline_path(edge["pts"], 10.0)}" class="rel-line"/>')
        out.append("  </g>")
    out.append("</g>")

    # Bầu dục thuộc tính
    out.append('<g class="attr-layer">')
    for a in attr_nodes:
        tcls = "attr-label-pk" if a["pk"] else "attr-label"
        out.append(f'  <g class="hoverable attr-node grp-{a["group"]}" data-owner="{xml_escape(a["parent"])}" data-name="{xml_escape(a["name"].lower())}">')
        out.append(f'    <ellipse cx="{a["x"]:.1f}" cy="{a["y"]:.1f}" rx="{a["rx"]:.1f}" ry="{a["ry"]:.1f}" class="attr-shape attr-oval"/>')
        out.append(f'    <text x="{a["x"]:.1f}" y="{a["y"]:.1f}" class="{tcls}">{xml_escape(a["name"])}</text>')
        if a["pk"]:
            tw, _ = measure_text(a["name"], 12.4, bold=True)
            out.append(f'    <line x1="{a["x"] - tw / 2:.1f}" y1="{a["y"] + 8:.1f}" x2="{a["x"] + tw / 2:.1f}" y2="{a["y"] + 8:.1f}" stroke="#000" stroke-width="1.4"/>')
        out.append("  </g>")
    out.append("</g>")

    # Hình thoi mối kết hợp
    out.append('<g class="rel-nodes">')
    for rid, rn in rel_nodes.items():
        tcls = "rel-label-assoc" if rn["assoc"] else "rel-label"
        out.append(f'  <g class="hoverable rel-node grp-{rn["group"]}" data-rel="{xml_escape(rid)}" data-a="{xml_escape(rn["a"])}" data-b="{xml_escape(rn["b"])}" data-name="{xml_escape(rn["label"].lower())}">')
        out.append(f'    <path d="{rounded_diamond_path(rn["x"], rn["y"], rn["w"], rn["h"], 7.0)}" class="node-shape rel-shape"/>')
        if rn["assoc"]:
            out.append(f'    <path d="{rounded_diamond_path(rn["x"], rn["y"], rn["w"] - 10, rn["h"] - 8, 5.0)}" fill="none" stroke="#555" stroke-width="0.9"/>')
        lines = rn["label"].split("\n")
        sy = rn["y"] - (len(lines) - 1) * 7.5
        for i, ln in enumerate(lines):
            out.append(f'    <text x="{rn["x"]:.1f}" y="{sy + i * 15:.1f}" class="{tcls}">{xml_escape(ln)}</text>')
        out.append("  </g>")
    out.append("</g>")

    # Hình chữ nhật Thực thể
    out.append('<g class="ent-nodes">')
    for ename, en in ent_nodes.items():
        x0, y0 = en["x"] - en["w"] / 2.0, en["y"] - en["h"] / 2.0
        cls = "node-shape ent-box-brief" if en["brief"] else "node-shape ent-box"
        out.append(f'  <g class="hoverable ent-node grp-{en["group"]}" data-entity="{xml_escape(ename)}" data-name="{xml_escape(ename.lower())} {xml_escape(en["table"])}">')
        out.append(f'    <rect x="{x0:.1f}" y="{y0:.1f}" width="{en["w"]:.1f}" height="{en["h"]:.1f}" rx="6" ry="6" class="{cls}"/>')
        if en["weak"]:
            out.append(f'    <rect x="{x0 + 4.5:.1f}" y="{y0 + 4.5:.1f}" width="{en["w"] - 9:.1f}" height="{en["h"] - 9:.1f}" rx="4" fill="none" stroke="#000" stroke-width="1.1"/>')
        if en["brief"]:
            out.append(f'    <text x="{en["x"]:.1f}" y="{en["y"] - 8:.1f}" class="ent-label">{xml_escape(ename)}</text>')
            out.append(f'    <text x="{en["x"]:.1f}" y="{en["y"] + 12:.1f}" class="ent-sub">(tham chiếu)</text>')
        else:
            out.append(f'    <text x="{en["x"]:.1f}" y="{en["y"]:.1f}" class="ent-label">{xml_escape(ename)}</text>')
        out.append("  </g>")
    out.append("</g>")

    # Nhãn bản số trên cùng
    out.append('<g class="card-labels">')
    for edge in rel_edges:
        cx, cy, cw, ch = edge["card_x"], edge["card_y"], edge["card_w"], edge["card_h"]
        out.append(f'  <g class="hoverable grp-{edge["group"]}" data-rel="{xml_escape(edge["rel_id"])}" data-entity="{xml_escape(edge["entity"])}">')
        out.append(f'    <rect x="{cx - cw / 2:.1f}" y="{cy - ch / 2:.1f}" width="{cw:.1f}" height="{ch:.1f}" rx="3" class="card-bg"/>')
        out.append(f'    <text x="{cx:.1f}" y="{cy:.1f}" class="card-txt">{xml_escape(edge["card"])}</text>')
        out.append("  </g>")
    out.append("</g>")

    # Chú giải gọn ở đáy
    ly = H - 92
    lw = min(W - 80, 1460)
    out.append(f'<g transform="translate(40, {ly:.1f})">')
    out.append(f'  <rect x="0" y="0" width="{lw:.0f}" height="68" rx="7" fill="#ffffff" stroke="#cbd5e1" stroke-width="1.1"/>')
    out.append('  <text x="16" y="21" class="legend-title">CHÚ GIẢI KÝ HIỆU (CHUẨN CHEN / MERISE UIT — BẢN RÚT GỌN BÁO CÁO)</text>')
    out.append('  <rect x="16" y="33" width="60" height="24" rx="4" fill="#fff" stroke="#000" stroke-width="1.8"/>')
    out.append('  <text x="46" y="45" font-size="9.5" font-weight="700" text-anchor="middle" dominant-baseline="central">THỰC THỂ</text>')
    out.append('  <text x="84" y="49" class="legend-txt">Thực thể (viền đôi: yếu 1-1; viền đứt: tham chiếu)</text>')
    out.append('  <path d="M 380 31 L 408 45 L 380 59 L 352 45 Z" fill="#fff" stroke="#000" stroke-width="1.8"/>')
    out.append('  <text x="380" y="45" font-size="9" text-anchor="middle" dominant-baseline="central">QH</text>')
    out.append('  <text x="416" y="49" class="legend-txt">Mối kết hợp (viền đôi: bảng N-N/1-N có thuộc tính)</text>')
    out.append('  <ellipse cx="720" cy="45" rx="28" ry="12" fill="#fff" stroke="#3a414a" stroke-width="1.1"/>')
    out.append('  <text x="720" y="45" font-size="10" font-weight="700" text-anchor="middle" dominant-baseline="central">id</text>')
    out.append('  <line x1="714" y1="51" x2="726" y2="51" stroke="#000" stroke-width="1.2"/>')
    out.append('  <text x="756" y="49" class="legend-txt">Khóa chính · Bản số Merise (min,max) đặt cạnh thực thể tham gia</text>')
    out.append("</g>")
    out.append("</svg>")
    return "\n".join(out)


def build_compact_drawio(scenes: list[dict[str, Any]]) -> str:
    diagrams = []
    for scene in scenes:
        cfg = scene["cfg"]
        W, H = int(math.ceil(scene["width"])), int(math.ceil(scene["height"]))
        cells = ['        <mxCell id="0"/>', '        <mxCell id="1" parent="0"/>']
        c = 2
        ids: dict[str, str] = {}

        def nid() -> str:
            nonlocal c
            v = f"m{c}"; c += 1; return v

        for ename, en in scene["entities"].items():
            cid = nid(); ids[f"E:{ename}"] = cid
            x0, y0 = en["x"] - en["w"] / 2, en["y"] - en["h"] / 2
            extra = "dashed=1;fillColor=#fafafa;strokeColor=#333333;" if en["brief"] else ("shape=ext;double=1;fillColor=#ffffff;strokeColor=#000000;" if en["weak"] else "fillColor=#ffffff;strokeColor=#000000;")
            val = f"<b>{xml_escape(ename)}</b>" + ("<br/><font style='font-size:10px' color='#555'>(tham chiếu)</font>" if en["brief"] else "")
            cells.append(f'        <mxCell id="{cid}" value="{xml_escape(val)}" style="rounded=1;arcSize=10;whiteSpace=wrap;html=1;{extra}strokeWidth=2;fontSize=14;fontFamily=Arial;" vertex="1" parent="1"><mxGeometry x="{x0:.1f}" y="{y0:.1f}" width="{en["w"]:.1f}" height="{en["h"]:.1f}" as="geometry"/></mxCell>')

        for rid, rn in scene["rels"].items():
            cid = nid(); ids[f"R:{rid}"] = cid
            x0, y0 = rn["x"] - rn["w"] / 2, rn["y"] - rn["h"] / 2
            lbl = xml_escape(rn["label"]).replace("\n", "<br/>")
            if rn["assoc"]:
                lbl = f"<b>{lbl}</b>"
                st = "shape=rhombus;double=1;perimeter=rhombusPerimeter;whiteSpace=wrap;html=1;fillColor=#ffffff;strokeColor=#000000;strokeWidth=2;fontSize=12;fontFamily=Arial;"
            else:
                st = "rhombus;whiteSpace=wrap;html=1;fillColor=#ffffff;strokeColor=#000000;strokeWidth=2;fontSize=12;fontFamily=Arial;"
            cells.append(f'        <mxCell id="{cid}" value="{xml_escape(lbl)}" style="{st}" vertex="1" parent="1"><mxGeometry x="{x0:.1f}" y="{y0:.1f}" width="{rn["w"]:.1f}" height="{rn["h"]:.1f}" as="geometry"/></mxCell>')

        for a in scene["attrs"]:
            cid = nid(); ids[f"A:{a['id']}"] = cid
            val = f"<u><b>{xml_escape(a['name'])}</b></u>" if a["pk"] else xml_escape(a["name"])
            cells.append(f'        <mxCell id="{cid}" value="{xml_escape(val)}" style="ellipse;whiteSpace=wrap;html=1;fillColor=#ffffff;strokeColor=#3a414a;strokeWidth=1.1;fontSize=12;fontFamily=Arial;" vertex="1" parent="1"><mxGeometry x="{a["x"] - a["rx"]:.1f}" y="{a["y"] - a["ry"]:.1f}" width="{a["rx"] * 2:.1f}" height="{a["ry"] * 2:.1f}" as="geometry"/></mxCell>')
            src = ids[f"E:{a['parent']}"] if a["parent_kind"] == "entity" else ids[f"R:{a['parent']}"]
            cells.append(f'        <mxCell id="{nid()}" value="" style="endArrow=none;html=1;strokeColor=#3a414a;strokeWidth=1;" edge="1" parent="1" source="{src}" target="{cid}"><mxGeometry relative="1" as="geometry"/></mxCell>')

        for edge in scene["rel_edges"]:
            mid = edge["pts"][1:-1]
            pts_xml = ("<Array as=\"points\">" + "".join(f'<mxPoint x="{px:.1f}" y="{py:.1f}"/>' for px, py in mid) + "</Array>") if mid else ""
            cells.append(
                f'        <mxCell id="{nid()}" value="{xml_escape(edge["card"])}" '
                f'style="endArrow=none;html=1;rounded=1;strokeColor=#3a414a;strokeWidth=1.3;fontSize=11;fontStyle=1;labelBackgroundColor=#ffffff;" '
                f'edge="1" parent="1" source="{ids["E:" + edge["entity"]]}" target="{ids["R:" + edge["rel_id"]]}">'
                f'<mxGeometry x="-0.55" relative="1" as="geometry">{pts_xml}<mxPoint as="offset"/></mxGeometry></mxCell>'
            )

        diagrams.append(
            f'  <diagram id="{xml_escape(cfg["key"])}" name="{xml_escape(cfg["tab"])}">\n'
            f'    <mxGraphModel dx="1422" dy="762" grid="1" gridSize="10" guides="1" tooltips="1" connect="1" arrows="1" fold="1" page="1" pageScale="1" pageWidth="{W}" pageHeight="{H}" math="0" shadow="0" background="#ffffff">\n'
            f'      <root>\n' + "\n".join(cells) + "\n      </root>\n    </mxGraphModel>\n  </diagram>"
        )

    return '<?xml version="1.0" encoding="UTF-8"?>\n<mxfile host="app.diagrams.net" agent="Kairo Chen Compact Generator" version="24.7.0">\n' + "\n".join(diagrams) + "\n</mxfile>\n"


def build_compact_html(scenes: list[dict[str, Any]], svgs: dict[str, str]) -> str:
    tabs, panels, meta = [], [], []
    for idx, sc in enumerate(scenes):
        cfg = sc["cfg"]
        k = cfg["key"]
        act = " active" if idx == 0 else ""
        tabs.append(f'<button class="tab{act}" data-tab="{html.escape(k)}">{html.escape(cfg["tab"])}</button>')
        panels.append(f'<div class="panel{act}" id="p-{html.escape(k)}" data-key="{html.escape(k)}">{svgs[k]}</div>')
        meta.append({"key": k, "filename": cfg["filename"], "width": round(sc["width"]), "height": round(sc["height"]), "e": len(sc["entities"]), "r": len(sc["rels"]), "a": len(sc["attrs"])})

    return f"""<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1"/>
<title>ERD Kairo — Chen / Merise rút gọn (chuẩn mẫu IS201 cho báo cáo A4)</title>
<style>
  * {{ box-sizing: border-box; margin: 0; padding: 0; }}
  body {{ font-family: 'Segoe UI', system-ui, sans-serif; background: #e2e8f0; height: 100vh; display: flex; flex-direction: column; overflow: hidden; }}
  .bar {{ background: #fff; border-bottom: 1px solid #cbd5e1; padding: 8px 14px; display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }}
  .brand {{ font-weight: 700; font-size: 13.5px; color: #0f172a; padding-right: 8px; border-right: 1px solid #e2e8f0; }}
  .tabs {{ display: flex; gap: 4px; flex-wrap: wrap; }}
  .tab {{ border: 1px solid #cbd5e1; background: #fff; color: #334155; padding: 5px 10px; border-radius: 6px; font-size: 12.5px; cursor: pointer; font-weight: 500; }}
  .tab.active {{ background: #0f172a; color: #fff; border-color: #0f172a; }}
  .sp {{ flex: 1; }}
  .btn {{ border: 1px solid #cbd5e1; background: #fff; color: #1e293b; padding: 5px 9px; border-radius: 6px; font-size: 12px; cursor: pointer; font-weight: 500; }}
  .btn.on {{ background: #eff6ff; color: #1d4ed8; border-color: #60a5fa; }}
  .btn.pri {{ background: #2563eb; color: #fff; border-color: #2563eb; }}
  .vp {{ flex: 1; position: relative; overflow: hidden; cursor: grab; background-image: radial-gradient(#cbd5e1 1px, transparent 1px); background-size: 20px 20px; }}
  .vp.grab {{ cursor: grabbing; }}
  .stage {{ position: absolute; top: 0; left: 0; transform-origin: 0 0; }}
  .panel {{ display: none; background: #fff; box-shadow: 0 10px 30px rgba(15,23,42,.12); }}
  .panel.active {{ display: block; }}
</style>
</head>
<body>
  <div class="bar">
    <div class="brand">ERD Kairo · Chen/Merise rút gọn</div>
    <div class="tabs">{"".join(tabs)}</div>
    <div class="sp"></div>
    <button id="btnColor" class="btn">Tô màu phân hệ</button>
    <button id="btnFit" class="btn">Vừa màn hình</button>
    <button id="btnSvg" class="btn">Tải SVG</button>
    <button id="btnPng" class="btn pri">Tải PNG (2x)</button>
  </div>
  <div class="vp" id="vp"><div class="stage" id="stage">{"".join(panels)}</div></div>
<script>
const META = {json.dumps(meta, ensure_ascii=False)};
const vp = document.getElementById('vp'), stage = document.getElementById('stage');
let key = META[0].key, s = 1, tx = 0, ty = 0, pan = false, sx = 0, sy = 0, colored = false;
function curSvg() {{ return document.querySelector(`#p-${{key}} svg`); }}
function apply() {{ stage.style.transform = `translate(${{tx}}px,${{ty}}px) scale(${{s}})`; }}
function fit() {{
  const m = META.find(x => x.key === key);
  s = Math.min((vp.clientWidth - 36) / m.width, (vp.clientHeight - 36) / m.height, 1);
  tx = (vp.clientWidth - m.width * s) / 2; ty = (vp.clientHeight - m.height * s) / 2; apply();
}}
document.querySelectorAll('.tab').forEach(b => b.onclick = () => {{
  key = b.dataset.tab;
  document.querySelectorAll('.tab').forEach(x => x.classList.toggle('active', x === b));
  document.querySelectorAll('.panel').forEach(p => p.classList.toggle('active', p.dataset.key === key));
  fit();
}});
document.getElementById('btnColor').onclick = e => {{
  colored = !colored; e.target.classList.toggle('on', colored);
  document.querySelectorAll('.erd-svg').forEach(sv => sv.classList.toggle('colored', colored));
}};
document.getElementById('btnFit').onclick = fit;
vp.addEventListener('wheel', e => {{
  e.preventDefault();
  const r = vp.getBoundingClientRect(), cx = e.clientX - r.left, cy = e.clientY - r.top;
  const ns = Math.max(0.2, Math.min(3.5, s * (e.deltaY < 0 ? 1.15 : 0.87)));
  tx = cx - (cx - tx) * (ns / s); ty = cy - (cy - ty) * (ns / s); s = ns; apply();
}}, {{ passive: false }});
vp.addEventListener('mousedown', e => {{ pan = true; sx = e.clientX - tx; sy = e.clientY - ty; vp.classList.add('grab'); }});
window.addEventListener('mousemove', e => {{ if (!pan) return; tx = e.clientX - sx; ty = e.clientY - sy; apply(); }});
window.addEventListener('mouseup', () => {{ pan = false; vp.classList.remove('grab'); }});
document.querySelectorAll('.erd-svg').forEach(svg => {{
  const clear = () => svg.querySelectorAll('.hoverable').forEach(el => el.classList.remove('dimmed', 'highlighted'));
  svg.querySelectorAll('.ent-node').forEach(en => {{
    en.style.cursor = 'pointer';
    en.onmouseenter = () => {{
      const name = en.dataset.entity, rels = new Set(), ents = new Set([name]);
      svg.querySelectorAll(`.rel-node[data-a="${{name}}"], .rel-node[data-b="${{name}}"]`).forEach(r => {{ rels.add(r.dataset.rel); ents.add(r.dataset.a); ents.add(r.dataset.b); }});
      svg.querySelectorAll('.hoverable').forEach(el => {{
        const hit = (el.classList.contains('ent-node') && ents.has(el.dataset.entity)) || (el.dataset.rel && rels.has(el.dataset.rel)) || (el.dataset.owner && (el.dataset.owner === name || rels.has(el.dataset.owner)));
        el.classList.toggle('highlighted', !!hit); el.classList.toggle('dimmed', !hit);
      }});
    }};
    en.onmouseleave = clear;
  }});
}});
document.getElementById('btnSvg').onclick = () => {{
  const m = META.find(x => x.key === key), a = document.createElement('a');
  a.href = URL.createObjectURL(new Blob([curSvg().outerHTML], {{ type: 'image/svg+xml;charset=utf-8' }}));
  a.download = `${{m.filename}}.svg`; a.click();
}};
document.getElementById('btnPng').onclick = () => {{
  const m = META.find(x => x.key === key), url = URL.createObjectURL(new Blob([curSvg().outerHTML], {{ type: 'image/svg+xml;charset=utf-8' }}));
  const img = new Image();
  img.onload = () => {{
    const cv = document.createElement('canvas'); cv.width = m.width * 2; cv.height = m.height * 2;
    const ctx = cv.getContext('2d'); ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, cv.width, cv.height);
    ctx.scale(2, 2); ctx.drawImage(img, 0, 0); URL.revokeObjectURL(url);
    const a = document.createElement('a'); a.href = cv.toDataURL('image/png'); a.download = `${{m.filename}}.png`; a.click();
  }};
  img.src = url;
}};
window.addEventListener('resize', fit);
fit();
</script>
</body>
</html>"""


def main() -> None:
    OUT_DIR.mkdir(parents=True, exist_ok=True)
    scenes, svgs = [], {}
    print("=" * 84)
    print("KAIRO ERD CHEN COMPACT (CHUẨN BÁO CÁO A4) — KIỂM TOÁN BỐ CỤC")
    print("=" * 84)
    for pg in COMPACT_PAGES:
        sc = build_compact_scene(pg)
        scenes.append(sc)
        sv = render_compact_svg(sc, f"svg-{pg['key']}")
        svgs[pg["key"]] = sv
        (OUT_DIR / f"{pg['filename']}.svg").write_text(sv, encoding="utf-8")
        ov = sc["overlaps"]
        ratio = sc["width"] / max(sc["height"], 1)
        print(
            f"[{pg['key']:22s}] {sc['width']:5.0f}x{sc['height']:4.0f}px (tỉ lệ {ratio:.2f}) | "
            f"E:{len(sc['entities']):2d} R:{len(sc['rels']):2d} A:{len(sc['attrs']):2d} | "
            f"Ov box:{ov['box']} attr:{ov['attr']} attr-box:{ov['attr_box']} card:{ov['card']}"
        )
        for d in ov["details"][:8]:
            print(f"    ! {d}")

    (OUT_DIR / "kairo-erd-chen-compact.drawio").write_text(build_compact_drawio(scenes), encoding="utf-8")
    (OUT_DIR / "kairo-erd-chen-compact.html").write_text(build_compact_html(scenes, svgs), encoding="utf-8")
    print(f"Đã xuất 5 SVG, 1 .drawio (5 tab), 1 .html tại: {OUT_DIR}")


if __name__ == "__main__":
    main()
