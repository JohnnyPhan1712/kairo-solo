# -*- coding: utf-8 -*-
"""
Bộ sơ đồ ERD Kairo chuyên dụng cho Slide thuyết trình 16:9 (1920x1080, xuất PNG 2x = 4K).
- Đủ 100% 39 bảng nghiệp vụ từ docs/agent/erd.dbml (cập nhật 2026-12-06, gồm page_versions).
- Kiến trúc 2 tầng để chiếu từ xa vẫn đọc rõ:
    0. kairo-erd-trinh-chieu-00-tong-quan      : Tổng quan 38 bảng / 7 phân hệ (ẩn cột, chỉ dây lõi)
    1. kairo-erd-trinh-chieu-01-du-an-to-chuc  : Tài khoản, Dự án, Thành viên & Tổ chức việc (13 bảng)
    2. kairo-erd-trinh-chieu-02-cong-viec-chi-phi : Công việc, Khung giờ & Thời gian / Chi phí (10 + 2 ref)
    3. kairo-erd-trinh-chieu-03-tai-lieu-trao-doi : Tài liệu, Phiên bản & Trao đổi (5 + 3 ref)
    4. kairo-erd-trinh-chieu-04-tich-hop-thong-bao: Tích hợp Lịch, Họp AI, Email & Thông báo / Lịch sử (10 + 4 ref)

Chạy:
  python tools/so-do/erd/generate_slide_erd.py
"""

from __future__ import annotations

import heapq
import math
from pathlib import Path
from typing import Any
from xml.sax.saxutils import escape as xml_escape

ROOT = Path(__file__).resolve().parents[3]
OUT_DIR = ROOT / "docs" / "bao-cao" / "tai-nguyen" / "chuong-2" / "erd" / "trinh-chieu-16x9"

SLIDE_W = 1920
SLIDE_H = 1080
GRID_STEP = 12

# Bảng màu 7 phân hệ (độ tương phản cao cho màn chiếu)
PALETTE: dict[str, dict[str, str]] = {
    "tai_khoan": {"color": "#2563EB", "dark": "#1D4ED8", "bg": "#F0F6FF", "border": "#BFDBFE"},
    "du_an":     {"color": "#15803D", "dark": "#166534", "bg": "#EFFAF3", "border": "#BBF7D0"},
    "viec":      {"color": "#C2610C", "dark": "#9A3412", "bg": "#FFF7ED", "border": "#FED7AA"},
    "to_chuc":   {"color": "#7C3AED", "dark": "#6D28D9", "bg": "#F5F3FF", "border": "#DDD6FE"},
    "tai_lieu":  {"color": "#BE3B3B", "dark": "#991B1B", "bg": "#FEF2F2", "border": "#FECACA"},
    "tich_hop":  {"color": "#0E7490", "dark": "#155E75", "bg": "#ECFEFF", "border": "#A5F3FC"},
    "thong_bao": {"color": "#475569", "dark": "#334155", "bg": "#F8FAFC", "border": "#CBD5E1"},
    "ref":       {"color": "#64748B", "dark": "#475569", "bg": "#F8FAFC", "border": "#94A3B8"},
}


# ======================================================================================
# 1. A* ORTHOGONAL CORRIDOR ROUTER + CROW'S FOOT MARKER (DÙNG CHUNG CHO CẢ 5 SLIDE)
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


def crows_foot_marker_svg(px: float, py: float, side: str, card: str, cls: str, scale: float = 1.15) -> str:
    ux, uy = {"E": (1, 0), "W": (-1, 0), "S": (0, 1), "N": (0, -1)}[side]
    nx, ny = -uy, ux

    def pt(along: float, perp: float) -> tuple[float, float]:
        return px + ux * along * scale + nx * perp * scale, py + uy * along * scale + ny * perp * scale

    els = []
    if card == "1":
        for d in (5.0, 9.5):
            a, b = pt(d, -5.2), pt(d, 5.2)
            els.append(f'<line x1="{a[0]:.1f}" y1="{a[1]:.1f}" x2="{b[0]:.1f}" y2="{b[1]:.1f}" class="{cls}"/>')
    elif card == "01":
        a, b = pt(5.0, -5.2), pt(5.2, 5.2)
        els.append(f'<line x1="{a[0]:.1f}" y1="{a[1]:.1f}" x2="{b[0]:.1f}" y2="{b[1]:.1f}" class="{cls}"/>')
        c = pt(11.8, 0.0)
        els.append(f'<circle cx="{c[0]:.1f}" cy="{c[1]:.1f}" r="{3.4 * scale:.1f}" class="{cls} cf-circle"/>')
    elif card == "1n":
        p_join = pt(10.0, 0.0)
        p_t, p_b = pt(0.5, -5.5), pt(0.5, 5.5)
        els.append(f'<path d="M {p_t[0]:.1f} {p_t[1]:.1f} L {p_join[0]:.1f} {p_join[1]:.1f} L {p_b[0]:.1f} {p_b[1]:.1f}" class="{cls}" fill="none"/>')
        a, b = pt(12.8, -5.2), pt(12.8, 5.2)
        els.append(f'<line x1="{a[0]:.1f}" y1="{a[1]:.1f}" x2="{b[0]:.1f}" y2="{b[1]:.1f}" class="{cls}"/>')
    else:  # "0n"
        p_join = pt(9.8, 0.0)
        p_t, p_b = pt(0.5, -5.5), pt(0.5, 5.5)
        els.append(f'<path d="M {p_t[0]:.1f} {p_t[1]:.1f} L {p_join[0]:.1f} {p_join[1]:.1f} L {p_b[0]:.1f} {p_b[1]:.1f}" class="{cls}" fill="none"/>')
        c = pt(14.4, 0.0)
        els.append(f'<circle cx="{c[0]:.1f}" cy="{c[1]:.1f}" r="{3.4 * scale:.1f}" class="{cls} cf-circle"/>')
    return "\n    ".join(els)


def route_edges(
    tables: dict[str, dict[str, Any]],
    zones: list[dict[str, Any]],
    rels: list[tuple[str, str, str, str, str, str]],
    port_hints: dict[tuple[str, str], tuple[str | None, str | None]] | None = None,
) -> list[dict[str, Any]]:
    gw = SLIDE_W // GRID_STEP + 2
    gh = SLIDE_H // GRID_STEP + 2
    blocked = [[False] * gw for _ in range(gh)]

    # Chặn dải tiêu đề vùng + header/footer của slide
    for gy in range(0, int(92 // GRID_STEP)):
        blocked[gy] = [True] * gw
    for gy in range(int(1018 // GRID_STEP), gh):
        blocked[gy] = [True] * gw

    for z in zones:
        zx1 = max(1, int((z["x"] + 6) // GRID_STEP))
        zy1 = max(1, int((z["y"] + 2) // GRID_STEP))
        zx2 = min(gw - 2, int((z["x"] + min(z["w"] - 12, 430)) // GRID_STEP))
        zy2 = min(gh - 2, int((z["y"] + 34) // GRID_STEP))
        for gy in range(zy1, zy2 + 1):
            row = blocked[gy]
            for gx in range(zx1, zx2 + 1):
                row[gx] = True

    for t in tables.values():
        gx1 = max(1, int((t["x"] - 6) // GRID_STEP))
        gy1 = max(1, int((t["y"] - 6) // GRID_STEP))
        gx2 = min(gw - 2, int((t["x"] + t["w"] + 6) // GRID_STEP))
        gy2 = min(gh - 2, int((t["y"] + t["h"] + 6) // GRID_STEP))
        for gy in range(gy1, gy2 + 1):
            row = blocked[gy]
            for gx in range(gx1, gx2 + 1):
                row[gx] = True

    usage = [[0] * gw for _ in range(gh)]
    port_counts: dict[tuple[str, str], int] = {}
    hints = port_hints or {}

    def pick_port(src: dict[str, Any], dst: dict[str, Any], preferred: str | None = None) -> tuple[str, float, float, int, int]:
        dx = dst["cx"] - src["cx"]
        dy = dst["cy"] - src["cy"]
        if preferred:
            side = preferred
        elif abs(dx) >= abs(dy) * 0.85:
            side = "E" if dx >= 0 else "W"
        else:
            side = "S" if dy >= 0 else "N"

        idx = port_counts.get((src["name"], side), 0)
        port_counts[(src["name"], side)] = idx + 1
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
            px = max(src["x"] + 20, min(src["x"] + src["w"] - 20, src["cx"] + offset))
            py = src["y"] + src["h"]
            gx, gy = int(round(px / GRID_STEP)), min(gh - 2, int((py + 14) // GRID_STEP))
        else:
            px = max(src["x"] + 20, min(src["x"] + src["w"] - 20, src["cx"] + offset))
            py = src["y"]
            gx, gy = int(round(px / GRID_STEP)), max(1, int((py - 14) // GRID_STEP))

        gx = max(1, min(gw - 2, gx))
        gy = max(1, min(gh - 2, gy))
        ux, uy = {"E": (1, 0), "W": (-1, 0), "S": (0, 1), "N": (0, -1)}[side]
        for _ in range(5):
            if not blocked[gy][gx]:
                break
            gx = max(1, min(gw - 2, gx + ux))
            gy = max(1, min(gh - 2, gy + uy))
        return side, px, py, gx, gy

    def astar(sgx: int, sgy: int, egx: int, egy: int) -> list[tuple[int, int]]:
        dirs = ((1, 0), (-1, 0), (0, 1), (0, -1))
        pq: list[tuple[float, int, int, int]] = []
        g_cost: dict[tuple[int, int, int], float] = {}
        parent: dict[tuple[int, int, int], tuple[int, int, int] | None] = {}
        for di in range(4):
            st = (sgx, sgy, di)
            g_cost[st] = 0.0
            parent[st] = None
            heapq.heappush(pq, (abs(egx - sgx) + abs(egy - sgy), sgx, sgy, di))

        best_end: tuple[int, int, int] | None = None
        while pq:
            _, x, y, d = heapq.heappop(pq)
            if x == egx and y == egy:
                best_end = (x, y, d)
                break
            cur_g = g_cost[(x, y, d)]
            for nd, (dx, dy) in enumerate(dirs):
                nx, ny = x + dx, y + dy
                if not (1 <= nx < gw - 1 and 1 <= ny < gh - 1):
                    continue
                if blocked[ny][nx] and not (nx == egx and ny == egy):
                    continue
                step_cost = 1.0 + (2.8 if nd != d else 0.0) + usage[ny][nx] * 3.8
                ng = cur_g + step_cost
                nst = (nx, ny, nd)
                if ng < g_cost.get(nst, 1e18):
                    g_cost[nst] = ng
                    parent[nst] = (x, y, d)
                    heapq.heappush(pq, (ng + abs(egx - nx) + abs(egy - ny), nx, ny, nd))

        if best_end is None:
            print(f"    ! ASTAR FALLBACK: ({sgx},{sgy}) -> ({egx},{egy})")
            return [(sgx, sgy), (egx, sgy), (egx, egy)]
        path: list[tuple[int, int]] = []
        cur: tuple[int, int, int] | None = best_end
        while cur is not None:
            path.append((cur[0], cur[1]))
            cur = parent[cur]
        path.reverse()
        return path

    def simplify(pts: list[tuple[float, float]]) -> list[tuple[float, float]]:
        out = [pts[0]]
        for p in pts[1:]:
            if math.hypot(p[0] - out[-1][0], p[1] - out[-1][1]) >= 0.5:
                out.append(p)
        res = [out[0]]
        for i in range(1, len(out) - 1):
            a, b, c = res[-1], out[i], out[i + 1]
            if (abs(a[0] - b[0]) < 0.5 and abs(b[0] - c[0]) < 0.5) or (abs(a[1] - b[1]) < 0.5 and abs(b[1] - c[1]) < 0.5):
                continue
            res.append(b)
        if len(out) > 1:
            res.append(out[-1])
        return res

    # Route cạnh ngắn trước
    ordered = sorted(
        rels,
        key=lambda r: (
            0 if r[4] == "primary" else 1,
            abs(tables[r[0]]["cx"] - tables[r[1]]["cx"]) + abs(tables[r[0]]["cy"] - tables[r[1]]["cy"]),
        ),
    )

    routed: list[dict[str, Any]] = []
    for src_name, dst_name, card_src, card_dst, tier, label in ordered:
        src, dst = tables[src_name], tables[dst_name]
        if src_name == dst_name:
            # Tự tham chiếu gọn phía trên-phải của thẻ
            x1 = src["x"] + src["w"]
            y1 = src["y"] + 16
            x2 = src["x"] + src["w"] - 26
            y2 = src["y"]
            pts = [(x1, y1), (x1 + 26, y1), (x1 + 26, y2 - 22), (x2, y2 - 22), (x2, y2)]
            routed.append({
                "src": src_name, "dst": dst_name, "card_src": card_src, "card_dst": card_dst,
                "tier": tier, "label": label, "side_src": "E", "side_dst": "N", "pts": pts,
            })
            continue

        ps, pd = hints.get((src_name, dst_name), (None, None))
        side_s, sx, sy, sgx, sgy = pick_port(src, dst, ps)
        side_d, dx, dy, egx, egy = pick_port(dst, src, pd)

        grid_pts = astar(sgx, sgy, egx, egy)
        for gx, gy in grid_pts:
            usage[gy][gx] += 1

        pts: list[tuple[float, float]] = [(sx, sy)]
        first = (grid_pts[0][0] * GRID_STEP, grid_pts[0][1] * GRID_STEP)
        if side_s in ("E", "W"):
            pts.append((first[0], sy))
        else:
            pts.append((sx, first[1]))
        for gx, gy in grid_pts:
            pts.append((gx * GRID_STEP, gy * GRID_STEP))
        last = (grid_pts[-1][0] * GRID_STEP, grid_pts[-1][1] * GRID_STEP)
        if side_d in ("E", "W"):
            pts.append((last[0], dy))
        else:
            pts.append((dx, last[1]))
        pts.append((dx, dy))

        routed.append({
            "src": src_name, "dst": dst_name, "card_src": card_src, "card_dst": card_dst,
            "tier": tier, "label": label, "side_src": side_s, "side_dst": side_d, "pts": simplify(pts),
        })
    return routed


# ======================================================================================
# 2. SLIDE 00 — TỔNG QUAN 38 BẢNG / 7 PHÂN HỆ (ENTITY-ONLY, CHUẨN CHIẾU 16:9)
# ======================================================================================

def build_slide_00_overview() -> tuple[str, dict[str, Any]]:
    zones = [
        {"id": "tai_khoan", "label": "1. TÀI KHOẢN & LỊCH CÁ NHÂN (4)",       "x": 28,   "y": 98,  "w": 490, "h": 276},
        {"id": "tich_hop",  "label": "6. TÍCH HỢP LỊCH, HỌP AI & EMAIL (6)",   "x": 28,   "y": 402, "w": 490, "h": 608},
        {"id": "du_an",     "label": "2. DỰ ÁN, THÀNH VIÊN & TRẠNG THÁI (6)",  "x": 564,  "y": 98,  "w": 800, "h": 328},
        {"id": "viec",      "label": "3. CÔNG VIỆC, KHUNG GIỜ & CHI PHÍ (10)", "x": 564,  "y": 456, "w": 800, "h": 554},
        {"id": "to_chuc",   "label": "4. TỔ CHỨC VIỆC & MẪU (4)",              "x": 1410, "y": 98,  "w": 482, "h": 258},
        {"id": "tai_lieu",  "label": "5. TÀI LIỆU, PHIÊN BẢN & BÌNH LUẬN (4)", "x": 1410, "y": 384, "w": 482, "h": 296},
        {"id": "thong_bao", "label": "7. THÔNG BÁO, NHẮC NHỞ & LỊCH SỬ (4)",   "x": 1410, "y": 708, "w": 482, "h": 302},
    ]

    # (name, subtitle, zone, x, y, w, h, hub)
    nodes_spec = [
        # 1. Tài khoản (4)
        ("user_emails",          "Email phụ xác minh",        "tai_khoan", 44,   146, 190, 48, False),
        ("working_hours",        "Giờ làm theo thứ",          "tai_khoan", 44,   222, 190, 48, False),
        ("away_ranges",          "Lịch nghỉ Out of office",   "tai_khoan", 44,   298, 190, 48, False),
        ("users",                "Tài khoản & cài đặt",       "tai_khoan", 288,  210, 212, 62, True),

        # 6. Tích hợp (6)
        ("google_connections",   "Kết nối Google OAuth",      "tich_hop",  46,   464, 206, 50, False),
        ("calendar_sources",     "Nguồn lịch .ics / API",     "tich_hop",  46,   636, 206, 50, False),
        ("calendar_events",      "Sự kiện lịch đồng bộ",      "tich_hop",  46,   838, 206, 50, False),
        ("inbound_emails",       "Thư Email-to-Task",         "tich_hop",  294,  464, 206, 50, False),
        ("project_meetings",     "Lịch họp của dự án",        "tich_hop",  294,  636, 206, 50, False),
        ("meetings",             "Biên bản họp AI (Gemini)",  "tich_hop",  294,  838, 206, 50, False),

        # 2. Dự án (6)
        ("projects",             "Dự án & cấu hình chung",    "du_an",     592,  146, 224, 62, True),
        ("project_members",      "Thành viên & vai trò",      "du_an",     592,  250, 224, 50, False),
        ("project_invitations",  "Lời mời & link mời",        "du_an",     592,  346, 224, 50, False),
        ("status_updates",       "Bài cập nhật trạng thái",   "du_an",     872,  148, 212, 50, False),
        ("status_drafts",        "Bản nháp trạng thái",       "du_an",     1130, 148, 212, 50, False),
        ("messages",             "Trao đổi Messages dự án",   "du_an",     872,  326, 212, 50, False),

        # 3. Công việc, Khung giờ & Chi phí (10)
        ("task_dependencies",    "Phụ thuộc FS giữa việc",    "viec",      592,  512, 218, 48, False),
        ("task_collaborators",   "Người theo dõi việc",       "viec",      592,  624, 218, 48, False),
        ("timers",               "Đồng hồ bấm giờ",           "viec",      592,  736, 218, 48, False),
        ("time_blocks",          "Khối khung giờ Schedule",   "viec",      592,  864, 218, 48, False),
        ("tasks",                "Việc, mốc & việc con",      "viec",      864,  510, 222, 62, True),
        ("time_entries",         "Lần ghi giờ Actual time",   "viec",      864,  708, 222, 50, False),
        ("timesheet_rows",       "Dòng lưới Timesheet",       "viec",      864,  864, 222, 50, False),
        ("project_budgets",      "Ngân sách dự án (1:1)",     "viec",      1130, 512, 214, 50, False),
        ("project_rates",        "Đơn giá giờ theo người",    "viec",      1130, 668, 214, 50, False),
        ("timesheet_submissions","Nộp & duyệt tuần",          "viec",      1130, 864, 214, 50, False),

        # 4. Tổ chức việc & Mẫu (4)
        ("fields",               "Cột & trường tùy chỉnh",    "to_chuc",   1428, 148, 198, 50, False),
        ("views",                "Tab List/Board/Gantt/Cal",  "to_chuc",   1674, 148, 198, 50, False),
        ("project_templates",    "Mẫu dự án tự lưu",          "to_chuc",   1428, 268, 198, 50, False),
        ("field_templates",      "Mẫu thuộc tính tự lưu",     "to_chuc",   1674, 268, 198, 50, False),

        # 5. Tài liệu & Bình luận (4)
        ("pages",                "Trang tài liệu & biên bản", "tai_lieu",  1428, 438, 198, 50, False),
        ("page_versions",        "Lịch sử phiên bản Page",    "tai_lieu",  1674, 438, 198, 50, False),
        ("comments",             "Bình luận (XOR 3 nguồn)",   "tai_lieu",  1428, 586, 198, 50, False),
        ("attachments",          "Tệp & link (Morph)",        "tai_lieu",  1674, 586, 198, 50, False),

        # 7. Thông báo & Lịch sử (4)
        ("reminder_logs",        "Nhật ký nhắc hạn",          "thong_bao", 1428, 766, 198, 50, False),
        ("mention_logs",         "Nhật ký @mention",          "thong_bao", 1674, 766, 198, 50, False),
        ("inbox_notifications",  "Hộp thông báo Inbox",       "thong_bao", 1428, 916, 198, 50, False),
        ("audit_logs",           "Nhật ký thao tác & Undo",   "thong_bao", 1674, 916, 198, 50, False),
    ]

    tables = {}
    for name, sub, zone, x, y, w, h, hub in nodes_spec:
        tables[name] = {
            "name": name, "sub": sub, "zone": zone,
            "x": x, "y": y, "w": w, "h": h, "hub": hub,
            "cx": x + w / 2.0, "cy": y + h / 2.0,
        }

    # Quan hệ lõi (34 dây sạch, bỏ toàn bộ dây phụ creator_id / author_id về users)
    rels = [
        ("users", "user_emails", "1", "0n", "primary", "user_id"),
        ("users", "working_hours", "1", "0n", "primary", "user_id"),
        ("users", "away_ranges", "1", "0n", "primary", "user_id"),
        ("users", "project_members", "1", "0n", "primary", "user_id"),
        ("projects", "project_members", "1", "1n", "primary", "project_id"),
        ("projects", "project_invitations", "1", "0n", "primary", "project_id"),
        ("projects", "status_updates", "1", "0n", "primary", "project_id"),
        ("status_updates", "status_drafts", "01", "0n", "primary", "update_id"),
        ("projects", "messages", "1", "0n", "primary", "project_id"),

        ("projects", "tasks", "01", "0n", "primary", "project_id"),
        ("users", "tasks", "1", "0n", "primary", "assignee / creator"),
        ("tasks", "task_dependencies", "1", "0n", "primary", "dependency"),
        ("tasks", "task_collaborators", "1", "0n", "primary", "task_id"),
        ("tasks", "timers", "1", "0n", "primary", "task_id"),
        ("tasks", "time_blocks", "1", "0n", "primary", "task_id"),
        ("tasks", "time_entries", "01", "0n", "primary", "task_id"),
        ("tasks", "timesheet_rows", "01", "0n", "primary", "task_id"),
        ("projects", "project_budgets", "1", "01", "primary", "1:1"),
        ("projects", "project_rates", "1", "0n", "primary", "project_id"),
        ("timesheet_rows", "timesheet_submissions", "0n", "01", "secondary", "cùng tuần"),

        ("projects", "fields", "01", "0n", "primary", "project_id"),
        ("projects", "views", "01", "0n", "primary", "project_id"),
        ("projects", "pages", "01", "0n", "primary", "project_id"),
        ("pages", "page_versions", "1", "0n", "primary", "page_id"),
        ("pages", "comments", "01", "0n", "primary", "page_id"),
        ("messages", "comments", "01", "0n", "primary", "message_id"),
        ("tasks", "comments", "01", "0n", "primary", "task_id"),

        ("users", "google_connections", "1", "01", "primary", "1:1"),
        ("users", "calendar_sources", "1", "0n", "primary", "user_id"),
        ("calendar_sources", "calendar_events", "1", "0n", "primary", "source_id"),
        ("tasks", "calendar_events", "01", "01", "primary", "1:1"),
        ("calendar_events", "meetings", "01", "0n", "primary", "calendar_event_id"),
        ("tasks", "inbound_emails", "01", "0n", "primary", "task_id"),
        ("projects", "project_meetings", "1", "0n", "primary", "project_id"),
        ("projects", "meetings", "01", "0n", "primary", "project_id"),
        ("pages", "meetings", "01", "01", "primary", "page_id"),

        ("tasks", "reminder_logs", "1", "0n", "primary", "task_id"),
        ("tasks", "inbox_notifications", "01", "0n", "primary", "task_id"),
        ("projects", "audit_logs", "01", "0n", "primary", "project_id"),
    ]

    edges = route_edges(tables, zones, rels)

    out = [
        f'<svg xmlns="http://www.w3.org/2000/svg" width="{SLIDE_W}" height="{SLIDE_H}" viewBox="0 0 {SLIDE_W} {SLIDE_H}">',
        "<defs><style><![CDATA[",
        "  svg { background: #ffffff; font-family: 'Segoe UI', Arial, Helvetica, sans-serif; }",
        "  .sl-title { font-size: 25px; font-weight: 800; fill: #0f172a; letter-spacing: -0.2px; }",
        "  .sl-sub { font-size: 13.5px; fill: #475569; }",
        "  .sl-badge { font-size: 13px; font-weight: 700; fill: #1d4ed8; text-anchor: middle; dominant-baseline: central; }",
        "  .z-lbl { font-size: 13px; font-weight: 800; letter-spacing: 0.4px; }",
        "  .pill { filter: drop-shadow(0 2px 4px rgba(15,23,42,0.08)); }",
        "  .t-name { font-size: 13.8px; font-weight: 700; font-family: 'Consolas', 'Cascadia Code', monospace; fill: #0f172a; dominant-baseline: central; }",
        "  .t-sub { font-size: 11.2px; fill: #475569; dominant-baseline: central; }",
        "  .t-name-hub { font-size: 15.5px; font-weight: 800; font-family: 'Consolas', 'Cascadia Code', monospace; fill: #ffffff; dominant-baseline: central; }",
        "  .t-sub-hub { font-size: 11.8px; fill: #e2e8f0; dominant-baseline: central; }",
        "  .hub-tag { font-size: 9.5px; font-weight: 800; fill: #ffffff; text-anchor: middle; dominant-baseline: central; }",
        "  .edge-pri { stroke: #334155; stroke-width: 1.55; fill: none; stroke-linecap: round; stroke-linejoin: round; }",
        "  .edge-sec { stroke: #94a3b8; stroke-width: 1.3; stroke-dasharray: 5 3; fill: none; stroke-linecap: round; stroke-linejoin: round; }",
        "  .cf-circle { fill: #ffffff; }",
        "  .ft-title { font-size: 12.5px; font-weight: 700; fill: #0f172a; dominant-baseline: central; }",
        "  .ft-txt { font-size: 12px; fill: #334155; dominant-baseline: central; }",
        "]]></style></defs>",
        f'<rect x="0" y="0" width="{SLIDE_W}" height="{SLIDE_H}" fill="#ffffff"/>',
        '<text x="28" y="38" class="sl-title">KIẾN TRÚC CƠ SỞ DỮ LIỆU KAIRO — TỔNG QUAN 38 BẢNG NGHIỆP VỤ</text>',
        '<text x="28" y="64" class="sl-sub">Chia 7 phân hệ xoay quanh 3 bảng trục lõi (users · projects · tasks) · Ẩn cột chi tiết và khóa ngoại phụ về users để trực quan khi trình chiếu</text>',
        '<rect x="1672" y="20" width="220" height="36" rx="18" fill="#EFF6FF" stroke="#93C5FD" stroke-width="1.3"/>',
        '<text x="1782" y="38" class="sl-badge">38 BẢNG · MYSQL 8.0</text>',
        f'<line x1="28" y1="80" x2="{SLIDE_W - 28}" y2="80" stroke="#e2e8f0" stroke-width="1.4"/>',
    ]

    # Zones
    for z in zones:
        p = PALETTE[z["id"]]
        out.append(f'<rect x="{z["x"]}" y="{z["y"]}" width="{z["w"]}" height="{z["h"]}" rx="12" fill="{p["bg"]}" stroke="{p["border"]}" stroke-width="1.5"/>')
        out.append(f'<text x="{z["x"] + 16}" y="{z["y"] + 24}" class="z-lbl" fill="{p["dark"]}">{xml_escape(z["label"])}</text>')

    # Edges
    for tier_pass in ("secondary", "primary"):
        for e in edges:
            if e["tier"] != tier_pass:
                continue
            cls = "edge-pri" if e["tier"] == "primary" else "edge-sec"
            d = rounded_path(e["pts"], r=7.0)
            m1 = crows_foot_marker_svg(e["pts"][0][0], e["pts"][0][1], e["side_src"], e["card_src"], cls, scale=1.05)
            m2 = crows_foot_marker_svg(e["pts"][-1][0], e["pts"][-1][1], e["side_dst"], e["card_dst"], cls, scale=1.05)
            out.append(f'<g><path d="{d}" class="{cls}"/>{m1}{m2}</g>')

    # Table Pills
    for t in tables.values():
        p = PALETTE[t["zone"]]
        x, y, w, h = t["x"], t["y"], t["w"], t["h"]
        out.append('<g class="pill">')
        if t["hub"]:
            out.append(f'  <rect x="{x}" y="{y}" width="{w}" height="{h}" rx="10" fill="{p["dark"]}" stroke="#0f172a" stroke-width="2"/>')
            out.append(f'  <text x="{x + 14}" y="{y + 21}" class="t-name-hub">{xml_escape(t["name"])}</text>')
            out.append(f'  <text x="{x + 14}" y="{y + 43}" class="t-sub-hub">{xml_escape(t["sub"])}</text>')
            out.append(f'  <rect x="{x + w - 50}" y="{y + 10}" width="38" height="18" rx="9" fill="rgba(255,255,255,0.22)"/>')
            out.append(f'  <text x="{x + w - 31}" y="{y + 19}" class="hub-tag">LÕI</text>')
        else:
            out.append(f'  <rect x="{x}" y="{y}" width="{w}" height="{h}" rx="8" fill="#ffffff" stroke="{p["color"]}" stroke-width="1.6"/>')
            out.append(f'  <rect x="{x}" y="{y}" width="6" height="{h}" rx="3" fill="{p["color"]}"/>')
            out.append(f'  <text x="{x + 14}" y="{y + 16}" class="t-name">{xml_escape(t["name"])}</text>')
            out.append(f'  <text x="{x + 14}" y="{y + 35}" class="t-sub">{xml_escape(t["sub"])}</text>')
        out.append("</g>")

    # Footer bar
    out.append('<g transform="translate(28, 1026)">')
    out.append(f'  <rect x="0" y="0" width="{SLIDE_W - 56}" height="38" rx="8" fill="#f8fafc" stroke="#cbd5e1" stroke-width="1.2"/>')
    out.append('  <text x="16" y="19" class="ft-title">CHÚ GIẢI:</text>')
    legend_cards = [(108, "1", "1..1"), (196, "01", "0..1"), (286, "1n", "1..n"), (376, "0n", "0..n")]
    for ix, code, lbl in legend_cards:
        out.append(f'  <line x1="{ix}" y1="19" x2="{ix + 30}" y2="19" class="edge-pri"/>')
        out.append("  " + crows_foot_marker_svg(ix, 19, "E", code, "edge-pri", scale=1.0))
        out.append(f'  <text x="{ix + 38}" y="19" class="ft-txt">{lbl}</text>')
    out.append(
        '  <text x="475" y="19" class="ft-txt">'
        'Thẻ nền đậm [LÕI]: 3 bảng trung tâm   ·   Khóa ngoại phụ tới users (creator/author/reviewer) &amp; mẫu tự lưu (project/field_templates) xem chi tiết ở 4 slide phân hệ   ·   Morph: attachments, mention_logs, audit_logs'
        '</text>'
    )
    out.append("</g></svg>")

    return "\n".join(out), {"tables": len(tables), "edges": len(edges), "overlaps": count_overlaps(tables)}


# ======================================================================================
# 3. RENDER CHUNG CHO 4 SLIDE PHÂN HỆ CHI TIẾT (CROW'S FOOT 16:9 CHỮ TO)
# ======================================================================================

def count_overlaps(tables: dict[str, dict[str, Any]]) -> int:
    tlist = list(tables.values())
    ov = 0
    for i in range(len(tlist)):
        for j in range(i + 1, len(tlist)):
            a, b = tlist[i], tlist[j]
            if a["x"] < b["x"] + b["w"] + 6 and a["x"] + a["w"] + 6 > b["x"] and a["y"] < b["y"] + b["h"] + 6 and a["y"] + a["h"] + 6 > b["y"]:
                print(f"    ! OVERLAP: {a['name']} <-> {b['name']}")
                ov += 1
    return ov


def render_detail_slide(spec: dict[str, Any]) -> tuple[str, dict[str, Any]]:
    header_h = spec.get("header_h", 32)
    row_h = spec.get("row_h", 22)
    extra_h = spec.get("extra_h", 20)
    col_font = spec.get("col_font", 12.6)
    name_font = spec.get("name_font", 14.5)

    tables: dict[str, dict[str, Any]] = {}
    for ts in spec["tables"]:
        h = header_h + len(ts["cols"]) * row_h + (extra_h if ts.get("extra", 0) > 0 else 5) + 5
        tables[ts["name"]] = {
            **ts,
            "h": h,
            "cx": ts["x"] + ts["w"] / 2.0,
            "cy": ts["y"] + h / 2.0,
        }

    zones = spec["zones"]
    edges = route_edges(tables, zones, spec["rels"], spec.get("port_hints"))

    out = [
        f'<svg xmlns="http://www.w3.org/2000/svg" width="{SLIDE_W}" height="{SLIDE_H}" viewBox="0 0 {SLIDE_W} {SLIDE_H}">',
        "<defs><style><![CDATA[",
        "  svg { background: #ffffff; font-family: 'Segoe UI', Arial, Helvetica, sans-serif; }",
        "  .sl-title { font-size: 24px; font-weight: 800; fill: #0f172a; letter-spacing: -0.2px; }",
        "  .sl-sub { font-size: 13.5px; fill: #475569; }",
        "  .sl-badge { font-size: 13px; font-weight: 700; fill: #1e293b; text-anchor: middle; dominant-baseline: central; }",
        "  .z-lbl { font-size: 13px; font-weight: 800; letter-spacing: 0.4px; }",
        "  .tbl-card { filter: drop-shadow(0 2px 5px rgba(15,23,42,0.08)); }",
        "  .tbl-body { fill: #ffffff; stroke-width: 1.7; }",
        "  .tbl-body-hub { fill: #ffffff; stroke-width: 2.5; }",
        "  .tbl-body-ref { fill: #f8fafc; stroke-width: 1.6; stroke-dasharray: 6 3; }",
        f"  .tbl-name {{ font-size: {name_font}px; font-weight: 700; fill: #ffffff; dominant-baseline: central; font-family: 'Consolas', 'Cascadia Code', monospace; }}",
        "  .tbl-ref-tag { font-size: 9.5px; font-weight: 700; fill: #ffffff; text-anchor: end; dominant-baseline: central; opacity: 0.92; }",
        f"  .col-name {{ font-size: {col_font}px; fill: #1e293b; font-family: 'Consolas', 'Cascadia Code', monospace; dominant-baseline: central; }}",
        "  .col-pk { font-weight: 700; fill: #0f172a; }",
        "  .col-extra { font-size: 11px; font-style: italic; fill: #64748b; dominant-baseline: central; }",
        "  .badge-txt { font-size: 9.5px; font-weight: 800; text-anchor: middle; dominant-baseline: central; }",
        "  .edge-pri { stroke: #334155; stroke-width: 1.65; fill: none; stroke-linecap: round; stroke-linejoin: round; }",
        "  .edge-sec { stroke: #94a3b8; stroke-width: 1.25; stroke-dasharray: 5 3; fill: none; stroke-linecap: round; stroke-linejoin: round; opacity: 0.82; }",
        "  .cf-circle { fill: #ffffff; }",
        "  .ft-title { font-size: 12.5px; font-weight: 700; fill: #0f172a; dominant-baseline: central; }",
        "  .ft-txt { font-size: 12px; fill: #334155; dominant-baseline: central; }",
        "]]></style></defs>",
        f'<rect x="0" y="0" width="{SLIDE_W}" height="{SLIDE_H}" fill="#ffffff"/>',
        f'<text x="28" y="38" class="sl-title">{xml_escape(spec["title"])}</text>',
        f'<text x="28" y="64" class="sl-sub">{xml_escape(spec["subtitle"])}</text>',
        f'<rect x="1650" y="20" width="242" height="36" rx="18" fill="#F1F5F9" stroke="#CBD5E1" stroke-width="1.3"/>',
        f'<text x="1771" y="38" class="sl-badge">{xml_escape(spec["badge"])}</text>',
        f'<line x1="28" y1="80" x2="{SLIDE_W - 28}" y2="80" stroke="#e2e8f0" stroke-width="1.4"/>',
    ]

    # Zones
    for z in zones:
        p = PALETTE[z["palette"]]
        out.append(f'<rect x="{z["x"]}" y="{z["y"]}" width="{z["w"]}" height="{z["h"]}" rx="12" fill="{p["bg"]}" stroke="{p["border"]}" stroke-width="1.5"/>')
        out.append(f'<text x="{z["x"] + 16}" y="{z["y"] + 24}" class="z-lbl" fill="{p["dark"]}">{xml_escape(z["label"])}</text>')

    # Edges
    for tier_pass in ("secondary", "primary"):
        for e in edges:
            if e["tier"] != tier_pass:
                continue
            cls = "edge-pri" if e["tier"] == "primary" else "edge-sec"
            d = rounded_path(e["pts"], r=7.0)
            m1 = crows_foot_marker_svg(e["pts"][0][0], e["pts"][0][1], e["side_src"], e["card_src"], cls, scale=1.12)
            m2 = crows_foot_marker_svg(e["pts"][-1][0], e["pts"][-1][1], e["side_dst"], e["card_dst"], cls, scale=1.12)
            out.append(f'<g><path d="{d}" class="{cls}"/>{m1}{m2}</g>')

    # Tables
    for t in tables.values():
        is_ref = bool(t.get("ref"))
        p = PALETTE["ref"] if is_ref else PALETTE[t["palette"]]
        x, y, w, h = t["x"], t["y"], t["w"], t["h"]
        bcls = "tbl-body-ref" if is_ref else ("tbl-body-hub" if t.get("hub") else "tbl-body")
        out.append('<g class="tbl-card">')
        out.append(f'  <rect x="{x}" y="{y}" width="{w}" height="{h}" rx="8" class="{bcls}" stroke="{p["color"]}"/>')
        out.append(
            f'  <path d="M {x} {y + 8} Q {x} {y} {x + 8} {y} L {x + w - 8} {y} Q {x + w} {y} {x + w} {y + 8} '
            f'L {x + w} {y + header_h} L {x} {y + header_h} Z" fill="{p["color"]}"/>'
        )
        out.append(f'  <text x="{x + 12}" y="{y + header_h / 2:.1f}" class="tbl-name">{xml_escape(t["name"])}</text>')
        if is_ref:
            out.append(f'  <text x="{x + w - 10}" y="{y + header_h / 2:.1f}" class="tbl-ref-tag">THAM CHIẾU</text>')

        cy = y + header_h + row_h / 2.0 + 3
        for idx, (cname, tag) in enumerate(t["cols"]):
            if idx > 0:
                ly = y + header_h + idx * row_h + 3
                out.append(f'  <line x1="{x + 1}" y1="{ly}" x2="{x + w - 1}" y2="{ly}" stroke="#e2e8f0" stroke-width="1"/>')
            tx = x + 12
            if tag == "PK":
                out.append(f'  <rect x="{x + 9}" y="{cy - 7.5:.1f}" width="24" height="15" rx="3" fill="#FEF3C7" stroke="#D97706" stroke-width="0.9"/>')
                out.append(f'  <text x="{x + 21}" y="{cy:.1f}" class="badge-txt" fill="#B45309">PK</text>')
                tx = x + 40
            elif tag == "PF":
                out.append(f'  <rect x="{x + 9}" y="{cy - 7.5:.1f}" width="35" height="15" rx="3" fill="#FEF3C7" stroke="#2563EB" stroke-width="0.9"/>')
                out.append(f'  <text x="{x + 26.5}" y="{cy:.1f}" class="badge-txt" fill="#1D4ED8">PK,FK</text>')
                tx = x + 51
            elif tag == "FK":
                out.append(f'  <rect x="{x + 9}" y="{cy - 7.5:.1f}" width="24" height="15" rx="3" fill="#DBEAFE" stroke="#3B82F6" stroke-width="0.9"/>')
                out.append(f'  <text x="{x + 21}" y="{cy:.1f}" class="badge-txt" fill="#1D4ED8">FK</text>')
                tx = x + 40
            elif tag == "UK":
                out.append(f'  <rect x="{x + 9}" y="{cy - 7.5:.1f}" width="24" height="15" rx="3" fill="#EDE9FE" stroke="#7C3AED" stroke-width="0.9"/>')
                out.append(f'  <text x="{x + 21}" y="{cy:.1f}" class="badge-txt" fill="#6D28D9">UK</text>')
                tx = x + 40
            ccls = "col-name col-pk" if tag in ("PK", "PF") else "col-name"
            out.append(f'  <text x="{tx}" y="{cy:.1f}" class="{ccls}">{xml_escape(cname)}</text>')
            cy += row_h

        if t.get("extra", 0) > 0:
            out.append(f'  <text x="{x + 12}" y="{cy:.1f}" class="col-extra">+ {t["extra"]} cột chi tiết / cấu hình khác</text>')
        out.append("</g>")

    # Footer bar
    out.append('<g transform="translate(28, 1026)">')
    out.append(f'  <rect x="0" y="0" width="{SLIDE_W - 56}" height="38" rx="8" fill="#f8fafc" stroke="#cbd5e1" stroke-width="1.2"/>')
    out.append('  <text x="16" y="19" class="ft-title">CHÚ GIẢI:</text>')
    legend_cards = [(108, "1", "1..1"), (196, "01", "0..1"), (286, "1n", "1..n"), (376, "0n", "0..n")]
    for ix, code, lbl in legend_cards:
        out.append(f'  <line x1="{ix}" y1="19" x2="{ix + 30}" y2="19" class="edge-pri"/>')
        out.append("  " + crows_foot_marker_svg(ix, 19, "E", code, "edge-pri", scale=1.0))
        out.append(f'  <text x="{ix + 38}" y="19" class="ft-txt">{lbl}</text>')
    out.append(f'  <text x="475" y="19" class="ft-txt">{xml_escape(spec["footer_note"])}</text>')
    out.append("</g></svg>")

    ov = count_overlaps(tables)
    # Kiểm tra lọt khung zone
    for t in tables.values():
        if t.get("zone_id"):
            z = next(zz for zz in zones if zz["id"] == t["zone_id"])
            if not (t["x"] >= z["x"] + 6 and t["x"] + t["w"] <= z["x"] + z["w"] - 6 and t["y"] >= z["y"] + 28 and t["y"] + t["h"] <= z["y"] + z["h"] - 6):
                print(f"    ! OUT OF ZONE ({spec['filename']}): {t['name']} bot={t['y']+t['h']} vs z_bot={z['y']+z['h']}")
    return "\n".join(out), {"tables": len(tables), "edges": len(edges), "overlaps": ov}


# ======================================================================================
# 4. ĐẶC TẢ 4 SLIDE PHÂN HỆ CHI TIẾT (PHÂN HOẠCH ĐÚNG 13 + 10 + 5 + 10 = 38 BẢNG)
# ======================================================================================

DETAIL_SLIDES: list[dict[str, Any]] = [
    # --- SLIDE 01: Tài khoản, Dự án, Thành viên & Tổ chức việc (13 bảng) ---
    {
        "filename": "kairo-erd-trinh-chieu-01-du-an-to-chuc",
        "title": "ERD KAIRO (1/4) — TÀI KHOẢN, DỰ ÁN, THÀNH VIÊN & TỔ CHỨC VIỆC",
        "subtitle": "13 bảng thuộc nhóm Tài khoản (4), Dự án & Trạng thái (5), Tổ chức việc & Mẫu tự lưu (4) · Chuẩn Crow's Foot 16:9",
        "badge": "PHÂN HỆ 1/4 · 13 BẢNG",
        "footer_note": "Ghi chú: Chủ dự án duy nhất bảo đảm bằng cột sinh owner_flag (UNIQUE) · [XOR] fields, views thuộc đúng 1 trong users | projects",
        "zones": [
            {"id": "z_tk", "palette": "tai_khoan", "label": "TÀI KHOẢN & LỊCH CÁ NHÂN (4)",      "x": 28,   "y": 98,  "w": 556, "h": 912},
            {"id": "z_da", "palette": "du_an",     "label": "DỰ ÁN, THÀNH VIÊN & TRẠNG THÁI (5)", "x": 620,  "y": 98,  "w": 686, "h": 912},
            {"id": "z_tc", "palette": "to_chuc",   "label": "TỔ CHỨC VIỆC & MẪU TỰ LƯU (4)",     "x": 1342, "y": 98,  "w": 550, "h": 912},
        ],
        "tables": [
            # Tài khoản (4)
            {"name": "users", "palette": "tai_khoan", "zone_id": "z_tk", "hub": True, "x": 318, "y": 148, "w": 244, "cols": [
                ("id", "PK"), ("timesheet_reviewer_id", "FK"), ("name", ""), ("email", "UK"),
                ("role / is_locked", ""), ("timezone", ""), ("lunch_from / lunch_to", ""), ("inbox_token", "UK"),
            ], "extra": 42},
            {"name": "user_emails", "palette": "tai_khoan", "zone_id": "z_tk", "x": 48, "y": 148, "w": 222, "cols": [
                ("id", "PK"), ("user_id", "FK"), ("email", "UK"), ("verified_at", ""),
            ], "extra": 2},
            {"name": "working_hours", "palette": "tai_khoan", "zone_id": "z_tk", "x": 48, "y": 388, "w": 222, "cols": [
                ("id", "PK"), ("user_id", "FK"), ("weekday", ""), ("start_time / end_time", ""),
            ], "extra": 0},
            {"name": "away_ranges", "palette": "tai_khoan", "zone_id": "z_tk", "x": 48, "y": 608, "w": 222, "cols": [
                ("id", "PK"), ("user_id", "FK"), ("start_date", ""), ("end_date", ""),
            ], "extra": 2},

            # Dự án (5)
            {"name": "projects", "palette": "du_an", "zone_id": "z_da", "hub": True, "x": 650, "y": 148, "w": 260, "cols": [
                ("id", "PK"), ("name", ""), ("status / color", ""), ("due_date", ""),
                ("work_days", ""), ("dependency_shift", ""), ("time_tracking", ""),
            ], "extra": 7},
            {"name": "project_members", "palette": "du_an", "zone_id": "z_da", "x": 650, "y": 446, "w": 260, "cols": [
                ("id", "PK"), ("project_id", "FK"), ("user_id", "FK"), ("role / owner_flag", ""),
                ("starred", ""),
            ], "extra": 2},
            {"name": "project_invitations", "palette": "du_an", "zone_id": "z_da", "x": 650, "y": 706, "w": 260, "cols": [
                ("id", "PK"), ("project_id", "FK"), ("invited_by", "FK"), ("email / role", ""),
                ("token", "UK"), ("expires_at", ""),
            ], "extra": 2},
            {"name": "status_updates", "palette": "du_an", "zone_id": "z_da", "x": 1004, "y": 148, "w": 276, "cols": [
                ("id", "PK"), ("project_id", "FK"), ("author_id", "FK"), ("status / title", ""),
                ("body / highlights", ""),
            ], "extra": 5},
            {"name": "status_drafts", "palette": "du_an", "zone_id": "z_da", "x": 1004, "y": 510, "w": 276, "cols": [
                ("id", "PK"), ("project_id", "FK"), ("author_id", "FK"), ("update_id", "FK"),
                ("status / title", ""), ("collaborators", ""),
            ], "extra": 6},

            # Tổ chức việc & Mẫu (4)
            {"name": "fields", "palette": "to_chuc", "zone_id": "z_tc", "x": 1372, "y": 148, "w": 244, "cols": [
                ("id", "PK"), ("user_id", "FK"), ("project_id", "FK"), ("name / type", ""),
                ("options / format", ""), ("system_key / edit_access", ""),
            ], "extra": 2},
            {"name": "views", "palette": "to_chuc", "zone_id": "z_tc", "x": 1372, "y": 476, "w": 244, "cols": [
                ("id", "PK"), ("user_id", "FK"), ("project_id", "FK"), ("name / type", ""),
                ("config / is_default", ""),
            ], "extra": 1},
            {"name": "project_templates", "palette": "to_chuc", "zone_id": "z_tc", "x": 1660, "y": 246, "w": 212, "cols": [
                ("id", "PK"), ("user_id", "FK"), ("name", ""), ("content / used_at", ""),
            ], "extra": 2},
            {"name": "field_templates", "palette": "to_chuc", "zone_id": "z_tc", "x": 1660, "y": 560, "w": 212, "cols": [
                ("id", "PK"), ("user_id", "FK"), ("name / type", ""), ("options / format", ""),
            ], "extra": 2},
        ],
        "rels": [
            ("users", "user_emails", "1", "0n", "primary", "user_id"),
            ("users", "working_hours", "1", "0n", "primary", "user_id"),
            ("users", "away_ranges", "1", "0n", "primary", "user_id"),
            ("users", "users", "01", "0n", "primary", "timesheet_reviewer_id"),

            ("users", "project_members", "1", "0n", "primary", "user_id"),
            ("projects", "project_members", "1", "1n", "primary", "project_id"),
            ("projects", "project_invitations", "1", "0n", "primary", "project_id"),
            ("users", "project_invitations", "1", "0n", "secondary", "invited_by"),

            ("projects", "status_updates", "1", "0n", "primary", "project_id"),
            ("users", "status_updates", "1", "0n", "secondary", "author_id"),
            ("projects", "status_drafts", "1", "0n", "primary", "project_id"),
            ("status_updates", "status_drafts", "01", "0n", "primary", "update_id"),
            ("users", "status_drafts", "1", "0n", "secondary", "author_id"),

            ("projects", "fields", "01", "0n", "primary", "project_id"),
            ("users", "fields", "01", "0n", "secondary", "user_id"),
            ("projects", "views", "01", "0n", "primary", "project_id"),
            ("users", "views", "01", "0n", "secondary", "user_id"),
            ("users", "project_templates", "1", "0n", "secondary", "user_id"),
            ("users", "field_templates", "1", "0n", "secondary", "user_id"),
        ],
    },

    # --- SLIDE 02: Công việc, Kế hoạch khung giờ & Thời gian / Chi phí (10 bảng + 2 ref) ---
    {
        "filename": "kairo-erd-trinh-chieu-02-cong-viec-chi-phi",
        "title": "ERD KAIRO (2/4) — CÔNG VIỆC, KẾ HOẠCH KHUNG GIỜ & THỜI GIAN / CHI PHÍ",
        "subtitle": "10 bảng nghiệp vụ lõi + 2 bảng tham chiếu (users, projects) · Nổi bật: phụ thuộc FS, time-blocking, budget, đơn giá & duyệt timesheet",
        "badge": "PHÂN HỆ 2/4 · 10 BẢNG",
        "footer_note": "Ghi chú: Thẻ viền nét đứt là bảng tham chiếu từ Phân hệ 1 · tasks hỗ trợ việc con 1 cấp (parent_id) và phụ thuộc FS không vòng (task_dependencies)",
        "zones": [
            {"id": "z_viec", "palette": "viec", "label": "CÔNG VIỆC, PHỤ THUỘC & KẾ HOẠCH KHUNG GIỜ (4)", "x": 28,  "y": 98,  "w": 844, "h": 912},
            {"id": "z_cp",   "palette": "du_an","label": "THỜI GIAN, CHI PHÍ & TIMESHEET TUẦN (6)",       "x": 912, "y": 98,  "w": 980, "h": 912},
        ],
        "tables": [
            # Reference hubs (đặt trong khoảng trống trên cùng hai bên cho dây ngắn, không cắt chéo!)
            {"name": "users", "palette": "tai_khoan", "zone_id": "z_viec", "ref": True, "x": 54, "y": 146, "w": 244, "cols": [
                ("id", "PK"), ("name / email", ""), ("timezone / lunch", ""),
            ], "extra": 0},
            {"name": "projects", "palette": "du_an", "zone_id": "z_cp", "ref": True, "x": 1598, "y": 146, "w": 266, "cols": [
                ("id", "PK"), ("name", ""), ("work_days / time_tracking", ""),
            ], "extra": 0},

            # Công việc & Khung giờ (4)
            {"name": "tasks", "palette": "viec", "zone_id": "z_viec", "hub": True, "x": 506, "y": 146, "w": 334, "cols": [
                ("id", "PK"), ("project_id", "FK"), ("parent_id", "FK"),
                ("creator_id / assignee_id", "FK"), ("assigned_by", "FK"),
                ("title / status", ""), ("start_date / due_at", ""),
                ("estimate_minutes / planned_on", ""), ("is_milestone / repeat", ""),
                ("source / field_values", ""),
            ], "extra": 11},
            {"name": "task_dependencies", "palette": "viec", "zone_id": "z_viec", "x": 54, "y": 392, "w": 258, "cols": [
                ("task_id", "PF"), ("blocked_by_id", "PF"),
            ], "extra": 0},
            {"name": "task_collaborators", "palette": "viec", "zone_id": "z_viec", "x": 54, "y": 546, "w": 258, "cols": [
                ("task_id", "PF"), ("user_id", "PF"), ("created_at", ""),
            ], "extra": 0},
            {"name": "time_blocks", "palette": "viec", "zone_id": "z_viec", "x": 54, "y": 744, "w": 274, "cols": [
                ("id", "PK"), ("task_id", "FK"), ("user_id", "FK"), ("start_at / end_at", ""),
            ], "extra": 0},

            # Thời gian, Chi phí & Timesheet (6)
            {"name": "timers", "palette": "viec", "zone_id": "z_cp", "x": 944, "y": 146, "w": 250, "cols": [
                ("user_id", "PF"), ("task_id", "FK"), ("started_at", ""),
            ], "extra": 0},
            {"name": "time_entries", "palette": "viec", "zone_id": "z_cp", "x": 944, "y": 384, "w": 284, "cols": [
                ("id", "PK"), ("task_id", "FK"), ("project_id", "FK"), ("user_id", "FK"),
                ("minutes / spent_on", ""), ("billable / general", ""),
            ], "extra": 3},
            {"name": "timesheet_rows", "palette": "viec", "zone_id": "z_cp", "x": 944, "y": 712, "w": 284, "cols": [
                ("id", "PK"), ("user_id", "FK"), ("project_id", "FK"), ("task_id", "FK"),
                ("week / removed", ""),
            ], "extra": 0},
            {"name": "project_budgets", "palette": "du_an", "zone_id": "z_cp", "x": 1574, "y": 362, "w": 290, "cols": [
                ("project_id", "PF"), ("enabled / kind", ""), ("amount / minutes", ""),
                ("currency / entries", ""), ("alert_percent / alerted", ""),
            ], "extra": 2},
            {"name": "project_rates", "palette": "du_an", "zone_id": "z_cp", "x": 1300, "y": 548, "w": 244, "cols": [
                ("id", "PK"), ("project_id", "FK"), ("user_id", "FK"), ("rate", ""),
            ], "extra": 2},
            {"name": "timesheet_submissions", "palette": "viec", "zone_id": "z_cp", "x": 1554, "y": 726, "w": 310, "cols": [
                ("id", "PK"), ("user_id", "FK"), ("submitted_by", "FK"), ("reviewed_by", "FK"),
                ("week / status", ""), ("submitted_at / reviewed_at", ""),
            ], "extra": 2},
        ],
        "rels": [
            ("users", "tasks", "1", "0n", "primary", "creator / assignee / assigned_by"),
            ("projects", "tasks", "01", "0n", "primary", "project_id"),
            ("tasks", "tasks", "01", "0n", "primary", "parent_id"),
            ("tasks", "task_dependencies", "1", "0n", "primary", "task_id / blocked_by_id"),
            ("tasks", "task_collaborators", "1", "0n", "primary", "task_id"),
            ("users", "task_collaborators", "1", "0n", "secondary", "user_id"),
            ("tasks", "time_blocks", "1", "0n", "primary", "task_id"),
            ("users", "time_blocks", "1", "0n", "secondary", "user_id"),

            ("tasks", "timers", "1", "0n", "primary", "task_id"),
            ("users", "timers", "1", "01", "primary", "user_id (1:1)"),
            ("tasks", "time_entries", "01", "0n", "primary", "task_id"),
            ("projects", "time_entries", "01", "0n", "primary", "project_id"),
            ("users", "time_entries", "1", "0n", "secondary", "user_id"),
            ("projects", "project_budgets", "1", "01", "primary", "project_id (1:1)"),
            ("projects", "project_rates", "1", "0n", "primary", "project_id"),
            ("users", "project_rates", "1", "0n", "secondary", "user_id"),
            ("tasks", "timesheet_rows", "01", "0n", "primary", "task_id"),
            ("projects", "timesheet_rows", "01", "0n", "primary", "project_id"),
            ("users", "timesheet_rows", "1", "0n", "secondary", "user_id"),
            ("users", "timesheet_submissions", "1", "0n", "secondary", "user / submitted / reviewed"),
        ],
    },

    # --- SLIDE 03: Tài liệu, Phiên bản & Trao đổi (5 bảng chính + 3 ref) ---
    {
        "filename": "kairo-erd-trinh-chieu-03-tai-lieu-trao-doi",
        "title": "ERD KAIRO (3/4) — TÀI LIỆU, LỊCH SỬ PHIÊN BẢN & TRAO ĐỔI",
        "subtitle": "5 bảng nghiệp vụ (gồm page_versions chuẩn Asana 2026-12-05) + 3 bảng tham chiếu (users, projects, tasks) · Chữ lớn tối đa cho trình chiếu",
        "badge": "PHÂN HỆ 3/4 · 5 BẢNG",
        "footer_note": "[XOR] pages thuộc users hoặc projects; comments gắn đúng 1 trong tasks | messages | pages · [Morph] attachments gắn task | page | project | user",
        "header_h": 36,
        "row_h": 26,
        "extra_h": 22,
        "col_font": 13.8,
        "name_font": 16.0,
        "zones": [
            {"id": "z_ref", "palette": "thong_bao", "label": "BẢNG THAM CHIẾU TỪ PHÂN HỆ LÕI (3)", "x": 28,   "y": 98,  "w": 388, "h": 912},
            {"id": "z_tl",  "palette": "tai_lieu",  "label": "TÀI LIỆU, PHIÊN BẢN & ĐÍNH KÈM (3)",  "x": 462,  "y": 98,  "w": 774, "h": 912},
            {"id": "z_td",  "palette": "du_an",     "label": "TRAO ĐỔI & BÌNH LUẬN (2)",            "x": 1282, "y": 98,  "w": 610, "h": 912},
        ],
        "tables": [
            # Reference hubs (3)
            {"name": "users", "palette": "tai_khoan", "zone_id": "z_ref", "ref": True, "x": 58, "y": 170, "w": 324, "cols": [
                ("id", "PK"), ("name / email", ""), ("doc_categories (JSON)", ""),
            ], "extra": 0},
            {"name": "projects", "palette": "du_an", "zone_id": "z_ref", "ref": True, "x": 58, "y": 466, "w": 324, "cols": [
                ("id", "PK"), ("name", ""), ("doc_categories (JSON)", ""),
            ], "extra": 0},
            {"name": "tasks", "palette": "viec", "zone_id": "z_ref", "ref": True, "x": 58, "y": 768, "w": 324, "cols": [
                ("id", "PK"), ("project_id", "FK"), ("title / status", ""),
            ], "extra": 0},

            # Tài liệu & Phiên bản (3)
            {"name": "pages", "palette": "tai_lieu", "zone_id": "z_tl", "hub": True, "x": 498, "y": 170, "w": 340, "cols": [
                ("id", "PK"), ("user_id / creator_id", "FK"), ("project_id", "FK"),
                ("based_on_id", "FK"), ("title / icon / wide", ""),
                ("content / content_text", ""), ("version / category", ""),
            ], "extra": 4},
            {"name": "page_versions", "palette": "tai_lieu", "zone_id": "z_tl", "x": 886, "y": 170, "w": 318, "cols": [
                ("id", "PK"), ("page_id", "FK"), ("user_id (NULL=AI)", "FK"),
                ("title", ""), ("content (JSON Tiptap)", ""), ("saved_at / created_at", ""),
            ], "extra": 0},
            {"name": "attachments", "palette": "tai_lieu", "zone_id": "z_tl", "x": 636, "y": 608, "w": 386, "cols": [
                ("id", "PK"), ("creator_id", "FK"), ("attachable_type / id", ""),
                ("kind (file|link) / inline", ""), ("name / path / url", ""),
                ("size / mime_type / category", ""),
            ], "extra": 3},

            # Trao đổi & Bình luận (2)
            {"name": "messages", "palette": "du_an", "zone_id": "z_td", "x": 1338, "y": 170, "w": 498, "cols": [
                ("id", "PK"), ("project_id", "FK"), ("author_id", "FK"),
                ("title", ""), ("body / body_text", ""), ("mentions (JSON)", ""),
                ("last_activity_at / edited_at", ""),
            ], "extra": 3},
            {"name": "comments", "palette": "tai_lieu", "zone_id": "z_td", "x": 1338, "y": 592, "w": 498, "cols": [
                ("id", "PK"), ("author_id", "FK"), ("task_id", "FK"),
                ("message_id", "FK"), ("page_id", "FK"),
                ("body / body_text / mentions", ""), ("thread / quote / resolved_at", ""),
            ], "extra": 4},
        ],
        "rels": [
            ("users", "pages", "1", "0n", "secondary", "user_id / creator_id"),
            ("projects", "pages", "01", "0n", "primary", "project_id"),
            ("pages", "pages", "01", "0n", "primary", "based_on_id"),
            ("pages", "page_versions", "1", "0n", "primary", "page_id"),
            ("users", "page_versions", "01", "0n", "secondary", "user_id"),
            ("users", "attachments", "1", "0n", "secondary", "creator_id (morph)"),
            ("projects", "messages", "1", "0n", "primary", "project_id"),
            ("users", "messages", "1", "0n", "secondary", "author_id"),
            ("messages", "comments", "01", "0n", "primary", "message_id"),
            ("pages", "comments", "01", "0n", "primary", "page_id"),
            ("tasks", "comments", "01", "0n", "primary", "task_id"),
            ("users", "comments", "1", "0n", "secondary", "author_id"),
        ],
    },

    # --- SLIDE 04: Tích hợp Lịch, Cuộc họp AI, Email & Thông báo / Lịch sử (10 bảng + 4 ref) ---
    {
        "filename": "kairo-erd-trinh-chieu-04-tich-hop-thong-bao",
        "title": "ERD KAIRO (4/4) — TÍCH HỢP LỊCH, CUỘC HỌP AI, EMAIL & THÔNG BÁO / LỊCH SỬ",
        "subtitle": "10 bảng nghiệp vụ (Lịch .ics / Google API, Meet AI, Email-to-Task, Inbox, Audit Trail) + 4 bảng tham chiếu (users, projects, tasks, pages)",
        "badge": "PHÂN HỆ 4/4 · 10 BẢNG",
        "footer_note": "Ghi chú: [Morph — không FK] mention_logs (task|page) và audit_logs (mọi model có Auditable) · audit_logs chỉ thêm (append-only), Undo theo batch_id",
        "zones": [
            {"id": "z_th",  "palette": "tich_hop",  "label": "TÍCH HỢP LỊCH NGOÀI, CUỘC HỌP AI & EMAIL (6)", "x": 28,   "y": 98, "w": 874, "h": 912},
            {"id": "z_ref", "palette": "thong_bao", "label": "THAM CHIẾU (4)",                                "x": 940,  "y": 98, "w": 266, "h": 912},
            {"id": "z_tb",  "palette": "thong_bao", "label": "THÔNG BÁO, NHẮC NHỞ & LỊCH SỬ (4)",             "x": 1244, "y": 98, "w": 648, "h": 912},
        ],
        "tables": [
            # Tích hợp (6)
            {"name": "google_connections", "palette": "tich_hop", "zone_id": "z_th", "x": 54, "y": 146, "w": 286, "cols": [
                ("id", "PK"), ("user_id", "FK"), ("email", ""), ("scopes / push_calendar", ""),
                ("refresh_token / needs_reconnect", ""),
            ], "extra": 5},
            {"name": "calendar_sources", "palette": "tich_hop", "zone_id": "z_th", "x": 54, "y": 406, "w": 286, "cols": [
                ("id", "PK"), ("user_id", "FK"), ("name / kind (event|task)", ""),
                ("url / google_calendar_id", ""), ("sync_minutes / last_error", ""),
            ], "extra": 7},
            {"name": "calendar_events", "palette": "tich_hop", "zone_id": "z_th", "x": 54, "y": 684, "w": 298, "cols": [
                ("id", "PK"), ("source_id", "FK"), ("task_id", "FK"), ("uid / recurrence_id", ""),
                ("title / start_at / end_at", ""), ("is_meeting / conference_url", ""),
            ], "extra": 10},

            {"name": "inbound_emails", "palette": "tich_hop", "zone_id": "z_th", "x": 524, "y": 146, "w": 348, "cols": [
                ("id", "PK"), ("user_id", "FK"), ("task_id", "FK"), ("message_id", ""),
                ("subject / sender / recipient", ""), ("received_at", ""),
            ], "extra": 0},
            {"name": "project_meetings", "palette": "tich_hop", "zone_id": "z_th", "x": 524, "y": 406, "w": 348, "cols": [
                ("id", "PK"), ("project_id", "FK"), ("user_id", "FK"), ("uid / google_event_id", ""),
                ("title / agenda", ""), ("start_at / end_at / conference_url", ""),
            ], "extra": 4},
            {"name": "meetings", "palette": "tich_hop", "zone_id": "z_th", "x": 524, "y": 684, "w": 348, "cols": [
                ("id", "PK"), ("user_id", "FK"), ("project_id", "FK"), ("page_id", "FK"),
                ("calendar_event_id", "FK"), ("source / status / title", ""),
                ("transcript / suggestions", ""),
            ], "extra": 9},

            # Reference hubs (4)
            {"name": "users", "palette": "tai_khoan", "zone_id": "z_ref", "ref": True, "x": 962, "y": 146, "w": 222, "cols": [
                ("id", "PK"), ("name / email", ""), ("inbox_token", "UK"),
            ], "extra": 0},
            {"name": "projects", "palette": "du_an", "zone_id": "z_ref", "ref": True, "x": 962, "y": 390, "w": 222, "cols": [
                ("id", "PK"), ("name", ""), ("archived_at", ""),
            ], "extra": 0},
            {"name": "tasks", "palette": "viec", "zone_id": "z_ref", "ref": True, "x": 962, "y": 604, "w": 222, "cols": [
                ("id", "PK"), ("title / status", ""), ("due_at", ""),
            ], "extra": 0},
            {"name": "pages", "palette": "tai_lieu", "zone_id": "z_ref", "ref": True, "x": 962, "y": 818, "w": 222, "cols": [
                ("id", "PK"), ("title", ""), ("content (biên bản)", ""),
            ], "extra": 0},

            # Thông báo & Lịch sử (4)
            {"name": "mention_logs", "palette": "thong_bao", "zone_id": "z_tb", "x": 1278, "y": 146, "w": 282, "cols": [
                ("id", "PK"), ("user_id / actor_id", "FK"), ("mentionable_type / id", ""),
                ("created_at", ""),
            ], "extra": 0},
            {"name": "audit_logs", "palette": "thong_bao", "zone_id": "z_tb", "x": 1592, "y": 146, "w": 274, "cols": [
                ("id", "PK"), ("user_id", "FK"), ("project_id", "FK"),
                ("action / batch_id", ""), ("auditable_type / id", ""), ("old_values / new_values", ""),
            ], "extra": 3},
            {"name": "reminder_logs", "palette": "thong_bao", "zone_id": "z_tb", "x": 1278, "y": 546, "w": 282, "cols": [
                ("id", "PK"), ("task_id", "FK"), ("user_id", "FK"),
                ("stage / due_at", ""), ("sent_at", ""),
            ], "extra": 0},
            {"name": "inbox_notifications", "palette": "thong_bao", "zone_id": "z_tb", "x": 1592, "y": 546, "w": 274, "cols": [
                ("id", "PK"), ("user_id / actor_id", "FK"), ("task_id", "FK"),
                ("type / data", ""), ("read_at / archived_at", ""),
            ], "extra": 3},
        ],
        "rels": [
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

            ("users", "mention_logs", "1", "0n", "primary", "user_id / actor_id"),
            ("projects", "audit_logs", "01", "0n", "primary", "project_id"),
            ("users", "audit_logs", "01", "0n", "secondary", "user_id"),
            ("tasks", "reminder_logs", "1", "0n", "primary", "task_id"),
            ("users", "reminder_logs", "1", "0n", "secondary", "user_id"),
            ("tasks", "inbox_notifications", "01", "0n", "primary", "task_id"),
            ("users", "inbox_notifications", "1", "0n", "secondary", "user_id / actor_id"),
        ],
    },
]


def main() -> None:
    OUT_DIR.mkdir(parents=True, exist_ok=True)

    # 1. Tổng quan 38 bảng
    svg0, stat0 = build_slide_00_overview()
    (OUT_DIR / "kairo-erd-trinh-chieu-00-tong-quan.svg").write_text(svg0, encoding="utf-8")
    assert stat0["tables"] == 38, f"Slide 00 phải đủ 38 bảng, hiện có {stat0['tables']}"
    print(f"[slide-00] 1920x1080 | Tables: {stat0['tables']} | Edges: {stat0['edges']} | Overlaps: {stat0['overlaps']}")

    # 2. 4 Slide phân hệ chi tiết (kiểm chứng phân hoạch đúng 38/38 bảng)
    primary_seen: list[str] = []
    for spec in DETAIL_SLIDES:
        svg, stat = render_detail_slide(spec)
        (OUT_DIR / f"{spec['filename']}.svg").write_text(svg, encoding="utf-8")
        pri = [t["name"] for t in spec["tables"] if not t.get("ref")]
        primary_seen.extend(pri)
        print(f"[{spec['filename']}] 1920x1080 | Tables: {stat['tables']} ({len(pri)} chính) | Edges: {stat['edges']} | Overlaps: {stat['overlaps']}")

    assert len(primary_seen) == 38 and len(set(primary_seen)) == 38, (
        f"Phân hoạch 4 slide phải đúng 38 bảng không trùng! Hiện có {len(primary_seen)} ({len(set(primary_seen))} duy nhất)"
    )
    print(f"OK: Đủ 38/38 bảng nghiệp vụ (0 trùng, 0 sót) tại {OUT_DIR}")


if __name__ == "__main__":
    main()
