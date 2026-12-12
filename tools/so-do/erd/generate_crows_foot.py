# -*- coding: utf-8 -*-
"""
Hướng 1: Sơ đồ ERD kiểu bảng Crow's Foot (Chân chim) rút gọn cho báo cáo A4 ngang.
- Đủ 100% 38 bảng nghiệp vụ thực tế của Kairo (kairo_solo, cập nhật 2026-12-06 gồm page_versions).
- Chia 7 vùng phân hệ màu pastel rõ ràng theo TableGroup của docs/agent/erd.dbml.
- Mỗi bảng hiển thị gọn: PK, tất cả cột FK (đối chiếu 100% quan hệ), 2-4 cột nghiệp vụ chính
  và ghi chú số cột cấu hình/timestamp ẩn bớt để vừa khít 1 trang A4 ngang.
- Định tuyến đường nối vuông góc bằng A* né hoàn toàn 100% thẻ bảng + chia làn song song +
  vẽ chuẩn ký hiệu Crow's Foot (||, o|, o<, |<) ở hai đầu.
- Xuất đồng thời: SVG, .drawio (chỉnh tay kéo thả), và HTML tương tác.

Chạy:
  python tools/so-do/erd/generate_crows_foot.py
"""

from __future__ import annotations

import heapq
import html
import json
import math
from pathlib import Path
from typing import Any
from xml.sax.saxutils import escape as xml_escape

ROOT = Path(__file__).resolve().parents[3]
OUT_DIR = ROOT / "docs" / "bao-cao" / "tai-nguyen" / "chuong-2" / "erd" / "crows-foot"

# ======================================================================================
# 1. 7 PHÂN HỆ & 38 BẢNG NGHIỆP VỤ KAIRO (RÚT GỌN CỘT CHUẨN BÁO CÁO)
# ======================================================================================

ZONES = [
    {"id": "tai_khoan", "label": "1. TÀI KHOẢN & LỊCH CÁ NHÂN", "color": "#3B6EA5", "bg": "#F4F8FD", "border": "#BFD4EC", "x": 36,   "y": 102, "w": 664, "h": 456},
    {"id": "tich_hop",  "label": "6. LỊCH NGOÀI, CUỘC HỌP & EMAIL", "color": "#1E8296", "bg": "#F0F9FB", "border": "#B8DFE7", "x": 36,   "y": 594, "w": 664, "h": 1110},
    {"id": "du_an",     "label": "2. DỰ ÁN & TRAO ĐỔI", "color": "#2E8558", "bg": "#F1FAF5", "border": "#B7E0CA", "x": 766,  "y": 102, "w": 1054, "h": 594},
    {"id": "viec",      "label": "3. CÔNG VIỆC, KẾ HOẠCH KHUNG GIỜ & CHI PHÍ", "color": "#C26F1E", "bg": "#FEF8F0", "border": "#F0D1AE", "x": 766,  "y": 738, "w": 1054, "h": 966},
    {"id": "to_chuc",   "label": "4. TỔ CHỨC VIỆC & MẪU", "color": "#7452A6", "bg": "#F7F3FC", "border": "#D4C2EC", "x": 1886, "y": 102, "w": 688, "h": 456},
    {"id": "tai_lieu",  "label": "5. TÀI LIỆU & BÌNH LUẬN", "color": "#B44E43", "bg": "#FCF3F2", "border": "#E9C0BB", "x": 1886, "y": 594, "w": 688, "h": 516},
    {"id": "thong_bao", "label": "7. THÔNG BÁO, NHẮC NHỞ & LỊCH SỬ", "color": "#586574", "bg": "#F4F6F8", "border": "#CBD3DC", "x": 1886, "y": 1146, "w": 688, "h": 558},
]

ZONE_MAP = {z["id"]: z for z in ZONES}

# Cấu trúc mỗi bảng: (name, zone, x, y, w, cols[(col, tag)], extra_count)
# tag ∈ {"PK", "FK", "PF", "UK", ""}  (PF = PK+FK)
TABLES_SPEC: list[dict[str, Any]] = [
    # --- 1. Tài khoản & Lịch cá nhân ---
    {"name": "user_emails", "zone": "tai_khoan", "x": 58, "y": 144, "w": 186, "cols": [
        ("id", "PK"), ("user_id", "FK"), ("email", "UK"), ("verified_at", ""),
    ], "extra": 2},
    {"name": "working_hours", "zone": "tai_khoan", "x": 58, "y": 324, "w": 186, "cols": [
        ("id", "PK"), ("user_id", "FK"), ("weekday", ""), ("start_time / end_time", ""),
    ], "extra": 0},
    {"name": "away_ranges", "zone": "tai_khoan", "x": 272, "y": 350, "w": 182, "cols": [
        ("id", "PK"), ("user_id", "FK"), ("start_date", ""), ("end_date", ""),
    ], "extra": 2},
    {"name": "users", "zone": "tai_khoan", "x": 476, "y": 144, "w": 204, "hub": True, "cols": [
        ("id", "PK"), ("timesheet_reviewer_id", "FK"), ("name", ""), ("email", "UK"),
        ("role / is_locked", ""), ("timezone", ""), ("lunch_from / lunch_to", ""),
        ("inbox_token", "UK"),
    ], "extra": 42},

    # --- 6. Lịch ngoài, Cuộc họp & Email ---
    {"name": "google_connections", "zone": "tich_hop", "x": 58, "y": 640, "w": 198, "cols": [
        ("id", "PK"), ("user_id", "FK"), ("email", ""), ("scopes / push_calendar", ""),
        ("refresh_token", ""),
    ], "extra": 6},
    {"name": "calendar_sources", "zone": "tich_hop", "x": 58, "y": 872, "w": 198, "cols": [
        ("id", "PK"), ("user_id", "FK"), ("name / kind", ""), ("url / google_calendar_id", ""),
        ("sync_minutes", ""),
    ], "extra": 8},
    {"name": "calendar_events", "zone": "tich_hop", "x": 58, "y": 1152, "w": 204, "cols": [
        ("id", "PK"), ("source_id", "FK"), ("task_id", "FK"), ("uid / recurrence_id", ""),
        ("title", ""), ("start_at / end_at", ""), ("is_meeting / conference_url", ""),
    ], "extra": 9},
    {"name": "inbound_emails", "zone": "tich_hop", "x": 468, "y": 640, "w": 208, "cols": [
        ("id", "PK"), ("user_id", "FK"), ("task_id", "FK"), ("message_id", ""),
        ("subject / sender", ""), ("received_at", ""),
    ], "extra": 1},
    {"name": "project_meetings", "zone": "tich_hop", "x": 468, "y": 900, "w": 208, "cols": [
        ("id", "PK"), ("project_id", "FK"), ("user_id", "FK"), ("uid / google_event_id", ""),
        ("title / agenda", ""), ("start_at / end_at", ""), ("conference_url", ""),
    ], "extra": 5},
    {"name": "meetings", "zone": "tich_hop", "x": 468, "y": 1228, "w": 208, "cols": [
        ("id", "PK"), ("user_id", "FK"), ("project_id", "FK"), ("page_id", "FK"),
        ("calendar_event_id", "FK"), ("title / source / status", ""), ("transcript / suggestions", ""),
    ], "extra": 10},

    # --- 2. Dự án & Trao đổi ---
    {"name": "project_members", "zone": "du_an", "x": 792, "y": 144, "w": 194, "cols": [
        ("id", "PK"), ("project_id", "FK"), ("user_id", "FK"), ("role / owner_flag", ""),
        ("starred", ""),
    ], "extra": 2},
    {"name": "project_invitations", "zone": "du_an", "x": 792, "y": 388, "w": 194, "cols": [
        ("id", "PK"), ("project_id", "FK"), ("invited_by", "FK"), ("email / role", ""),
        ("token", "UK"), ("expires_at", ""),
    ], "extra": 2},
    {"name": "projects", "zone": "du_an", "x": 1054, "y": 144, "w": 204, "hub": True, "cols": [
        ("id", "PK"), ("name", ""), ("status / color", ""), ("due_date", ""),
        ("work_days", ""), ("dependency_shift", ""), ("time_tracking", ""),
    ], "extra": 7},
    {"name": "messages", "zone": "du_an", "x": 1054, "y": 432, "w": 204, "cols": [
        ("id", "PK"), ("project_id", "FK"), ("author_id", "FK"), ("title", ""),
        ("body / mentions", ""), ("last_activity_at", ""),
    ], "extra": 5},
    {"name": "status_updates", "zone": "du_an", "x": 1334, "y": 144, "w": 198, "cols": [
        ("id", "PK"), ("project_id", "FK"), ("author_id", "FK"), ("status / title", ""),
        ("body / highlights", ""),
    ], "extra": 5},
    {"name": "status_drafts", "zone": "du_an", "x": 1592, "y": 144, "w": 202, "cols": [
        ("id", "PK"), ("project_id", "FK"), ("author_id", "FK"), ("update_id", "FK"),
        ("status / title", ""), ("collaborators", ""),
    ], "extra": 6},
    {"name": "project_budgets", "zone": "du_an", "x": 1334, "y": 420, "w": 204, "cols": [
        ("project_id", "PF"), ("enabled / kind", ""), ("amount / minutes", ""),
        ("currency / entries", ""), ("alert_percent", ""),
    ], "extra": 3},
    {"name": "project_rates", "zone": "du_an", "x": 1592, "y": 442, "w": 202, "cols": [
        ("id", "PK"), ("project_id", "FK"), ("user_id", "FK"), ("rate", ""),
    ], "extra": 2},

    # --- 3. Công việc, Kế hoạch khung giờ & Chi phí ---
    {"name": "task_dependencies", "zone": "viec", "x": 792, "y": 788, "w": 196, "cols": [
        ("task_id", "PF"), ("blocked_by_id", "PF"),
    ], "extra": 0},
    {"name": "task_collaborators", "zone": "viec", "x": 792, "y": 938, "w": 196, "cols": [
        ("task_id", "PF"), ("user_id", "PF"), ("created_at", ""),
    ], "extra": 0},
    {"name": "timers", "zone": "viec", "x": 792, "y": 1110, "w": 196, "cols": [
        ("user_id", "PF"), ("task_id", "FK"), ("started_at", ""),
    ], "extra": 0},
    {"name": "time_blocks", "zone": "viec", "x": 792, "y": 1298, "w": 196, "cols": [
        ("id", "PK"), ("task_id", "FK"), ("user_id", "FK"), ("start_at / end_at", ""),
    ], "extra": 0},
    {"name": "tasks", "zone": "viec", "x": 1054, "y": 788, "w": 212, "hub": True, "cols": [
        ("id", "PK"), ("project_id", "FK"), ("parent_id", "FK"),
        ("creator_id / assignee_id", "FK"), ("assigned_by", "FK"),
        ("title / status", ""), ("start_date / due_at", ""),
        ("estimate_minutes / planned_on", ""), ("is_milestone / repeat", ""),
        ("source / field_values", ""),
    ], "extra": 11},
    {"name": "time_entries", "zone": "viec", "x": 1344, "y": 788, "w": 204, "cols": [
        ("id", "PK"), ("task_id", "FK"), ("project_id", "FK"), ("user_id", "FK"),
        ("minutes / spent_on", ""), ("billable / general", ""),
    ], "extra": 3},
    {"name": "timesheet_rows", "zone": "viec", "x": 1344, "y": 1138, "w": 204, "cols": [
        ("id", "PK"), ("user_id", "FK"), ("project_id", "FK"), ("task_id", "FK"),
        ("week / removed", ""),
    ], "extra": 0},
    {"name": "timesheet_submissions", "zone": "viec", "x": 1592, "y": 1138, "w": 206, "cols": [
        ("id", "PK"), ("user_id", "FK"), ("submitted_by", "FK"), ("reviewed_by", "FK"),
        ("week / status", ""), ("submitted_at / reviewed_at", ""),
    ], "extra": 2},

    # --- 4. Tổ chức việc & Mẫu ---
    {"name": "fields", "zone": "to_chuc", "x": 1912, "y": 144, "w": 196, "cols": [
        ("id", "PK"), ("user_id", "FK"), ("project_id", "FK"), ("name / type", ""),
        ("options / format", ""), ("system_key / edit_access", ""),
    ], "extra": 2},
    {"name": "views", "zone": "to_chuc", "x": 2142, "y": 144, "w": 190, "cols": [
        ("id", "PK"), ("user_id", "FK"), ("project_id", "FK"), ("name / type", ""),
        ("config / is_default", ""),
    ], "extra": 1},
    {"name": "project_templates", "zone": "to_chuc", "x": 2362, "y": 144, "w": 190, "cols": [
        ("id", "PK"), ("user_id", "FK"), ("name", ""), ("content / used_at", ""),
    ], "extra": 2},
    {"name": "field_templates", "zone": "to_chuc", "x": 2362, "y": 344, "w": 190, "cols": [
        ("id", "PK"), ("user_id", "FK"), ("name / type", ""), ("options / format", ""),
    ], "extra": 2},

    # --- 5. Tài liệu & Bình luận ---
    {"name": "pages", "zone": "tai_lieu", "x": 1912, "y": 640, "w": 204, "cols": [
        ("id", "PK"), ("user_id / creator_id", "FK"), ("project_id", "FK"),
        ("title / version", ""), ("content / category", ""), ("based_on_id", ""),
    ], "extra": 6},
    {"name": "comments", "zone": "tai_lieu", "x": 1912, "y": 876, "w": 204, "cols": [
        ("id", "PK"), ("author_id", "FK"), ("task_id", "FK"), ("message_id", "FK"),
        ("page_id", "FK"), ("body / thread / resolved_at", ""),
    ], "extra": 6},
    {"name": "attachments", "zone": "tai_lieu", "x": 2274, "y": 640, "w": 226, "cols": [
        ("id", "PK"), ("creator_id", "FK"), ("attachable_type / id", ""),
        ("kind / inline / name", ""), ("path / url / mime_type", ""),
    ], "extra": 6},
    {"name": "page_versions", "zone": "tai_lieu", "x": 2274, "y": 876, "w": 226, "cols": [
        ("id", "PK"), ("page_id", "FK"), ("user_id", "FK"),
        ("title / content", ""), ("saved_at / created_at", ""),
    ], "extra": 0},

    # --- 7. Thông báo, Nhắc nhở & Lịch sử ---
    {"name": "reminder_logs", "zone": "thong_bao", "x": 1912, "y": 1192, "w": 200, "cols": [
        ("id", "PK"), ("task_id", "FK"), ("user_id", "FK"), ("stage / due_at", ""),
        ("sent_at", ""),
    ], "extra": 0},
    {"name": "inbox_notifications", "zone": "thong_bao", "x": 1912, "y": 1424, "w": 206, "cols": [
        ("id", "PK"), ("user_id / actor_id", "FK"), ("task_id", "FK"),
        ("type / data", ""), ("read_at / archived_at", ""),
    ], "extra": 3},
    {"name": "mention_logs", "zone": "thong_bao", "x": 2274, "y": 1192, "w": 216, "cols": [
        ("id", "PK"), ("user_id / actor_id", "FK"), ("mentionable_type / id", ""),
        ("created_at", ""),
    ], "extra": 0},
    {"name": "audit_logs", "zone": "thong_bao", "x": 2274, "y": 1410, "w": 226, "cols": [
        ("id", "PK"), ("user_id", "FK"), ("project_id", "FK"),
        ("action / batch_id", ""), ("auditable_type / id", ""), ("old_values / new_values", ""),
    ], "extra": 3},
]

# Quan hệ Crow's Foot: (src_table, dst_table, card_src, card_dst, tier, label)
# card ∈ {"1", "01", "1n", "0n"}
# tier = "primary" (nét rõ nổi bật) | "secondary" (dây dài trỏ về users, nét mảnh dịu cho đỡ rối mắt)
RELS_CF: list[tuple[str, str, str, str, str, str]] = [
    # --- Nội bộ Tài khoản ---
    ("users", "user_emails", "1", "0n", "primary", "user_id"),
    ("users", "working_hours", "1", "0n", "primary", "user_id"),
    ("users", "away_ranges", "1", "0n", "primary", "user_id"),
    ("users", "users", "01", "0n", "primary", "timesheet_reviewer_id"),

    # --- Tài khoản <-> Dự án ---
    ("users", "project_members", "1", "0n", "primary", "user_id"),
    ("projects", "project_members", "1", "1n", "primary", "project_id"),
    ("projects", "project_invitations", "1", "0n", "primary", "project_id"),
    ("users", "project_invitations", "1", "0n", "secondary", "invited_by"),
    ("projects", "project_budgets", "1", "01", "primary", "project_id (1:1)"),
    ("projects", "project_rates", "1", "0n", "primary", "project_id"),
    ("users", "project_rates", "1", "0n", "secondary", "user_id"),
    ("projects", "status_updates", "1", "0n", "primary", "project_id"),
    ("users", "status_updates", "1", "0n", "secondary", "author_id"),
    ("projects", "status_drafts", "1", "0n", "primary", "project_id"),
    ("status_updates", "status_drafts", "01", "0n", "primary", "update_id"),
    ("users", "status_drafts", "1", "0n", "secondary", "author_id"),
    ("projects", "messages", "1", "0n", "primary", "project_id"),
    ("users", "messages", "1", "0n", "secondary", "author_id"),

    # --- Công việc, Kế hoạch & Chi phí ---
    ("projects", "tasks", "01", "0n", "primary", "project_id"),
    ("users", "tasks", "1", "0n", "primary", "creator / assignee / assigned_by"),
    ("tasks", "tasks", "01", "0n", "primary", "parent_id"),
    ("tasks", "task_dependencies", "1", "0n", "primary", "task_id / blocked_by_id"),
    ("tasks", "task_collaborators", "1", "0n", "primary", "task_id"),
    ("users", "task_collaborators", "1", "0n", "secondary", "user_id"),
    ("tasks", "timers", "1", "0n", "primary", "task_id"),
    ("users", "timers", "1", "01", "primary", "user_id"),
    ("tasks", "time_blocks", "1", "0n", "primary", "task_id"),
    ("users", "time_blocks", "1", "0n", "secondary", "user_id"),
    ("tasks", "time_entries", "01", "0n", "primary", "task_id"),
    ("projects", "time_entries", "01", "0n", "primary", "project_id"),
    ("users", "time_entries", "1", "0n", "secondary", "user_id"),
    ("tasks", "timesheet_rows", "01", "0n", "primary", "task_id"),
    ("projects", "timesheet_rows", "01", "0n", "primary", "project_id"),
    ("users", "timesheet_rows", "1", "0n", "secondary", "user_id"),
    ("users", "timesheet_submissions", "1", "0n", "secondary", "user / submitted / reviewed"),

    # --- Tổ chức & Mẫu ---
    ("projects", "fields", "01", "0n", "primary", "project_id"),
    ("users", "fields", "01", "0n", "secondary", "user_id"),
    ("projects", "views", "01", "0n", "primary", "project_id"),
    ("users", "views", "01", "0n", "secondary", "user_id"),
    ("users", "project_templates", "1", "0n", "secondary", "user_id"),
    ("users", "field_templates", "1", "0n", "secondary", "user_id"),

    # --- Tài liệu & Bình luận ---
    ("projects", "pages", "01", "0n", "primary", "project_id"),
    ("users", "pages", "1", "0n", "secondary", "user_id / creator_id"),
    ("pages", "page_versions", "1", "0n", "primary", "page_id"),
    ("users", "page_versions", "01", "0n", "secondary", "user_id"),
    ("tasks", "comments", "01", "0n", "primary", "task_id"),
    ("messages", "comments", "01", "0n", "primary", "message_id"),
    ("pages", "comments", "01", "0n", "primary", "page_id"),
    ("users", "comments", "1", "0n", "secondary", "author_id"),
    ("users", "attachments", "1", "0n", "secondary", "creator_id (morph)"),

    # --- Lịch, Cuộc họp & Email ---
    ("users", "google_connections", "1", "01", "primary", "user_id (1:1)"),
    ("users", "calendar_sources", "1", "0n", "primary", "user_id"),
    ("calendar_sources", "calendar_events", "1", "0n", "primary", "source_id"),
    ("tasks", "calendar_events", "01", "01", "primary", "task_id (1:1)"),
    ("users", "inbound_emails", "1", "0n", "primary", "user_id"),
    ("tasks", "inbound_emails", "01", "0n", "primary", "task_id"),
    ("projects", "project_meetings", "1", "0n", "primary", "project_id"),
    ("users", "project_meetings", "01", "0n", "secondary", "user_id"),
    ("calendar_events", "meetings", "01", "0n", "primary", "calendar_event_id"),
    ("projects", "meetings", "01", "0n", "primary", "project_id"),
    ("pages", "meetings", "01", "01", "primary", "page_id"),
    ("users", "meetings", "1", "0n", "secondary", "user_id"),

    # --- Thông báo, Nhắc nhở & Lịch sử ---
    ("tasks", "reminder_logs", "1", "0n", "primary", "task_id"),
    ("users", "reminder_logs", "1", "0n", "secondary", "user_id"),
    ("tasks", "inbox_notifications", "01", "0n", "primary", "task_id"),
    ("users", "inbox_notifications", "1", "0n", "secondary", "user_id / actor_id"),
    ("users", "mention_logs", "1", "0n", "secondary", "user_id / actor_id"),
    ("projects", "audit_logs", "01", "0n", "primary", "project_id"),
    ("users", "audit_logs", "01", "0n", "secondary", "user_id"),
]


# ======================================================================================
# 2. TÍNH KÍCH THƯỚC THẺ BẢNG & A* ORTHOGONAL CORRIDOR ROUTER (NÉ 100% THẺ BẢNG)
# ======================================================================================

HEADER_H = 26
ROW_H = 18
EXTRA_H = 16
CANVAS_W = 2610
CANVAS_H = 1815
GRID_STEP = 14


def compute_tables() -> dict[str, dict[str, Any]]:
    tables = {}
    for spec in TABLES_SPEC:
        h = HEADER_H + len(spec["cols"]) * ROW_H + (EXTRA_H if spec["extra"] > 0 else 4) + 4
        tables[spec["name"]] = {
            **spec,
            "h": h,
            "cx": spec["x"] + spec["w"] / 2.0,
            "cy": spec["y"] + h / 2.0,
        }
    return tables


def route_all_edges(tables: dict[str, dict[str, Any]]) -> list[dict[str, Any]]:
    gw = CANVAS_W // GRID_STEP + 2
    gh = CANVAS_H // GRID_STEP + 2

    # Lưới tường cản (thẻ bảng + dải chữ tiêu đề 7 vùng phân hệ để dây KHÔNG cắt ngang tiêu đề!)
    blocked = [[False] * gw for _ in range(gh)]
    for z in ZONES:
        zx1 = max(1, int((z["x"] + 6) // GRID_STEP))
        zy1 = max(1, int((z["y"] + 4) // GRID_STEP))
        zx2 = min(gw - 2, int((z["x"] + min(z["w"] - 12, 390)) // GRID_STEP))
        zy2 = min(gh - 2, int((z["y"] + 30) // GRID_STEP))
        for gy in range(zy1, zy2 + 1):
            row = blocked[gy]
            for gx in range(zx1, zx2 + 1):
                row[gx] = True
    for t in tables.values():
        gx1 = max(1, int((t["x"] - 10) // GRID_STEP))
        gy1 = max(1, int((t["y"] - 10) // GRID_STEP))
        gx2 = min(gw - 2, int((t["x"] + t["w"] + 10) // GRID_STEP))
        gy2 = min(gh - 2, int((t["y"] + t["h"] + 10) // GRID_STEP))
        for gy in range(gy1, gy2 + 1):
            row = blocked[gy]
            for gx in range(gx1, gx2 + 1):
                row[gx] = True

    # Đếm mật độ sử dụng mỗi ô lưới để dây song song tự tách làn!
    usage = [[0] * gw for _ in range(gh)]
    port_counts: dict[tuple[str, str], int] = {}

    def pick_port(src: dict[str, Any], dst: dict[str, Any], preferred_side: str | None = None) -> tuple[str, float, float, int, int]:
        dx = dst["cx"] - src["cx"]
        dy = dst["cy"] - src["cy"]
        if preferred_side:
            side = preferred_side
        elif abs(dx) >= abs(dy) * 0.85:
            side = "E" if dx >= 0 else "W"
        else:
            side = "S" if dy >= 0 else "N"

        idx = port_counts.get((src["name"], side), 0)
        port_counts[(src["name"], side)] = idx + 1
        # So le quanh tâm cạnh theo chuỗi 0, +1, -1, +2, -2, ...
        slot = 0 if idx == 0 else ((idx + 1) // 2) * (1 if idx % 2 == 1 else -1)
        offset = slot * 14.0

        if side == "E":
            px = src["x"] + src["w"]
            py = max(src["y"] + 16, min(src["y"] + src["h"] - 14, src["cy"] + offset))
            gx, gy = min(gw - 2, int((px + 14) // GRID_STEP)), int(round(py / GRID_STEP))
        elif side == "W":
            px = src["x"]
            py = max(src["y"] + 16, min(src["y"] + src["h"] - 14, src["cy"] + offset))
            gx, gy = max(1, int((px - 14) // GRID_STEP)), int(round(py / GRID_STEP))
        elif side == "S":
            px = max(src["x"] + 18, min(src["x"] + src["w"] - 18, src["cx"] + offset))
            py = src["y"] + src["h"]
            gx, gy = int(round(px / GRID_STEP)), min(gh - 2, int((py + 14) // GRID_STEP))
        else:  # N
            px = max(src["x"] + 18, min(src["x"] + src["w"] - 18, src["cx"] + offset))
            py = src["y"]
            gx, gy = int(round(px / GRID_STEP)), max(1, int((py - 14) // GRID_STEP))

        # Đảm bảo ô ra khỏi cổng không bị tường chặn
        gx = max(1, min(gw - 2, gx))
        gy = max(1, min(gh - 2, gy))
        return side, px, py, gx, gy

    def astar(sx: int, sy: int, tx: int, ty: int) -> list[tuple[int, int]]:
        # Trạng thái: (gx, gy, dir_idx)  dir: 0=E, 1=W, 2=S, 3=N
        dirs = [(1, 0), (-1, 0), (0, 1), (0, -1)]
        start_h = abs(tx - sx) + abs(ty - sy)
        pq: list[tuple[float, int, int, int]] = [(start_h, sx, sy, -1)]
        best: dict[tuple[int, int, int], float] = {(sx, sy, -1): 0.0}
        parent: dict[tuple[int, int, int], tuple[int, int, int] | None] = {(sx, sy, -1): None}

        while pq:
            f, x, y, d_in = heapq.heappop(pq)
            g = best[(x, y, d_in)]
            if x == tx and y == ty:
                # Truy vết
                path = []
                cur: tuple[int, int, int] | None = (x, y, d_in)
                while cur is not None:
                    path.append((cur[0], cur[1]))
                    cur = parent[cur]
                path.reverse()
                return path
            if f > g + abs(tx - x) + abs(ty - y) + 1e-6:
                continue
            for nd, (ddx, ddy) in enumerate(dirs):
                nx, ny = x + ddx, y + ddy
                if not (1 <= nx < gw - 1 and 1 <= ny < gh - 1):
                    continue
                if blocked[ny][nx] and not (nx == tx and ny == ty):
                    continue
                step_cost = 1.0 + usage[ny][nx] * 2.8
                if d_in != -1 and nd != d_in:
                    step_cost += 3.2  # phạt góc rẽ cho dây ít gấp khúc
                ng = g + step_cost
                state = (nx, ny, nd)
                if ng < best.get(state, 1e18):
                    best[state] = ng
                    parent[state] = (x, y, d_in)
                    heapq.heappush(pq, (ng + abs(tx - nx) + abs(ty - ny), nx, ny, nd))
        return [(sx, sy), (tx, sy), (tx, ty)]

    def simplify(pts: list[tuple[float, float]]) -> list[tuple[float, float]]:
        if len(pts) <= 2:
            return pts
        out = [pts[0]]
        for i in range(1, len(pts) - 1):
            x0, y0 = out[-1]
            x1, y1 = pts[i]
            x2, y2 = pts[i + 1]
            if (abs(x0 - x1) < 0.5 and abs(x1 - x2) < 0.5) or (abs(y0 - y1) < 0.5 and abs(y1 - y2) < 0.5):
                continue
            if math.hypot(x1 - x0, y1 - y0) < 1.0:
                continue
            out.append((x1, y1))
        out.append(pts[-1])
        return out

    routed: list[dict[str, Any]] = []
    # Định tuyến các dây ngắn/chính trước để đường ngắn thật sạch, dây dài tự vòng theo đại lộ trống
    indexed = list(enumerate(RELS_CF))
    indexed.sort(key=lambda item: (
        0 if item[1][4] == "primary" else 1,
        math.hypot(tables[item[1][0]]["cx"] - tables[item[1][1]]["cx"],
                   tables[item[1][0]]["cy"] - tables[item[1][1]]["cy"]),
    ))

    for orig_idx, (src_name, dst_name, card_src, card_dst, tier, label) in indexed:
        ts = tables[src_name]
        td = tables[dst_name]

        if src_name == dst_name:
            # Self-loop gọn ở góc trên-phải của bảng
            p1 = (ts["x"] + ts["w"], ts["y"] + 24)
            p2 = (ts["x"] + ts["w"] + 26, ts["y"] + 24)
            p3 = (ts["x"] + ts["w"] + 26, ts["y"] - 20)
            p4 = (ts["x"] + ts["w"] - 28, ts["y"] - 20)
            p5 = (ts["x"] + ts["w"] - 28, ts["y"])
            routed.append({
                "id": f"E{orig_idx}", "src": src_name, "dst": dst_name,
                "card_src": card_src, "card_dst": card_dst,
                "side_src": "E", "side_dst": "N",
                "tier": tier, "label": label,
                "pts": [p1, p2, p3, p4, p5],
            })
            continue

        side_s, px_s, py_s, gx_s, gy_s = pick_port(ts, td)
        side_d, px_d, py_d, gx_d, gy_d = pick_port(td, ts)
        grid_path = astar(gx_s, gy_s, gx_d, gy_d)
        for gx, gy in grid_path:
            usage[gy][gx] += 1

        pts: list[tuple[float, float]] = [(px_s, py_s)]
        # Đưa ra thẳng góc từ mép cổng tới điểm lưới đầu tiên
        fx, fy = grid_path[0][0] * GRID_STEP, grid_path[0][1] * GRID_STEP
        if side_s in ("E", "W"):
            pts.append((fx, py_s))
        else:
            pts.append((px_s, fy))

        for gx, gy in grid_path:
            pts.append((gx * GRID_STEP, gy * GRID_STEP))

        lx, ly = grid_path[-1][0] * GRID_STEP, grid_path[-1][1] * GRID_STEP
        if side_d in ("E", "W"):
            pts.append((lx, py_d))
        else:
            pts.append((px_d, ly))
        pts.append((px_d, py_d))

        routed.append({
            "id": f"E{orig_idx}", "src": src_name, "dst": dst_name,
            "card_src": card_src, "card_dst": card_dst,
            "side_src": side_s, "side_dst": side_d,
            "tier": tier, "label": label,
            "pts": simplify(pts),
        })

    return routed


# ======================================================================================
# 3. VẼ KÝ HIỆU CROW'S FOOT (||, o|, o<, |<) & SVG
# ======================================================================================

def rounded_path(pts: list[tuple[float, float]], r: float = 7.0) -> str:
    if len(pts) < 2:
        return ""
    if len(pts) == 2:
        return f"M {pts[0][0]:.1f} {pts[0][1]:.1f} L {pts[1][0]:.1f} {pts[1][1]:.1f}"
    parts = [f"M {pts[0][0]:.1f} {pts[0][1]:.1f}"]
    for i in range(1, len(pts) - 1):
        p0, p1, p2 = pts[i - 1], pts[i], pts[i + 1]
        d1 = math.hypot(p1[0] - p0[0], p1[1] - p0[1])
        d2 = math.hypot(p2[0] - p1[0], p2[1] - p1[1])
        rad = min(r, d1 * 0.42, d2 * 0.42)
        if rad < 1.2:
            parts.append(f"L {p1[0]:.1f} {p1[1]:.1f}")
            continue
        q1 = (p1[0] - (p1[0] - p0[0]) * rad / d1, p1[1] - (p1[1] - p0[1]) * rad / d1)
        q2 = (p1[0] + (p2[0] - p1[0]) * rad / d2, p1[1] + (p2[1] - p1[1]) * rad / d2)
        parts.append(f"L {q1[0]:.1f} {q1[1]:.1f}")
        parts.append(f"Q {p1[0]:.1f} {p1[1]:.1f} {q2[0]:.1f} {q2[1]:.1f}")
    parts.append(f"L {pts[-1][0]:.1f} {pts[-1][1]:.1f}")
    return " ".join(parts)


def crows_foot_marker_svg(px: float, py: float, side: str, card: str, cls: str) -> str:
    """Vẽ đúng ký hiệu Crow's Foot ngay tại đầu cổng (px, py) đi ra theo hướng `side`."""
    # Vector đơn vị hướng đi ra ngoài thẻ bảng
    ux, uy = {"E": (1, 0), "W": (-1, 0), "S": (0, 1), "N": (0, -1)}[side]
    nx, ny = -uy, ux  # pháp tuyến

    def pt(along: float, perp: float) -> tuple[float, float]:
        return px + ux * along + nx * perp, py + uy * along + ny * perp

    els = []
    if card == "1":
        # Hai vạch ||
        for d in (5.0, 9.5):
            a, b = pt(d, -5.0), pt(d, 5.0)
            els.append(f'<line x1="{a[0]:.1f}" y1="{a[1]:.1f}" x2="{b[0]:.1f}" y2="{b[1]:.1f}" class="{cls}"/>')
    elif card == "01":
        # Vạch + vòng tròn o|
        a, b = pt(5.0, -5.0), pt(5.0, 5.0)
        els.append(f'<line x1="{a[0]:.1f}" y1="{a[1]:.1f}" x2="{b[0]:.1f}" y2="{b[1]:.1f}" class="{cls}"/>')
        c = pt(11.5, 0.0)
        els.append(f'<circle cx="{c[0]:.1f}" cy="{c[1]:.1f}" r="3.4" class="{cls} cf-circle"/>')
    elif card == "1n":
        # Chân chim + vạch |<
        p_join = pt(10.0, 0.0)
        p_t, p_b = pt(0.5, -5.2), pt(0.5, 5.2)
        els.append(f'<path d="M {p_t[0]:.1f} {p_t[1]:.1f} L {p_join[0]:.1f} {p_join[1]:.1f} L {p_b[0]:.1f} {p_b[1]:.1f}" class="{cls}" fill="none"/>')
        a, b = pt(12.5, -5.0), pt(12.5, 5.0)
        els.append(f'<line x1="{a[0]:.1f}" y1="{a[1]:.1f}" x2="{b[0]:.1f}" y2="{b[1]:.1f}" class="{cls}"/>')
    else:  # "0n"
        # Chân chim + vòng tròn o<
        p_join = pt(9.5, 0.0)
        p_t, p_b = pt(0.5, -5.2), pt(0.5, 5.2)
        els.append(f'<path d="M {p_t[0]:.1f} {p_t[1]:.1f} L {p_join[0]:.1f} {p_join[1]:.1f} L {p_b[0]:.1f} {p_b[1]:.1f}" class="{cls}" fill="none"/>')
        c = pt(14.0, 0.0)
        els.append(f'<circle cx="{c[0]:.1f}" cy="{c[1]:.1f}" r="3.4" class="{cls} cf-circle"/>')
    return "\n    ".join(els)


def render_crows_foot_svg(tables: dict[str, dict[str, Any]], edges: list[dict[str, Any]]) -> str:
    out = [
        f'<svg xmlns="http://www.w3.org/2000/svg" id="svg-cf" width="{CANVAS_W}" height="{CANVAS_H}" viewBox="0 0 {CANVAS_W} {CANVAS_H}" class="cf-svg">',
        "<defs>",
        "<style><![CDATA[",
        "  .cf-svg { background: #ffffff; font-family: 'Segoe UI', Arial, Helvetica, sans-serif; }",
        "  .cf-title { font-size: 23px; font-weight: 700; fill: #0f172a; }",
        "  .cf-sub { font-size: 13px; fill: #475569; }",
        "  .zone-label { font-size: 12px; font-weight: 700; letter-spacing: 0.6px; }",
        "  .tbl-card { filter: drop-shadow(0 2px 4px rgba(15,23,42,0.07)); cursor: pointer; transition: opacity .15s; }",
        "  .tbl-body { fill: #ffffff; stroke-width: 1.5; }",
        "  .tbl-body-hub { fill: #ffffff; stroke-width: 2.3; }",
        "  .tbl-name { font-size: 12.5px; font-weight: 700; fill: #ffffff; dominant-baseline: central; }",
        "  .col-name { font-size: 10.8px; fill: #1e293b; font-family: 'Consolas', 'Cascadia Code', 'Segoe UI', monospace; dominant-baseline: central; }",
        "  .col-pk { font-weight: 700; fill: #0f172a; }",
        "  .col-extra { font-size: 9.8px; font-style: italic; fill: #64748b; dominant-baseline: central; }",
        "  .badge-txt { font-size: 8.5px; font-weight: 700; text-anchor: middle; dominant-baseline: central; }",
        "  .edge-pri { stroke: #334155; stroke-width: 1.35; fill: none; stroke-linecap: round; stroke-linejoin: round; }",
        "  .edge-sec { stroke: #94a3b8; stroke-width: 1.05; stroke-dasharray: 4 2.5; fill: none; stroke-linecap: round; stroke-linejoin: round; opacity: 0.72; }",
        "  .cf-circle { fill: #ffffff; }",
        "  .dimmed { opacity: 0.12 !important; }",
        "  .hl .edge-pri, .hl .edge-sec { stroke: #1d4ed8 !important; stroke-width: 2.3 !important; stroke-dasharray: none !important; opacity: 1 !important; }",
        "  .hide-sec .tier-sec { display: none; }",
        "  .legend-title { font-size: 12px; font-weight: 700; fill: #0f172a; }",
        "  .legend-txt { font-size: 11.2px; fill: #334155; }",
        "]]></style>",
        "</defs>",
        f'<rect x="0" y="0" width="{CANVAS_W}" height="{CANVAS_H}" fill="#ffffff"/>',
        '<text x="36" y="42" class="cf-title">SƠ ĐỒ THỰC THỂ KẾT HỢP (ERD — CROW\'S FOOT) HỆ THỐNG KAIRO — 38 BẢNG NGHIỆP VỤ</text>',
        '<text x="36" y="66" class="cf-sub">Bản rút gọn trực quan cho báo cáo A4 ngang · Đầy đủ 38 bảng CSDL kairo_solo (2026-12-06, gồm page_versions) · Nét liền: quan hệ lõi; nét đứt mảnh: tham chiếu phụ tới users</text>',
        f'<line x1="36" y1="82" x2="{CANVAS_W - 36}" y2="82" stroke="#e2e8f0" stroke-width="1.2"/>',
    ]

    # --- Lớp 1: 7 Vùng phân hệ màu pastel ---
    out.append('<g class="zones">')
    for z in ZONES:
        out.append(
            f'  <rect x="{z["x"]}" y="{z["y"]}" width="{z["w"]}" height="{z["h"]}" rx="10" '
            f'fill="{z["bg"]}" stroke="{z["border"]}" stroke-width="1.3"/>'
        )
        out.append(
            f'  <text x="{z["x"] + 16}" y="{z["y"] + 24}" class="zone-label" fill="{z["color"]}">{xml_escape(z["label"])}</text>'
        )
    out.append("</g>")

    # --- Lớp 2: Các đường nối chân chim (nét phụ trước, nét chính sau) ---
    out.append('<g class="cf-edges">')
    for tier_pass in ("secondary", "primary"):
        for e in edges:
            if e["tier"] != tier_pass:
                continue
            cls = "edge-pri" if e["tier"] == "primary" else "edge-sec"
            tier_cls = "tier-pri" if e["tier"] == "primary" else "tier-sec"
            d = rounded_path(e["pts"], r=6.5)
            p_start = e["pts"][0]
            p_end = e["pts"][-1]
            m1 = crows_foot_marker_svg(p_start[0], p_start[1], e["side_src"], e["card_src"], cls)
            m2 = crows_foot_marker_svg(p_end[0], p_end[1], e["side_dst"], e["card_dst"], cls)
            out.append(
                f'  <g class="hoverable cf-edge {tier_cls}" data-src="{xml_escape(e["src"])}" data-dst="{xml_escape(e["dst"])}">'
            )
            out.append(f'    <title>{xml_escape(e["src"])} ({e["card_src"]}) — ({e["card_dst"]}) {xml_escape(e["dst"])} [{xml_escape(e["label"])}]</title>')
            out.append(f'    <path d="{d}" class="{cls}"/>')
            out.append(f"    {m1}")
            out.append(f"    {m2}")
            out.append("  </g>")
    out.append("</g>")

    # --- Lớp 3: 38 Thẻ bảng ---
    out.append('<g class="cf-tables">')
    for t in tables.values():
        z = ZONE_MAP[t["zone"]]
        x, y, w, h = t["x"], t["y"], t["w"], t["h"]
        bcls = "tbl-body-hub" if t.get("hub") else "tbl-body"
        out.append(
            f'  <g class="hoverable tbl-card" data-table="{xml_escape(t["name"])}" data-name="{xml_escape(t["name"])}">'
        )
        # Thân thẻ
        out.append(f'    <rect x="{x}" y="{y}" width="{w}" height="{h}" rx="6" class="{bcls}" stroke="{z["color"]}"/>')
        # Header màu phân hệ bo 2 góc trên
        out.append(
            f'    <path d="M {x} {y + 6} Q {x} {y} {x + 6} {y} L {x + w - 6} {y} Q {x + w} {y} {x + w} {y + 6} '
            f'L {x + w} {y + HEADER_H} L {x} {y + HEADER_H} Z" fill="{z["color"]}"/>'
        )
        out.append(f'    <text x="{x + 10}" y="{y + HEADER_H / 2:.1f}" class="tbl-name">{xml_escape(t["name"])}</text>')

        cy = y + HEADER_H + ROW_H / 2.0 + 2
        for idx, (cname, tag) in enumerate(t["cols"]):
            if idx > 0:
                ly = y + HEADER_H + idx * ROW_H + 2
                out.append(f'    <line x1="{x + 1}" y1="{ly}" x2="{x + w - 1}" y2="{ly}" stroke="#f1f5f9" stroke-width="1"/>')
            tx = x + 10
            if tag == "PK":
                out.append(f'    <rect x="{x + 7}" y="{cy - 6.5:.1f}" width="21" height="13" rx="3" fill="#FEF3C7" stroke="#D97706" stroke-width="0.8"/>')
                out.append(f'    <text x="{x + 17.5:.1f}" y="{cy:.1f}" class="badge-txt" fill="#B45309">PK</text>')
                tx = x + 33
            elif tag == "PF":
                out.append(f'    <rect x="{x + 7}" y="{cy - 6.5:.1f}" width="29" height="13" rx="3" fill="#FEF3C7" stroke="#2563EB" stroke-width="0.8"/>')
                out.append(f'    <text x="{x + 21.5:.1f}" y="{cy:.1f}" class="badge-txt" fill="#1D4ED8">PK,FK</text>')
                tx = x + 41
            elif tag == "FK":
                out.append(f'    <rect x="{x + 7}" y="{cy - 6.5:.1f}" width="21" height="13" rx="3" fill="#DBEAFE" stroke="#3B82F6" stroke-width="0.8"/>')
                out.append(f'    <text x="{x + 17.5:.1f}" y="{cy:.1f}" class="badge-txt" fill="#1D4ED8">FK</text>')
                tx = x + 33
            elif tag == "UK":
                out.append(f'    <rect x="{x + 7}" y="{cy - 6.5:.1f}" width="21" height="13" rx="3" fill="#EDE9FE" stroke="#7C3AED" stroke-width="0.8"/>')
                out.append(f'    <text x="{x + 17.5:.1f}" y="{cy:.1f}" class="badge-txt" fill="#6D28D9">UK</text>')
                tx = x + 33
            ccls = "col-name col-pk" if tag in ("PK", "PF") else "col-name"
            out.append(f'    <text x="{tx}" y="{cy:.1f}" class="{ccls}">{xml_escape(cname)}</text>')
            cy += ROW_H

        if t["extra"] > 0:
            out.append(f'    <text x="{x + 10}" y="{cy - 1:.1f}" class="col-extra">+ {t["extra"]} cột chi tiết / cấu hình khác</text>')
        out.append("  </g>")
    out.append("</g>")

    # --- Lớp 4: Chú giải Crow's Foot ở đáy trang ---
    ly = CANVAS_H - 86
    out.append(f'<g class="legend" transform="translate(36, {ly})">')
    out.append(f'  <rect x="0" y="0" width="{CANVAS_W - 72}" height="62" rx="8" fill="#f8fafc" stroke="#cbd5e1" stroke-width="1.2"/>')
    out.append('  <text x="16" y="24" class="legend-title">CHÚ GIẢI KÝ HIỆU CROW\'S FOOT</text>')
    # Các ký hiệu mẫu
    items = [
        (240, "1", "Đúng một (1..1)"),
        (430, "01", "Không hoặc một (0..1)"),
        (660, "1n", "Một hoặc nhiều (1..n)"),
        (890, "0n", "Không hoặc nhiều (0..n)"),
    ]
    for ix, code, desc in items:
        out.append(f'  <line x1="{ix}" y1="22" x2="{ix + 34}" y2="22" class="edge-pri"/>')
        out.append("  " + crows_foot_marker_svg(ix, 22, "E", code, "edge-pri"))
        out.append(f'  <text x="{ix + 42}" y="26" class="legend-txt">{desc}</text>')

    out.append('  <line x1="1150" y1="22" x2="1195" y2="22" class="edge-pri"/>')
    out.append('  <text x="1204" y="26" class="legend-txt">Quan hệ nghiệp vụ lõi</text>')
    out.append('  <line x1="1380" y1="22" x2="1425" y2="22" class="edge-sec"/>')
    out.append('  <text x="1434" y="26" class="legend-txt">Tham chiếu phụ tới users (tác giả / người gửi / duyệt)</text>')

    out.append(
        '  <text x="16" y="48" class="legend-txt">'
        'Ghi chú ràng buộc:  [XOR] fields, views, pages thuộc đúng 1 trong users | projects; comments gắn đúng 1 trong tasks | messages | pages   ·   '
        '[Morph — không FK] attachments (task|page|project|user), mention_logs (task|page), audit_logs (mọi model)'
        '</text>'
    )
    out.append("</g>")
    out.append("</svg>")
    return "\n".join(out)


# ======================================================================================
# 4. XUẤT FILE .DRAWIO (CHỈNH TAY KÉO THẢ)
# ======================================================================================

def build_cf_drawio(tables: dict[str, dict[str, Any]], edges: list[dict[str, Any]]) -> str:
    cells = [
        '        <mxCell id="0"/>',
        '        <mxCell id="1" parent="0"/>',
    ]
    cnt = 2
    t_ids: dict[str, str] = {}

    def nid() -> str:
        nonlocal cnt
        v = f"cf{cnt}"
        cnt += 1
        return v

    # Vùng phân hệ
    for z in ZONES:
        cid = nid()
        cells.append(
            f'        <mxCell id="{cid}" value="{xml_escape(z["label"])}" '
            f'style="rounded=1;arcSize=4;whiteSpace=wrap;html=1;verticalAlign=top;align=left;spacingLeft=12;spacingTop=6;'
            f'fillColor={z["bg"]};strokeColor={z["border"]};fontColor={z["color"]};fontStyle=1;fontSize=12;" '
            f'vertex="1" parent="1"><mxGeometry x="{z["x"]}" y="{z["y"]}" width="{z["w"]}" height="{z["h"]}" as="geometry"/></mxCell>'
        )

    # Bảng
    for t in tables.values():
        z = ZONE_MAP[t["zone"]]
        cid = nid()
        t_ids[t["name"]] = cid
        rows_html = []
        for cname, tag in t["cols"]:
            prefix = f"<b>[{tag}]</b> " if tag else ""
            rows_html.append(f"{prefix}{xml_escape(cname)}")
        if t["extra"] > 0:
            rows_html.append(f"<i>+ {t['extra']} cột khác</i>")
        body = "<div style='text-align:left;padding:4px 8px;font-family:Consolas,monospace;font-size:11px;line-height:1.45;'>" + "<br/>".join(rows_html) + "</div>"
        val = f"<div style='background:{z['color']};color:#fff;font-weight:700;padding:4px 8px;text-align:left;font-size:12px;'>{xml_escape(t['name'])}</div>{body}"
        sw = 2.2 if t.get("hub") else 1.4
        cells.append(
            f'        <mxCell id="{cid}" value="{xml_escape(val)}" '
            f'style="rounded=1;arcSize=8;whiteSpace=wrap;html=1;verticalAlign=top;overflow=fill;'
            f'fillColor=#ffffff;strokeColor={z["color"]};strokeWidth={sw};" '
            f'vertex="1" parent="1"><mxGeometry x="{t["x"]}" y="{t["y"]}" width="{t["w"]}" height="{t["h"]}" as="geometry"/></mxCell>'
        )

    arrow_map = {
        "1": "ERmandOne",
        "01": "ERzeroToOne",
        "1n": "ERoneToMany",
        "0n": "ERzeroToMany",
    }

    # Cạnh chân chim
    for e in edges:
        eid = nid()
        s_arr = arrow_map[e["card_src"]]
        d_arr = arrow_map[e["card_dst"]]
        dashed = "dashed=1;strokeColor=#94a3b8;strokeWidth=1;" if e["tier"] == "secondary" else "strokeColor=#334155;strokeWidth=1.4;"
        mid = e["pts"][1:-1]
        pts_xml = ""
        if mid:
            pts_xml = "<Array as=\"points\">" + "".join(f'<mxPoint x="{px:.1f}" y="{py:.1f}"/>' for px, py in mid) + "</Array>"
        cells.append(
            f'        <mxCell id="{eid}" value="" '
            f'style="edgeStyle=orthogonalEdgeStyle;rounded=1;html=1;startArrow={s_arr};endArrow={d_arr};startFill=0;endFill=0;{dashed}" '
            f'edge="1" parent="1" source="{t_ids[e["src"]]}" target="{t_ids[e["dst"]]}">'
            f'<mxGeometry relative="1" as="geometry">{pts_xml}</mxGeometry></mxCell>'
        )

    return (
        '<?xml version="1.0" encoding="UTF-8"?>\n'
        '<mxfile host="app.diagrams.net" modified="2026-12-06T18:30:00.000Z" agent="Kairo CrowFoot Generator" version="24.7.0">\n'
        '  <diagram id="crows-foot" name="ERD Kairo (Crow\'s Foot 38 bảng)">\n'
        f'    <mxGraphModel dx="1422" dy="762" grid="1" gridSize="10" guides="1" tooltips="1" connect="1" arrows="1" fold="1" page="1" pageScale="1" pageWidth="{CANVAS_W}" pageHeight="{CANVAS_H}" math="0" shadow="0" background="#ffffff">\n'
        '      <root>\n'
        + "\n".join(cells)
        + "\n      </root>\n    </mxGraphModel>\n  </diagram>\n</mxfile>\n"
    )


# ======================================================================================
# 5. XUẤT TRANG HTML TƯƠNG TÁC (HOVER HIGHLIGHT, ẨN/HIỆN DÂY PHỤ, XUẤT PNG/SVG)
# ======================================================================================

def build_cf_html(svg_str: str) -> str:
    return f"""<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1"/>
<title>ERD Kairo — Crow's Foot (38 bảng, chuẩn báo cáo A4)</title>
<style>
  * {{ box-sizing: border-box; margin: 0; padding: 0; }}
  body {{ font-family: 'Segoe UI', system-ui, sans-serif; background: #e2e8f0; height: 100vh; display: flex; flex-direction: column; overflow: hidden; }}
  .bar {{ background: #fff; border-bottom: 1px solid #cbd5e1; padding: 8px 14px; display: flex; align-items: center; gap: 10px; flex-wrap: wrap; z-index: 10; }}
  .title {{ font-weight: 700; font-size: 14px; color: #0f172a; }}
  .sp {{ flex: 1; }}
  input {{ border: 1px solid #cbd5e1; border-radius: 6px; padding: 5px 9px; font-size: 12.5px; width: 190px; }}
  button {{ border: 1px solid #cbd5e1; background: #fff; color: #1e293b; padding: 5px 10px; border-radius: 6px; font-size: 12.5px; cursor: pointer; font-weight: 500; }}
  button:hover {{ background: #f8fafc; }}
  button.on {{ background: #eff6ff; color: #1d4ed8; border-color: #60a5fa; }}
  button.pri {{ background: #2563eb; color: #fff; border-color: #2563eb; }}
  .vp {{ flex: 1; position: relative; overflow: hidden; cursor: grab; background-image: radial-gradient(#cbd5e1 1px, transparent 1px); background-size: 20px 20px; }}
  .vp.grab {{ cursor: grabbing; }}
  .stage {{ position: absolute; top: 0; left: 0; transform-origin: 0 0; box-shadow: 0 12px 32px rgba(15,23,42,.12); background: #fff; }}
  .hit .tbl-body, .hit .tbl-body-hub {{ stroke: #dc2626 !important; stroke-width: 3.5 !important; }}
</style>
</head>
<body>
  <div class="bar">
    <div class="title">ERD Kairo · Crow's Foot (38 bảng — Gọn A4 ngang)</div>
    <span style="font-size:12px;color:#64748b">Di chuột vào bảng để làm nổi bật mọi liên kết · Lăn chuột để zoom · Kéo để di chuyển</span>
    <div class="sp"></div>
    <input id="q" type="search" placeholder="Tìm tên bảng (vd: tasks)..." />
    <button id="btnSec" class="on">Hiện dây phụ tới users</button>
    <button id="btnFit">Vừa màn hình</button>
    <button id="btnSvg">Tải SVG</button>
    <button id="btnPng" class="pri">Tải PNG (2x)</button>
  </div>
  <div class="vp" id="vp"><div class="stage" id="stage">{svg_str}</div></div>
<script>
const vp = document.getElementById('vp'), stage = document.getElementById('stage'), svg = document.getElementById('svg-cf');
let s = 1, tx = 0, ty = 0, pan = false, sx = 0, sy = 0, showSec = true;
const W = {CANVAS_W}, H = {CANVAS_H};
function apply() {{ stage.style.transform = `translate(${{tx}}px,${{ty}}px) scale(${{s}})`; }}
function fit() {{
  s = Math.min((vp.clientWidth - 36) / W, (vp.clientHeight - 36) / H, 1);
  tx = (vp.clientWidth - W * s) / 2; ty = (vp.clientHeight - H * s) / 2; apply();
}}
vp.addEventListener('wheel', e => {{
  e.preventDefault();
  const r = vp.getBoundingClientRect(), cx = e.clientX - r.left, cy = e.clientY - r.top;
  const ns = Math.max(0.2, Math.min(3.5, s * (e.deltaY < 0 ? 1.15 : 0.87)));
  tx = cx - (cx - tx) * (ns / s); ty = cy - (cy - ty) * (ns / s); s = ns; apply();
}}, {{ passive: false }});
vp.addEventListener('mousedown', e => {{ pan = true; sx = e.clientX - tx; sy = e.clientY - ty; vp.classList.add('grab'); }});
window.addEventListener('mousemove', e => {{ if (!pan) return; tx = e.clientX - sx; ty = e.clientY - sy; apply(); }});
window.addEventListener('mouseup', () => {{ pan = false; vp.classList.remove('grab'); }});
document.getElementById('btnFit').onclick = fit;
document.getElementById('btnSec').onclick = e => {{
  showSec = !showSec; svg.classList.toggle('hide-sec', !showSec); e.target.classList.toggle('on', showSec);
}};
svg.querySelectorAll('.tbl-card').forEach(card => {{
  card.addEventListener('mouseenter', () => {{
    const t = card.dataset.table;
    const neighbors = new Set([t]);
    svg.querySelectorAll('.cf-edge').forEach(ed => {{
      const hit = ed.dataset.src === t || ed.dataset.dst === t;
      if (hit) {{ neighbors.add(ed.dataset.src); neighbors.add(ed.dataset.dst); }}
      ed.classList.toggle('hl', hit);
      ed.classList.toggle('dimmed', !hit);
    }});
    svg.querySelectorAll('.tbl-card').forEach(c => c.classList.toggle('dimmed', !neighbors.has(c.dataset.table)));
  }});
  card.addEventListener('mouseleave', () => {{
    svg.querySelectorAll('.hoverable').forEach(el => el.classList.remove('dimmed', 'hl'));
  }});
}});
document.getElementById('q').addEventListener('input', e => {{
  const v = e.target.value.trim().toLowerCase();
  svg.querySelectorAll('.hit').forEach(el => el.classList.remove('hit'));
  if (!v) return;
  const hits = [...svg.querySelectorAll('.tbl-card')].filter(c => c.dataset.table.includes(v));
  hits.forEach(c => c.classList.add('hit'));
  if (hits[0]) {{
    const bb = hits[0].getBBox();
    s = Math.max(s, 1.0);
    tx = vp.clientWidth / 2 - (bb.x + bb.width / 2) * s;
    ty = vp.clientHeight / 2 - (bb.y + bb.height / 2) * s;
    apply();
  }}
}});
document.getElementById('btnSvg').onclick = () => {{
  const a = document.createElement('a');
  a.href = URL.createObjectURL(new Blob([svg.outerHTML], {{ type: 'image/svg+xml;charset=utf-8' }}));
  a.download = 'kairo-erd-crows-foot.svg'; a.click();
}};
document.getElementById('btnPng').onclick = () => {{
  const url = URL.createObjectURL(new Blob([svg.outerHTML], {{ type: 'image/svg+xml;charset=utf-8' }}));
  const img = new Image();
  img.onload = () => {{
    const cv = document.createElement('canvas'); cv.width = W * 2; cv.height = H * 2;
    const ctx = cv.getContext('2d'); ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, cv.width, cv.height);
    ctx.scale(2, 2); ctx.drawImage(img, 0, 0); URL.revokeObjectURL(url);
    const a = document.createElement('a'); a.href = cv.toDataURL('image/png'); a.download = 'kairo-erd-crows-foot.png'; a.click();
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
    tables = compute_tables()
    assert len(tables) == 38, f"Phải đủ 38 bảng, hiện có {len(tables)}"
    # Kiểm tra 0 va chạm thẻ bảng
    tlist = list(tables.values())
    overlaps = 0
    for i in range(len(tlist)):
        for j in range(i + 1, len(tlist)):
            a, b = tlist[i], tlist[j]
            if a["x"] < b["x"] + b["w"] + 8 and a["x"] + a["w"] + 8 > b["x"] and a["y"] < b["y"] + b["h"] + 8 and a["y"] + a["h"] + 8 > b["y"]:
                print(f"! OVERLAP TABLE: {a['name']} <-> {b['name']}")
                overlaps += 1
    # Kiểm tra bảng nằm trọn trong vùng zone
    for t in tlist:
        z = ZONE_MAP[t["zone"]]
        if not (t["x"] >= z["x"] + 6 and t["x"] + t["w"] <= z["x"] + z["w"] - 6 and t["y"] >= z["y"] + 28 and t["y"] + t["h"] <= z["y"] + z["h"] - 6):
            print(f"! OUT OF ZONE: {t['name']} in {z['id']} (t_bot={t['y']+t['h']} vs z_bot={z['y']+z['h']})")

    edges = route_all_edges(tables)
    svg_str = render_crows_foot_svg(tables, edges)
    (OUT_DIR / "kairo-erd-crows-foot.svg").write_text(svg_str, encoding="utf-8")
    (OUT_DIR / "kairo-erd-crows-foot.drawio").write_text(build_cf_drawio(tables, edges), encoding="utf-8")
    (OUT_DIR / "kairo-erd-crows-foot.html").write_text(build_cf_html(svg_str), encoding="utf-8")
    print(f"[crows-foot] {CANVAS_W}x{CANVAS_H}px | Tables: {len(tables)} | Edges: {len(edges)} | Table overlaps: {overlaps}")


if __name__ == "__main__":
    main()
