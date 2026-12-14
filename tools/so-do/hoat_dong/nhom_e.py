# -*- coding: utf-8 -*-
"""Nhóm E: Module 13 (Tích hợp), 14 (MCP), 15 (Lịch sử), 16 (Quản trị) — 25 UC."""

from __future__ import annotations

from hoat_dong_engine import ActivityDiagram

L0 = 0.50
L1M = 0.28
L1R = 0.77
L2 = 0.46
L3 = 0.50


def _d3(actor: str = "Người dùng", w0: float = 260, w1: float = 510, w2: float = 295) -> ActivityDiagram:
    return ActivityDiagram([(actor, w0), ("Hệ thống Kairo", w1), ("Cơ sở dữ liệu", w2)])


def _d4(actor: str, ext: str, w0: float = 255, w1: float = 505, w2: float = 285, w3: float = 250) -> ActivityDiagram:
    return ActivityDiagram([(actor, w0), ("Hệ thống Kairo", w1), ("Cơ sở dữ liệu", w2), (ext, w3)])


# ==============================================================================
# MODULE 13: TÍCH HỢP VÀ NHẬP XUẤT (12 UC)
# ==============================================================================

def uc13_01() -> ActivityDiagram:
    d = _d4("Người dùng", "Nguồn .ics / Google")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Mở Settings › Integrations:\nThêm, sửa hoặc xóa nguồn lịch", w=210, h=48, x=L0)
    d.n("d0", "decision", 1, 96, x=L1M)

    # Nhánh Xóa nguồn lịch
    d.n("db_del", "action", 2, 168, "Xóa mềm nguồn vào Trash (Undo);\ngiữ nguyên việc đã tạo (BR13.01)", w=224, h=48, x=L2)
    d.n("ds_del", "datastore", 2, 238, "calendar_sources, audit_logs", w=206, h=42, x=L2)

    # Nhánh Thêm / Sửa
    d.n("a2", "action", 1, 240, "Kiểm trùng lịch, chống SSRF,\nchỉ http(s)/IPv4 & tải thử trước", w=214, h=48, x=L1M)
    d.n("a_ext", "action", 3, 240, "Trả tệp BEGIN:VCALENDAR\nhoặc sự kiện Google API", w=194, h=48, x=L3)

    d.n("d1", "decision", 1, 340, x=L1M)
    d.n("e1", "action", 1, 340, "Trả 422 (chỉ hiện tên máy chủ,\nkhông lộ URL/token, không lưu)", w=202, h=48, x=L1R)
    d.n("ff1", "flow_final", 1, 402, x=L1R)

    d.n("db1", "action", 2, 436, "Mã hóa link URL, lưu nguồn,\nsự kiện & tạo việc (nếu Task)", w=216, h=48, x=L2)
    d.n("ds1", "datastore", 2, 510, "calendar_sources,\ncalendar_events, tasks", w=200, h=48, x=L2)

    d.n("m1", "merge", 1, 578, x=L1M)
    d.n("a3", "action", 0, 578, "Cập nhật ngăn Calendars &\nthanh nguồn lịch Integrations", w=206, h=48, x=L0)
    d.n("end", "final", 0, 646, x=L0)

    d.e("init", "a1")
    d.e("a1", "d0", sp="right", dp="left")
    d.e("d0", "db_del", "[Xóa nguồn]", sp="right", dp="top", gt=0.48, gdy=-11)
    d.e("db_del", "ds_del")
    d.e("ds_del", "m1", sp="right", dp="right", via_x=d.lane_x[2] + 270)

    d.e("d0", "a2", "[Thêm / Sửa]", gt=0.45, gdx=8)
    d.e("a2", "a_ext", sp="right", dp="left",
        waypoints=[(d.lane_center(1, L1M) + 128, d.content_top + 240), (d.lane_center(1, L1M) + 128, d.content_top + 280), (d.lane_center(3, L3) - 110, d.content_top + 280), (d.lane_center(3, L3) - 110, d.content_top + 240)])
    d.e("a_ext", "d1", sp="bottom", dp="top",
        waypoints=[(d.lane_center(3, L3), d.content_top + 306), (d.lane_center(1, L1M), d.content_top + 306)])
    d.e("d1", "e1", "[Lỗi tải / trùng]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "db1", "[Tải thử đạt]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db1", "ds1")
    d.e("ds1", "m1", sp="bottom", dp="top")
    d.e("m1", "a3", sp="left", dp="right")
    d.e("a3", "end")
    return d


def uc13_02() -> ActivityDiagram:
    d = _d4("Bộ lập lịch / Người dùng", "Nguồn .ics / Google")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("te1", "time_event", 0, 96, "Mỗi 5 phút (hoặc\nbấm Sync now)", x=L0, lpos="bottom")
    d.n("db0", "action", 2, 96, "Lấy nguồn tới lượt (isDue)\ncủa tài khoản chưa bị khóa", w=210, h=48, x=L2)
    d.n("ds0", "datastore", 2, 166, "calendar_sources, users", w=186, h=42, x=L2)

    d.n("a1", "action", 1, 226, "Giải mã link .ics (chống SSRF)\nhoặc gọi Google Calendar API", w=210, h=48, x=L1M)
    d.n("a_ext", "action", 3, 226, "Trả dữ liệu sự kiện\ntrong [-7, +90] ngày", w=186, h=48, x=L3)

    d.n("d1", "decision", 1, 306, x=L1M)
    d.n("db_err", "action", 2, 306, "Giữ nguyên sự kiện cũ &\nghi last_error (NFR08)", w=206, h=46, x=L2)
    d.n("ds_err", "datastore", 2, 376, "calendar_sources", w=162, h=40, x=L2)
    d.n("ff1", "flow_final", 2, 428, x=L2)

    d.n("a2", "action", 1, 456, "Mở rộng luật lặp, bỏ EXDATE /\nDECLINED & áp bộ lọc tiêu đề", w=214, h=48, x=L1M)
    d.n("db1", "action", 2, 482, "Giao dịch: upsert sự kiện,\ntạo việc nguồn Task & calendar_batch", w=228, h=50, x=L2)
    d.n("ds1", "datastore", 2, 558, "calendar_events, tasks,\ninbox_notifications, calendar_sources", w=230, h=48, x=L2)

    d.n("a3", "action", 1, 628, "Ghi last_synced_at, xóa last_error\n& giữ nguyên cờ ẩn hidden_at", w=216, h=48, x=L1M)
    d.n("end", "final", 1, 696, x=L1M)

    d.e("init", "te1")
    d.e("te1", "db0", sp="right", dp="left")
    d.e("db0", "ds0")
    d.e("ds0", "a1", sp="bottom", dp="top")
    d.e("a1", "a_ext", sp="right", dp="left")
    d.e("a_ext", "d1", sp="bottom", dp="top",
        waypoints=[(d.lane_center(3, L3), d.content_top + 268), (d.lane_center(1, L1M), d.content_top + 268)])
    d.e("d1", "db_err", "[Tải / phân tích lỗi]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("db_err", "ds_err")
    d.e("ds_err", "ff1")
    d.e("d1", "a2", "[Thành công]", gt=0.46, gdx=8)
    d.e("a2", "db1", sp="right", dp="left")
    d.e("db1", "ds1")
    d.e("ds1", "a3", sp="bottom", dp="right")
    d.e("a3", "end")
    return d


def uc13_03() -> ActivityDiagram:
    d = _d3("Người dùng")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Chọn sự kiện trên Planner /\nSchedule / ngăn Calendars", w=200, h=48, x=L0)
    d.n("d0", "decision", 1, 96, x=L1M)

    # Nhánh Hide / Unhide
    d.n("db_h", "action", 2, 168, "Đặt / xóa hidden_at trên đúng\nsự kiện đó (không ẩn cả chuỗi)", w=220, h=48, x=L2)
    d.n("ds_h", "datastore", 2, 238, "calendar_events", w=164, h=40, x=L2)

    # Nhánh Convert to task
    d.n("a2", "action", 1, 240, "Kiểm sở hữu nguồn & loại nguồn\nphải là Task (BR13.03)", w=210, h=48, x=L1M)
    d.n("d1", "decision", 1, 320, x=L1M)
    d.n("e1", "action", 1, 320, "Trả 404 / 422: nguồn Event\nchỉ là giờ bận, không Convert", w=194, h=46, x=L1R)
    d.n("ff1", "flow_final", 1, 380, x=L1R)

    d.n("d2", "decision", 1, 438, x=L1M)
    d.n("a_has", "action", 1, 438, "Trả 200 kèm việc sẵn có /\ngắn vào việc trùng tên (todo)", w=196, h=46, x=L1R)

    d.n("db1", "action", 2, 514, "Tạo việc todo (source=ics) +\nkhối giờ (nếu có độ dài)", w=210, h=48, x=L2)
    d.n("ds1", "datastore", 2, 588, "tasks, time_blocks,\ncalendar_events, audit_logs", w=212, h=48, x=L2)

    d.n("m1", "merge", 1, 656, x=L1M)
    d.n("a3", "action", 0, 656, "Sự kiện rời giờ bận / ẩn khỏi\nlưới & báo đã vào My tasks", w=206, h=48, x=L0)
    d.n("end", "final", 0, 724, x=L0)

    d.e("init", "a1")
    d.e("a1", "d0", sp="right", dp="left")
    d.e("d0", "db_h", "[Hide / Unhide]", sp="right", dp="top", gt=0.48, gdy=-11)
    d.e("db_h", "ds_h")
    d.e("ds_h", "m1", sp="right", dp="bottom", via_x=d.lane_x[2] + 276)

    d.e("d0", "a2", "[Convert to task]", gt=0.45, gdx=8)
    d.e("a2", "d1")
    d.e("d1", "e1", "[Từ chối]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "d2", "[Hợp lệ]", gt=0.46, gdx=8)
    d.e("d2", "a_has", "[Đã có việc / trùng]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("a_has", "m1", sp="bottom", dp="right", via_x=d.lane_x[1] + 494)
    d.e("d2", "db1", "[Tạo việc mới]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db1", "ds1")
    d.e("ds1", "m1", sp="bottom", dp="top")
    d.e("m1", "a3", sp="left", dp="right")
    d.e("a3", "end")
    return d


def uc13_04() -> ActivityDiagram:
    d = _d4("Người dùng", "Google OAuth")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Settings › Integrations: bấm\nConnect / Allow rest / Disconnect", w=214, h=48, x=L0)
    d.n("d0", "decision", 1, 96, x=L1M)

    # Nhánh Disconnect
    d.n("a_dis", "action", 1, 176, "Dọn sự kiện hạn Kairo trước\n(nếu đang bật) & thu hồi token", w=206, h=48, x=L1R)
    d.n("db_dis", "action", 2, 176, "Xóa kết nối google_connections\n(lỗi dọn lịch thì giữ nguyên)", w=216, h=48, x=L2)
    d.n("ds_dis", "datastore", 2, 246, "google_connections", w=178, h=40, x=L2)

    # Nhánh Connect / Reconnect
    d.n("a2", "action", 1, 256, "Sinh state ngẫu nhiên (session)\n& chuyển sang Google OAuth", w=210, h=48, x=L1M)
    d.n("a_ext", "action", 3, 326, "Người dùng cấp quyền (Meet,\nCalendar) & trả code + state", w=204, h=48, x=L3)

    d.n("a3", "action", 1, 396, "So khớp state, đổi code lấy token\n& kiểm có refresh token + scope", w=214, h=48, x=L1M)
    d.n("d1", "decision", 1, 476, x=L1M)
    d.n("e1", "action", 1, 476, "Hủy / sai state / thiếu quyền:\nquay về báo lỗi, không lưu", w=194, h=46, x=L1R)
    d.n("ff1", "flow_final", 1, 536, x=L1R)

    d.n("db1", "action", 2, 570, "Mã hóa & lưu token, scopes;\nthu hồi token cũ nếu đổi tài khoản", w=224, h=48, x=L2)
    d.n("ds1", "datastore", 2, 642, "google_connections", w=178, h=40, x=L2)

    d.n("m1", "merge", 1, 706, x=L1M)
    d.n("a4", "action", 0, 706, "Quay về trang xuất phát &\nhiện danh sách quyền đã cấp", w=206, h=48, x=L0)
    d.n("end", "final", 0, 774, x=L0)

    d.e("init", "a1")
    d.e("a1", "d0", sp="right", dp="left")
    d.e("d0", "a_dis", "[Disconnect]", sp="right", dp="top", gt=0.48, gdy=-11)
    d.e("a_dis", "db_dis", sp="right", dp="left")
    d.e("db_dis", "ds_dis")
    d.e("ds_dis", "m1", sp="right", dp="right", via_x=d.lane_x[2] + 270)

    d.e("d0", "a2", "[Connect / Reconnect]", gt=0.45, gdx=8)
    d.e("a2", "a_ext", sp="bottom", dp="left",
        waypoints=[(d.lane_center(1, L1M), d.content_top + 326)])
    d.e("a_ext", "a3", sp="bottom", dp="right")
    d.e("a3", "d1")
    d.e("d1", "e1", "[Thất bại]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "db1", "[Thành công]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db1", "ds1")
    d.e("ds1", "m1", sp="bottom", dp="top")
    d.e("m1", "a4", sp="left", dp="right")
    d.e("a4", "end")
    return d


def uc13_05() -> ActivityDiagram:
    d = _d4("Người dùng", "Google Calendar API")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Mở menu nguồn link iCal Google,\nbấm Sync through Google", w=210, h=48, x=L0)
    d.n("a2", "action", 1, 96, "Kiểm kết nối Google có quyền\nđọc danh sách & sự kiện lịch", w=206, h=48, x=L1M)
    d.n("a_ext", "action", 3, 96, "Tìm lịch trùng id trong\ncalendarList & đọc thử sự kiện", w=206, h=48, x=L3)

    d.n("d1", "decision", 1, 180, x=L1M)
    d.n("e1", "action", 1, 180, "Trả 422: lịch không có trong\ntài khoản / đọc lỗi, giữ nguyên", w=198, h=46, x=L1R)
    d.n("ff1", "flow_final", 1, 240, x=L1R)

    d.n("db1", "action", 2, 276, "Giao dịch: đặt google_calendar_id,\nxóa url & đồng bộ khớp khóa cũ", w=224, h=50, x=L2)
    d.n("ds1", "datastore", 2, 350, "calendar_sources,\ncalendar_events", w=186, h=48, x=L2)

    d.n("a3", "action", 1, 418, "Giữ nguyên sự kiện, việc đã tạo,\ncờ ẩn & meeting đã ghép", w=212, h=48, x=L1M)
    d.n("a4", "action", 0, 418, "Nguồn chuyển sang API tại chỗ", w=198, h=44, x=L0)
    d.n("end", "final", 0, 484, x=L0)

    d.e("init", "a1")
    d.e("a1", "a2", sp="right", dp="left")
    d.e("a2", "a_ext", sp="right", dp="left")
    d.e("a_ext", "d1", sp="bottom", dp="top",
        waypoints=[(d.lane_center(3, L3), d.content_top + 140), (d.lane_center(1, L1M), d.content_top + 140)])
    d.e("d1", "e1", "[Không khớp / lỗi]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "db1", "[Đọc thử đạt]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db1", "ds1")
    d.e("ds1", "a3", sp="bottom", dp="right")
    d.e("a3", "a4", sp="left", dp="right")
    d.e("a4", "end")
    return d


def uc13_06() -> ActivityDiagram:
    d = _d4("Người dùng / Bộ lập lịch", "Google Calendar API")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Bật/tắt 'Show my due dates'\nhoặc việc đổi hạn / cron mỗi giờ", w=214, h=48, x=L0)
    d.n("d0", "decision", 1, 96, x=L1M)

    # Nhánh Turn off
    d.n("a_off", "action", 1, 174, "Tắt push_calendar & yêu cầu\nxóa toàn bộ sự kiện dấu kairo", w=206, h=48, x=L1R)
    d.n("a_ext_del", "action", 3, 174, "Xóa các sự kiện kairoApp=1\ntrên lịch chính Google", w=200, h=48, x=L3)

    # Nhánh Turn on / Đối soát
    d.n("a2", "action", 1, 250, "Kiểm quyền ghi lịch & chuyển\nlink iCal lịch chính sang API", w=210, h=48, x=L1M)
    d.n("d1", "decision", 1, 330, x=L1M)
    d.n("e1", "action", 1, 330, "Báo cần Allow the rest /\nReconnect (hoặc bỏ qua nếu khóa)", w=204, h=46, x=L1R)
    d.n("ff1", "flow_final", 1, 390, x=L1R)

    d.n("db1", "action", 2, 424, "Bật push_calendar & lấy việc todo\ncó hạn [-7, +90] ngày (job 30s)", w=224, h=48, x=L2)
    d.n("ds1", "datastore", 2, 496, "google_connections, tasks", w=196, h=42, x=L2)

    d.n("a3", "action", 1, 562, "Đối soát (reconcile) theo khóa\ndue:{task_id} — Kairo luôn thắng", w=214, h=48, x=L1M)
    d.n("a_ext_sync", "action", 3, 562, "Thêm / sửa / xóa sự kiện\n'Due: <tên>' (15p hoặc cả ngày)", w=204, h=48, x=L3)

    d.n("m1", "merge", 1, 636, x=L1M)
    d.n("a4", "action", 0, 636, "Hạn việc đồng bộ 1 chiều lên\nGoogle Calendar (hoặc đã dọn)", w=208, h=48, x=L0)
    d.n("end", "final", 0, 704, x=L0)

    d.e("init", "a1")
    d.e("a1", "d0", sp="right", dp="left")
    d.e("d0", "a_off", "[Turn off]", sp="right", dp="top", gt=0.48, gdy=-11)
    d.e("a_off", "a_ext_del", sp="right", dp="left")
    d.e("a_ext_del", "m1", sp="right", dp="right", via_x=d.lane_x[3] + 234)

    d.e("d0", "a2", "[Turn on / Đối soát]", gt=0.45, gdx=8)
    d.e("a2", "d1")
    d.e("d1", "e1", "[Thiếu quyền / lỗi]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "db1", "[Hợp lệ]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db1", "ds1")
    d.e("ds1", "a3", sp="bottom", dp="top")
    d.e("a3", "a_ext_sync", sp="right", dp="left")
    d.e("a_ext_sync", "m1", sp="bottom", dp="bottom", via_y=d.content_top + 670)
    d.e("m1", "a4", sp="left", dp="right")
    d.e("a4", "end")
    return d


def uc13_07() -> ActivityDiagram:
    d = _d4("Người dùng", "Ứng dụng lịch ngoài")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Settings › Schedule: bấm Create\nlink (hoặc Reset link) & Copy", w=210, h=48, x=L0)
    d.n("db1", "action", 2, 96, "Sinh token 40 hex ngẫu nhiên,\nmã hóa lưu users.calendar_token", w=224, h=48, x=L2)
    d.n("ds1", "datastore", 2, 166, "users", w=130, h=40, x=L2)

    d.n("obj1", "object", 1, 226, "Link /ical/{id}/{token}.ics", w=206, h=32, x=L1M)
    d.n("a_ext1", "action", 3, 226, "Dán link vào Google / Apple /\nOutlook & tải định kỳ (GET)", w=206, h=48, x=L3)

    d.n("a2", "action", 1, 306, "Kiểm giới hạn 60 lần/phút, so\nhash_equals & tài khoản mở", w=206, h=48, x=L1M)
    d.n("d1", "decision", 1, 386, x=L1M)
    d.n("e1", "action", 1, 386, "Trả 404 (sai/đổi token, khóa)\nhoặc 429 (quá 60 lần/phút)", w=194, h=46, x=L1R)
    d.n("ff1", "flow_final", 1, 446, x=L1R)

    d.n("db2", "action", 2, 480, "Đọc khối giờ & việc có planned_on\ntrong [-30, +90] ngày (chỉ đọc)", w=224, h=48, x=L2)
    d.n("ds2", "datastore", 2, 552, "time_blocks, tasks", w=178, h=42, x=L2)

    d.n("a3", "action", 1, 618, "Xuất tệp iCalendar (UID cố định,\nkhông cookie/session, không log)", w=218, h=48, x=L1M)
    d.n("a_ext2", "action", 3, 618, "Hiển thị lịch kế hoạch\ncá nhân định kỳ", w=186, h=46, x=L3)
    d.n("end", "final", 3, 686, x=L3)

    d.e("init", "a1")
    d.e("a1", "db1", sp="right", dp="left")
    d.e("db1", "ds1")
    d.e("ds1", "obj1", sp="bottom", dp="top")
    d.e("obj1", "a_ext1", sp="right", dp="left")
    d.e("a_ext1", "a2", sp="bottom", dp="right")
    d.e("a2", "d1")
    d.e("d1", "e1", "[Từ chối]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "db2", "[Hợp lệ]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db2", "ds2")
    d.e("ds2", "a3", sp="bottom", dp="top")
    d.e("a3", "a_ext2", sp="right", dp="left")
    d.e("a_ext2", "end")
    return d


def uc13_08() -> ActivityDiagram:
    d = _d4("Mailgun", "DNS (DKIM) / Mailgun")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("sig_in", "accept_signal", 0, 96, "Gọi webhook inbound\nPOST /webhooks/inbound-email", w=210, h=48, x=L0)
    d.n("a1", "action", 1, 96, "Xác thực HMAC-SHA256, lệch ≤ 300s\n& token chưa dùng (Cache::add)", w=218, h=50, x=L1M)
    d.n("d1", "decision", 1, 180, x=L1M)
    d.n("e1", "action", 1, 180, "Trả 401: sai chữ ký /\ntimestamp cũ / token trùng", w=186, h=46, x=L1R)
    d.n("ff1", "flow_final", 1, 240, x=L1R)

    d.n("d2", "decision", 1, 298, x=L1M)
    d.n("a_dkim", "action", 3, 298, "Tra khóa RSA ≥ 1024 bit &\nkiểm chữ ký DKIM (BR13.11)", w=206, h=48, x=L3)
    d.n("a_tok", "action", 1, 376, "Tìm chủ tài khoản theo\ninbox_token (40 ký tự hex)", w=200, h=46, x=L1M)
    d.n("m1", "merge", 1, 444, x=L1M)

    d.n("d3", "decision", 1, 506, x=L1M)
    d.n("e2", "action", 1, 506, "Bỏ qua im lặng (200) hoặc gửi\nthư hướng dẫn thêm email phụ", w=200, h=46, x=L1R)
    d.n("ff2", "flow_final", 1, 566, x=L1R)

    d.n("db1", "action", 2, 602, "Giao dịch: ghi inbound_emails,\ntạo việc, lưu ≤ 10 tệp & Inbox", w=220, h=50, x=L2)
    d.n("ds1", "datastore", 2, 678, "inbound_emails, tasks,\nattachments, inbox_notifications", w=224, h=48, x=L2)

    d.n("a2", "action", 1, 748, "Trùng Message-ID → bỏ qua (200);\nlỗi khác → hoàn tác & nhả token", w=218, h=48, x=L1M)
    d.n("end", "final", 0, 748, x=L0)

    d.e("init", "sig_in")
    d.e("sig_in", "a1", sp="right", dp="left")
    d.e("a1", "d1")
    d.e("d1", "e1", "[Sai xác thực]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "d2", "[Hợp lệ]", gt=0.46, gdx=8)

    d.e("d2", "a_dkim", "[Địa chỉ chung x@ / x+p{id}@]", sp="right", dp="left", gt=0.45, gdy=-11)
    d.e("a_dkim", "m1", sp="bottom", dp="right")
    d.e("d2", "a_tok", "[Địa chỉ có mã]", gt=0.45, gdx=8)
    d.e("a_tok", "m1")

    d.e("m1", "d3")
    d.e("d3", "e2", "[Không hợp lệ\n/ khóa]", sp="right", dp="left", gt=0.48, gdy=-17)
    d.e("e2", "ff2")
    d.e("d3", "db1", "[Xác định được chủ]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db1", "ds1")
    d.e("ds1", "a2", sp="bottom", dp="right")
    d.e("a2", "end", sp="left", dp="right")
    return d


def uc13_09() -> ActivityDiagram:
    d = _d3("Người dùng")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Mở Settings › Email forwarding\nhoặc menu dự án › Add via email", w=214, h=48, x=L0)
    d.n("db1", "action", 2, 96, "Đọc inbox_token, email chính\nvà các email phụ đã xác minh", w=214, h=48, x=L2)
    d.n("ds1", "datastore", 2, 166, "users, user_emails", w=178, h=42, x=L2)

    d.n("a2", "action", 1, 226, "Hiện địa chỉ chung x@ / x+p{id}@\nvà địa chỉ có mã trong Advanced", w=218, h=48, x=L1M)
    d.n("a3", "action", 0, 304, "Bấm Copy địa chỉ hoặc bấm\nGenerate a new address + xác nhận", w=214, h=50, x=L0)
    d.n("d0", "decision", 1, 304, x=L1M)

    d.n("a_cp", "action", 1, 384, "Chép địa chỉ vào clipboard\nvà hiện nhãn 'Copied'", w=194, h=46, x=L1M)
    d.n("db2", "action", 2, 384, "Sinh inbox_token 40 hex mới\n(địa chỉ có mã cũ ngừng ngay)", w=214, h=48, x=L2)
    d.n("ds2", "datastore", 2, 456, "users", w=130, h=40, x=L2)

    d.n("m1", "merge", 1, 520, x=L1M)
    d.n("a4", "action", 0, 520, "Nhận địa chỉ nhận email mới\n(địa chỉ chung x@ giữ nguyên)", w=206, h=48, x=L0)
    d.n("end", "final", 0, 588, x=L0)

    d.e("init", "a1")
    d.e("a1", "db1", sp="right", dp="left")
    d.e("db1", "ds1")
    d.e("ds1", "a2", sp="bottom", dp="right")
    d.e("a2", "a3", sp="left", dp="top")
    d.e("a3", "d0", sp="right", dp="left")
    d.e("d0", "a_cp", "[Copy]", gt=0.45, gdx=8)
    d.e("a_cp", "m1")
    d.e("d0", "db2", "[Tạo địa chỉ mới]", sp="right", dp="top", gt=0.48, gdy=-11)
    d.e("db2", "ds2")
    d.e("ds2", "m1", sp="bottom", dp="right")
    d.e("m1", "a4", sp="left", dp="right")
    d.e("a4", "end")
    return d


def uc13_10() -> ActivityDiagram:
    d = _d4("Người dùng", "Google OAuth & Picker")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Bấm Google Drive ở panel việc,\ncột Attachments hoặc Documents", w=210, h=48, x=L0)
    d.n("a2", "action", 1, 96, "GET /google/drive-token:\nkiểm khóa API & quyền drive.file", w=212, h=48, x=L1M)
    d.n("d1", "decision", 1, 178, x=L1M)
    d.n("e1", "action", 1, 178, "Trả 503 / 502: chưa cấu hình\nDrive hoặc Google tạm lỗi", w=194, h=46, x=L1R)
    d.n("ff1", "flow_final", 1, 238, x=L1R)

    d.n("d2", "decision", 1, 298, x=L1M)
    d.n("a_oauth", "action", 3, 298, "Chuyển xin riêng scope drive.file\n& quay lại đúng trang đang mở", w=208, h=48, x=L3)
    d.n("m1", "merge", 1, 376, x=L1M)

    d.n("a3", "action", 1, 444, "Trả access token còn hạn,\nAPI key & app id (không refresh)", w=214, h=48, x=L1M)
    d.n("a_pick", "action", 3, 444, "Mở Google Picker: chọn 1 hay\nnhiều tệp & bấm Select", w=200, h=48, x=L3)

    d.n("db1", "action", 2, 522, "Lưu mỗi tệp thành attachment\nkind=link (chỉ gắn link Drive)", w=216, h=48, x=L2)
    d.n("ds1", "datastore", 2, 594, "attachments, audit_logs", w=186, h=42, x=L2)

    d.n("a4", "action", 0, 594, "Hiện logo Drive & toast\n'N files attached'", w=190, h=46, x=L0)
    d.n("end", "final", 0, 662, x=L0)

    d.e("init", "a1")
    d.e("a1", "a2", sp="right", dp="left")
    d.e("a2", "d1")
    d.e("d1", "e1", "[Lỗi cấu hình]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "d2", "[Sẵn sàng]", gt=0.46, gdx=8)
    d.e("d2", "a_oauth", "[Chưa có drive.file (409)]", sp="right", dp="left", gt=0.46, gdy=-11)
    d.e("a_oauth", "m1", sp="bottom", dp="right")
    d.e("d2", "m1", "[Đã có quyền]", gt=0.45, gdx=8)
    d.e("m1", "a3")
    d.e("a3", "a_pick", sp="right", dp="left")
    d.e("a_pick", "db1", sp="bottom", dp="right")
    d.e("db1", "ds1")
    d.e("ds1", "a4", sp="left", dp="right")
    d.e("a4", "end")
    return d


def uc13_11() -> ActivityDiagram:
    d = _d3("Người dùng")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Mở Options › Export CSV ở List:\nchọn Rows, Columns, Subtasks", w=210, h=48, x=L0)
    d.n("a2", "action", 1, 96, "Gửi POST /tasks/export;\nkiểm quyền thành viên nơi xuất", w=208, h=48, x=L1M)
    d.n("d1", "decision", 1, 174, x=L1M)
    d.n("e1", "action", 1, 174, "Trả 403: không phải thành viên", w=190, h=42, x=L1R)
    d.n("ff1", "flow_final", 1, 232, x=L1R)

    d.n("db1", "action", 2, 266, "Đọc lại từng việc & việc con\ntheo đúng quyền và thứ tự", w=212, h=48, x=L2)
    d.n("ds1", "datastore", 2, 338, "tasks, fields, time_entries", w=198, h=42, x=L2)

    d.n("a3", "action", 1, 404, "Dựng CSV UTF-8 BOM, CRLF,\nthoát '=', '+', '-', '@' (BR13.13)", w=218, h=48, x=L1M)
    d.n("obj1", "object", 1, 466, "Tệp <slug>-<ngày>.csv", w=180, h=32, x=L1M)
    d.n("a4", "action", 0, 466, "Trình duyệt tải tệp CSV về máy", w=198, h=44, x=L0)
    d.n("end", "final", 0, 532, x=L0)

    d.e("init", "a1")
    d.e("a1", "a2", sp="right", dp="left")
    d.e("a2", "d1")
    d.e("d1", "e1", "[Không quyền]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "db1", "[Hợp lệ]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db1", "ds1")
    d.e("ds1", "a3", sp="bottom", dp="right")
    d.e("a3", "obj1")
    d.e("obj1", "a4", sp="left", dp="right")
    d.e("a4", "end")
    return d


def uc13_12() -> ActivityDiagram:
    d = _d3("Biên tập / Chủ dự án")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Mở Import CSV (dự án / Gallery),\ntải tệp hoặc dán & Map headers", w=214, h=48, x=L0)
    d.n("a2", "action", 1, 96, "Kiểm ≤ 1 MB, ≤ 500 dòng, UTF-8,\nđủ cột Title & tự đoán cột đích", w=216, h=48, x=L1M)
    d.n("d1", "decision", 1, 176, x=L1M)
    d.n("e1", "action", 1, 176, "Báo lỗi tệp sai / quá cỡ /\nthiếu Title (dừng ở bước đọc)", w=194, h=46, x=L1R)
    d.n("ff1", "flow_final", 1, 236, x=L1R)

    d.n("a3", "action", 0, 272, "Chỉnh ghép cột, xem trước dòng\nlỗi / section mới & bấm Import", w=210, h=48, x=L0)
    d.n("a4", "action", 1, 272, "Kiểm lại mọi dòng, Field access,\nSubtask of & ≥ 1 dòng hợp lệ", w=212, h=48, x=L1M)
    d.n("d2", "decision", 1, 352, x=L1M)
    d.n("e2", "action", 1, 352, "Trả 422: trùng đích ghép /\nkhông có dòng nào hợp lệ", w=190, h=46, x=L1R)
    d.n("ff2", "flow_final", 1, 412, x=L1R)

    d.n("db1", "action", 2, 446, "1 lô: tạo việc hợp lệ (source=csv),\ntạo section mới & ghi 'imported'", w=224, h=50, x=L2)
    d.n("ds1", "datastore", 2, 522, "tasks, fields, audit_logs", w=196, h=42, x=L2)

    d.n("a5", "action", 0, 588, "Mở List kèm toast 'n tasks\nimported · Undo' (gỡ ở Activity)", w=208, h=48, x=L0)
    d.n("end", "final", 0, 656, x=L0)

    d.e("init", "a1")
    d.e("a1", "a2", sp="right", dp="left")
    d.e("a2", "d1")
    d.e("d1", "e1", "[Tệp sai]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "a3", "[Đọc được]", sp="left", dp="top", gseg=0, gt=0.45, gdy=-11)
    d.e("a3", "a4", sp="right", dp="left")
    d.e("a4", "d2")
    d.e("d2", "e2", "[Không hợp lệ]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e2", "ff2")
    d.e("d2", "db1", "[Hợp lệ]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db1", "ds1")
    d.e("ds1", "a5", sp="bottom", dp="right")
    d.e("a5", "end")
    return d


# ==============================================================================
# MODULE 14: MCP SERVER CHO TRỢ LÝ AI (7 UC)
# ==============================================================================

def uc14_01() -> ActivityDiagram:
    d = _d4("Người dùng", "Ứng dụng MCP")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Thêm địa chỉ /mcp của Kairo\nvào ứng dụng AI (Claude…)", w=204, h=48, x=L0)
    d.n("a_ext1", "action", 3, 96, "Đọc .well-known & gọi\nPOST /oauth/register (DCR)", w=196, h=48, x=L3)

    d.n("a2", "action", 1, 176, "Kiểm redirect_uri thuộc danh\nsách cho phép & ≤ 10 lần/phút", w=210, h=48, x=L1M)
    d.n("d1", "decision", 1, 256, x=L1M)
    d.n("e1", "action", 1, 256, "Từ chối đăng ký / trả 429\n(tên miền ngoài danh sách)", w=190, h=46, x=L1R)
    d.n("ff1", "flow_final", 1, 316, x=L1R)

    d.n("a3", "action", 0, 350, "Đăng nhập (nếu cần), xem màn\nAllow access & chọn Allow / Deny", w=214, h=50, x=L0)
    d.n("d2", "decision", 1, 350, x=L1M)
    d.n("e2", "action", 1, 428, "Không cấp quyền &\nquay lại ứng dụng MCP", w=180, h=44, x=L1R)
    d.n("ff2", "flow_final", 1, 486, x=L1R)

    d.n("db1", "action", 2, 514, "Cấp mã đổi access token (1h)\n& refresh token (90 ngày)", w=212, h=48, x=L2)
    d.n("ds1", "datastore", 2, 586, "oauth_clients,\noauth_access_tokens", w=196, h=48, x=L2)

    d.n("a_ext2", "action", 3, 586, "Nhận chìa OAuth (scope\nmcp:use) & sẵn sàng gọi tool", w=200, h=48, x=L3)
    d.n("end", "final", 3, 654, x=L3)

    d.e("init", "a1")
    d.e("a1", "a_ext1", sp="right", dp="left")
    d.e("a_ext1", "a2", sp="bottom", dp="right")
    d.e("a2", "d1")
    d.e("d1", "e1", "[Từ chối]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "a3", "[Hợp lệ]", sp="left", dp="top", gseg=0, gt=0.45, gdy=-11)
    d.e("a3", "d2", sp="right", dp="left")
    d.e("d2", "e2", "[Bấm Deny]", sp="right", dp="top", gt=0.48, gdy=-11)
    d.e("e2", "ff2")
    d.e("d2", "db1", "[Bấm Allow]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db1", "ds1")
    d.e("ds1", "a_ext2", sp="right", dp="left")
    d.e("a_ext2", "end")
    return d


def uc14_02() -> ActivityDiagram:
    d = _d3("Ứng dụng MCP")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Gọi tools/list (47 tool) hoặc gọi\n1 tool đọc/ghi kèm tham số JSON", w=214, h=50, x=L0)
    d.n("a2", "action", 1, 96, "Kiểm OAuth, scope mcp:use,\ntài khoản mở & throttle 120/phút", w=214, h=50, x=L1M)
    d.n("d1", "decision", 1, 180, x=L1M)
    d.n("e1", "action", 1, 180, "Trả 401 (hết hạn) / 403 (khóa)\nhoặc 429 (quá 120 lần/phút)", w=198, h=46, x=L1R)
    d.n("ff1", "flow_final", 1, 240, x=L1R)

    d.n("a3", "action", 1, 298, "Validate & chạy Policy / Service\ncó sẵn (lô 1–50 có savepoint)", w=214, h=48, x=L1M)
    d.n("d2", "decision", 1, 378, x=L1M)
    d.n("e2", "action", 1, 378, "Trả lỗi tool gọn (không đủ\nquyền → gộp như không tồn tại)", w=202, h=46, x=L1R)
    d.n("ff2", "flow_final", 1, 438, x=L1R)

    d.n("db1", "action", 2, 472, "Đọc / ghi CSDL trong 1 batch\n(mỗi mục 1 savepoint) & ghi log", w=220, h=48, x=L2)
    d.n("ds1", "datastore", 2, 546, "tasks, projects, pages,\nfields, views, audit_logs", w=206, h=48, x=L2)

    d.n("a4", "action", 1, 614, "Trả JSON có cấu trúc (kèm\nbatch_id, warnings & truncated)", w=214, h=48, x=L1M)
    d.n("a5", "action", 0, 614, "Nhận kết quả (coi nội dung người\nviết là dữ liệu — BR14.09)", w=214, h=48, x=L0)
    d.n("end", "final", 0, 682, x=L0)

    d.e("init", "a1")
    d.e("a1", "a2", sp="right", dp="left")
    d.e("a2", "d1")
    d.e("d1", "e1", "[Lỗi xác thực / hạn]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "a3", "[Hợp lệ]", gt=0.46, gdx=8)
    d.e("a3", "d2")
    d.e("d2", "e2", "[Sai / không quyền]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e2", "ff2")
    d.e("d2", "db1", "[Được phép]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db1", "ds1")
    d.e("ds1", "a4", sp="bottom", dp="right")
    d.e("a4", "a5", sp="left", dp="right")
    d.e("a5", "end")
    return d


def uc14_03() -> ActivityDiagram:
    d = _d3("Ứng dụng MCP")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Gọi tool undo kèm batch_id\ntheo yêu cầu người dùng", w=198, h=48, x=L0)
    d.n("a2", "action", 1, 96, "Kiểm chủ lô, hạn ≤ 10 phút,\nkhông phải lô Import & quyền sửa", w=218, h=48, x=L1M)
    d.n("d1", "decision", 1, 176, x=L1M)
    d.n("e1", "action", 1, 176, "Trả 403: quá 10p / sai chủ /\nlô Import chỉ gỡ trên web", w=198, h=46, x=L1R)
    d.n("ff1", "flow_final", 1, 236, x=L1R)

    d.n("a3", "action", 1, 294, "Kiểm có bất kỳ thay đổi nào sau\nlô (kể cả của chính người dùng)", w=214, h=48, x=L1M)
    d.n("d2", "decision", 1, 374, x=L1M)
    d.n("e2", "action", 1, 374, "Trả 409: đã có sửa sau lô,\ngợi ý dùng History/Trash web", w=194, h=46, x=L1R)
    d.n("ff2", "flow_final", 1, 434, x=L1R)

    d.n("db1", "action", 2, 468, "Đảo ngược từng dòng trong lô\n(mới nhất trước) & ghi restored", w=216, h=48, x=L2)
    d.n("ds1", "datastore", 2, 540, "audit_logs, tasks, pages,\nfields, time_blocks", w=206, h=48, x=L2)

    d.n("a4", "action", 0, 540, "Nhận kết quả đã hoàn tác lô", w=194, h=44, x=L0)
    d.n("end", "final", 0, 606, x=L0)

    d.e("init", "a1")
    d.e("a1", "a2", sp="right", dp="left")
    d.e("a2", "d1")
    d.e("d1", "e1", "[Từ chối]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "a3", "[Đạt điều kiện]", gt=0.46, gdx=8)
    d.e("a3", "d2")
    d.e("d2", "e2", "[Bị sửa xen]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e2", "ff2")
    d.e("d2", "db1", "[Chưa thay đổi]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db1", "ds1")
    d.e("ds1", "a4", sp="left", dp="right")
    d.e("a4", "end")
    return d


def uc14_04() -> ActivityDiagram:
    d = _d4("Chủ dự án / MCP", "Mailgun")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Bước 1: Gọi update_project\n(add_members / member_roles)", w=206, h=48, x=L0)
    d.n("a2", "action", 1, 96, "Kiểm Chủ dự án, không đổi gì;\nsinh confirm_token (Cache 10p)", w=210, h=48, x=L1M)
    d.n("obj1", "object", 1, 162, "Bản xem trước + confirm_token", w=204, h=32, x=L1M)

    d.n("a3", "action", 0, 228, "Người dùng duyệt bản xem trước;\nBước 2: gọi lại kèm confirm_token", w=214, h=50, x=L0)
    d.n("a4", "action", 1, 228, "Kiểm mã khớp băm tham số, dùng\n1 lần & hạn mức ≤ 30 người/ngày", w=214, h=50, x=L1M)
    d.n("d1", "decision", 1, 310, x=L1M)
    d.n("e1", "action", 1, 310, "Từ chối: mã sai / hết hạn /\nsai tham số / quá 30 người", w=194, h=46, x=L1R)
    d.n("ff1", "flow_final", 1, 370, x=L1R)

    d.n("db1", "action", 2, 404, "Thêm thành viên / tạo lời mời 7d\n/ đổi vai trò & ghi nhật ký", w=220, h=48, x=L2)
    d.n("ds1", "datastore", 2, 478, "project_members,\nproject_invitations, audit_logs", w=216, h=48, x=L2)
    d.n("sig1", "send_signal", 3, 404, "Gửi email 'added'\nhoặc thư mời 7 ngày", w=186, h=46, x=L3)

    d.n("a5", "action", 0, 548, "Nhận kết quả chi tiết + batch_id", w=204, h=44, x=L0)
    d.n("end", "final", 0, 614, x=L0)

    d.e("init", "a1")
    d.e("a1", "a2", sp="right", dp="left")
    d.e("a2", "obj1")
    d.e("obj1", "a3", sp="bottom", dp="top")
    d.e("a3", "a4", sp="right", dp="left")
    d.e("a4", "d1")
    d.e("d1", "e1", "[Lỗi xác nhận]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "db1", "[Hợp lệ]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db1", "ds1")
    d.e("db1", "sig1", sp="right", dp="left")
    d.e("sig1", "a5", sp="bottom", dp="right")
    d.e("a5", "end")
    return d


def uc14_05() -> ActivityDiagram:
    d = _d3("Ứng dụng MCP / Người dùng")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Agent gọi get_page lấy Markdown\nvà chọn tạo bản mới / append", w=210, h=48, x=L0)
    d.n("d0", "decision", 1, 96, x=L1M)

    # Nhánh append (update_page)
    d.n("a_app", "action", 1, 174, "Kiểm không ai đang mở sửa\n(BR10.02) & ghi thêm cuối page", w=206, h=48, x=L1R)
    d.n("db_app", "action", 2, 174, "Cập nhật nội dung & tách mốc\npage_versions", w=206, h=46, x=L2)
    d.n("ds_app", "datastore", 2, 244, "pages, page_versions", w=178, h=42, x=L2)

    # Nhánh tạo bản mới based_on -> duyệt -> delete_page replaced_by
    d.n("a2", "action", 1, 250, "create_page(based_on=cũ): lọc\nMarkdown ≤ 60k, ảnh Kairo", w=210, h=48, x=L1M)
    d.n("db1", "action", 2, 322, "Tạo page mới (based_on_id) cùng\nnơi chứa, category & ảnh chép", w=220, h=48, x=L2)
    d.n("ds1", "datastore", 2, 394, "pages, page_versions, attachments", w=220, h=42, x=L2)

    d.n("a3", "action", 0, 456, "Người dùng duyệt bản mới trên\nweb & bảo xóa bản cũ", w=206, h=48, x=L0)
    d.n("a4", "action", 1, 456, "delete_page(replaced_by=mới):\nkiểm đúng bản tạo từ based_on", w=210, h=48, x=L1M)
    d.n("d1", "decision", 1, 536, x=L1M)
    d.n("e1", "action", 1, 536, "Từ chối: sai replaced_by\nhoặc là biên bản cuộc họp", w=188, h=46, x=L1R)
    d.n("ff1", "flow_final", 1, 596, x=L1R)

    d.n("db2", "action", 2, 628, "1 lô: đưa bản cũ vào Trash,\nchuyển link đính kèm & tab ghim", w=220, h=48, x=L2)
    d.n("ds2", "datastore", 2, 700, "pages, attachments, views,\naudit_logs", w=206, h=48, x=L2)

    d.n("m1", "merge", 1, 768, x=L1M)
    d.n("a5", "action", 0, 768, "Hoàn tất cập nhật tài liệu &\ntrả batch_id (Undo trong 10p)", w=206, h=48, x=L0)
    d.n("end", "final", 0, 836, x=L0)

    d.e("init", "a1")
    d.e("a1", "d0", sp="right", dp="left")
    d.e("d0", "a_app", "[update_page append]", sp="right", dp="top", gt=0.48, gdy=-11)
    d.e("a_app", "db_app", sp="right", dp="left")
    d.e("db_app", "ds_app")
    d.e("ds_app", "m1", sp="right", dp="right", via_x=d.lane_x[2] + 276)

    d.e("d0", "a2", "[Tạo bản mới]", gt=0.45, gdx=8)
    d.e("a2", "db1", sp="bottom", dp="left")
    d.e("db1", "ds1")
    d.e("ds1", "a3", sp="bottom", dp="top",
        waypoints=[(d.lane_center(2, L2), d.content_top + 422), (d.lane_center(0, L0), d.content_top + 422)])
    d.e("a3", "a4", sp="right", dp="left")
    d.e("a4", "d1")
    d.e("d1", "e1", "[Từ chối]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "db2", "[Hợp lệ]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db2", "ds2")
    d.e("ds2", "m1", sp="bottom", dp="top")
    d.e("m1", "a5", sp="left", dp="right")
    d.e("a5", "end")
    return d


def uc14_06() -> ActivityDiagram:
    d = _d3("Người dùng / MCP")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Chọn slash prompt (plan_my_day,\nweekly_review, meeting_to_tasks,\nproject_report) kèm tham số", w=214, h=58, x=L0)
    d.n("a2", "action", 1, 96, "Kiểm OAuth & kiểm tham số chỉ\nnhận kiểu ngày / số hợp lệ", w=210, h=48, x=L1M)
    d.n("d1", "decision", 1, 178, x=L1M)
    d.n("e1", "action", 1, 178, "Trả lỗi tham số thiếu /\nsai định dạng (422)", w=180, h=44, x=L1R)
    d.n("ff1", "flow_final", 1, 236, x=L1R)

    d.n("a3", "action", 1, 272, "Dựng kịch bản hướng dẫn thứ tự\ngọi tool & nhắc hỏi trước khi ghi", w=216, h=48, x=L1M)
    d.n("obj1", "object", 1, 336, "Kịch bản Prompt (read-only)", w=198, h=32, x=L1M)
    d.n("a4", "action", 0, 336, "Agent lần lượt gọi các tool đọc\ntheo kịch bản (UC14.02)", w=206, h=48, x=L0)
    d.n("db1", "action", 2, 412, "Truy vấn lịch, việc, meeting hoặc\nbáo cáo dự án qua các tool đọc", w=220, h=48, x=L2)
    d.n("ds1", "datastore", 2, 484, "tasks, time_blocks, meetings,\nprojects, audit_logs", w=206, h=48, x=L2)

    d.n("a5", "action", 0, 484, "Trình bày kết quả & hỏi xác\nnhận trước mọi thao tác ghi", w=214, h=50, x=L0)
    d.n("end", "final", 0, 554, x=L0)

    d.e("init", "a1")
    d.e("a1", "a2", sp="right", dp="left")
    d.e("a2", "d1")
    d.e("d1", "e1", "[Sai tham số]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "a3", "[Hợp lệ]", gt=0.45, gdx=8)
    d.e("a3", "obj1")
    d.e("obj1", "a4", sp="left", dp="right")
    d.e("a4", "db1", sp="bottom", dp="left")
    d.e("db1", "ds1")
    d.e("ds1", "a5", sp="left", dp="right")
    d.e("a5", "end")
    return d


def uc14_07() -> ActivityDiagram:
    d = _d3("Người dùng")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Mở Settings › Integrations ›\nAuthorized integrations", w=204, h=48, x=L0)
    d.n("db1", "action", 2, 96, "Liệt kê ứng dụng còn chìa dùng\nđược (ngày kết nối, lần dùng cuối)", w=224, h=48, x=L2)
    d.n("ds1", "datastore", 2, 166, "oauth_clients,\noauth_access_tokens", w=196, h=48, x=L2)

    d.n("a2", "action", 0, 232, "Bấm Disconnect ở ứng dụng\ncần ngắt kết nối", w=204, h=48, x=L0)
    d.n("a3", "action", 1, 232, "Kiểm ứng dụng thuộc người đăng\nnhập & còn chìa đang hoạt động", w=214, h=48, x=L1M)
    d.n("d1", "decision", 1, 312, x=L1M)
    d.n("e1", "action", 1, 312, "Trả 404: không thuộc mình\nhoặc đã thu hồi trước đó", w=186, h=46, x=L1R)
    d.n("ff1", "flow_final", 1, 372, x=L1R)

    d.n("db2", "action", 2, 404, "Thu hồi mọi access token, refresh\ntoken & auth code chưa dùng", w=220, h=48, x=L2)
    d.n("ds2", "datastore", 2, 478, "oauth_access_tokens,\noauth_refresh_tokens, oauth_auth_codes", w=232, h=48, x=L2)

    d.n("a4", "action", 0, 478, "Mất quyền ngay & hiện toast\n'App disconnected'", w=198, h=46, x=L0)
    d.n("end", "final", 0, 546, x=L0)

    d.e("init", "a1")
    d.e("a1", "db1", sp="right", dp="left")
    d.e("db1", "ds1")
    d.e("ds1", "a2", sp="bottom", dp="top",
        waypoints=[(d.lane_center(2, L2), d.content_top + 196), (d.lane_center(0, L0), d.content_top + 196)])
    d.e("a2", "a3", sp="right", dp="left")
    d.e("a3", "d1")
    d.e("d1", "e1", "[Không tìm thấy]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "db2", "[Hợp lệ]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db2", "ds2")
    d.e("ds2", "a4", sp="left", dp="right")
    d.e("a4", "end")
    return d


# ==============================================================================
# MODULE 15: LỊCH SỬ VÀ KHÔI PHỤC (4 UC)
# ==============================================================================

def uc15_01() -> ActivityDiagram:
    d = _d3("Người dùng")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Bấm Undo trên toast (10s) hoặc\nCtrl+Z (hiệu lực 60s — BR15.06)", w=212, h=48, x=L0)
    d.n("d0", "decision", 1, 96, x=L1M)

    # Nhánh Undo cục bộ trình duyệt (sửa loạt / kéo thả)
    d.n("a_loc", "action", 1, 174, "Gửi lại PATCH giá trị cũ\ntừ trình duyệt (undoable)", w=204, h=48, x=L1R)

    # Nhánh POST /undo/{batch}
    d.n("a2", "action", 1, 244, "Kiểm chủ lô, hạn ≤ 60 giây,\nquyền Biên tập & không ai sửa xen", w=218, h=48, x=L1M)
    d.n("d1", "decision", 1, 324, x=L1M)
    d.n("e1", "action", 1, 324, "Trả 403 (quá hạn/quyền) /\n409 (người khác sửa xen) / 422", w=198, h=46, x=L1R)
    d.n("ff1", "flow_final", 1, 384, x=L1R)

    d.n("db1", "action", 2, 418, "Giao dịch: đảo từng dòng lô (khôi\nphục, hoàn trả khối giờ, xóa lặp)", w=224, h=50, x=L2)
    d.n("ds1", "datastore", 2, 492, "audit_logs, tasks, time_blocks,\nfields, inbox_notifications", w=214, h=48, x=L2)

    d.n("m1", "merge", 1, 560, x=L1M)
    d.n("a3", "action", 0, 560, "Tải lại trạng thái cũ &\nhiện toast 'Undone / Restored'", w=212, h=48, x=L0)
    d.n("end", "final", 0, 628, x=L0)

    d.e("init", "a1")
    d.e("a1", "d0", sp="right", dp="left")
    d.e("d0", "a_loc", "[Sửa loạt / Kéo thả]", sp="right", dp="top", gt=0.48, gdy=-11)
    d.e("a_loc", "m1", sp="right", dp="right", via_x=d.lane_x[1] + 498)

    d.e("d0", "a2", "[Lô /undo/{batch}]", gt=0.45, gdx=-10, ga="end")
    d.e("a2", "d1")
    d.e("d1", "e1", "[Từ chối]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "db1", "[Hợp lệ]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db1", "ds1")
    d.e("ds1", "m1", sp="bottom", dp="top")
    d.e("m1", "a3", sp="left", dp="right")
    d.e("a3", "end")
    return d


def uc15_02() -> ActivityDiagram:
    d = _d3("Người dùng")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Mở All activity (việc) hoặc\nmodal Version history (Page/họp)", w=210, h=48, x=L0)
    d.n("db1", "action", 2, 96, "Nạp nhật ký cũ → mới / danh sách\npage_versions (tải lười nội dung)", w=224, h=48, x=L2)
    d.n("ds1", "datastore", 2, 166, "audit_logs, page_versions,\ncomments", w=206, h=48, x=L2)

    d.n("a2", "action", 0, 234, "Chọn mốc cũ & bấm Restore this\nvalue / Restore this version", w=208, h=48, x=L0)
    d.n("a3", "action", 1, 234, "Kiểm quyền Biên tập, dự án chưa\nlưu trữ & tính hợp lệ giá trị cũ", w=214, h=48, x=L1M)
    d.n("d1", "decision", 1, 314, x=L1M)
    d.n("e1", "action", 1, 314, "Trả 403/422 (hết hợp lệ)\nhoặc 409 hỏi xác nhận", w=196, h=48, x=L1R)
    d.n("ff1", "flow_final", 1, 376, x=L1R)

    d.n("db2", "action", 2, 412, "Đặt lại trường qua TaskService /\ntách phiên bản Page mới (giữ cũ)", w=224, h=50, x=L2)
    d.n("ds2", "datastore", 2, 486, "tasks, pages, page_versions,\naudit_logs", w=210, h=48, x=L2)

    d.n("a4", "action", 0, 486, "Cập nhật giá trị / nội dung mới\nvà ghi dòng lịch sử khôi phục", w=206, h=48, x=L0)
    d.n("end", "final", 0, 554, x=L0)

    d.e("init", "a1")
    d.e("a1", "db1", sp="right", dp="left")
    d.e("db1", "ds1")
    d.e("ds1", "a2", sp="bottom", dp="top",
        waypoints=[(d.lane_center(2, L2), d.content_top + 196), (d.lane_center(0, L0), d.content_top + 196)])
    d.e("a2", "a3", sp="right", dp="left")
    d.e("a3", "d1")
    d.e("d1", "e1", "[Lỗi /\ncần xác nhận]", sp="right", dp="left", gt=0.48, gdy=-17)
    d.e("e1", "ff1")
    d.e("d1", "db2", "[Hợp lệ]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db2", "ds2")
    d.e("ds2", "a4", sp="left", dp="right")
    d.e("a4", "end")
    return d


def uc15_03() -> ActivityDiagram:
    d = _d3("Thành viên / Chủ dự án")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Bấm nút Activity ở đầu dự án\n(hoặc 'Activity of X' ở Dashboard)", w=214, h=48, x=L0)
    d.n("a2", "action", 1, 96, "Kiểm quyền thành viên dự án\n(GET /projects/{id}/activity)", w=206, h=48, x=L1M)
    d.n("d1", "decision", 1, 174, x=L1M)
    d.n("e1", "action", 1, 174, "Trả 403: không phải thành viên", w=190, h=42, x=L1R)
    d.n("ff1", "flow_final", 1, 232, x=L1R)

    d.n("db1", "action", 2, 266, "Đọc 50 dòng nhật ký mới nhất\n(lọc theo ?user= nếu có)", w=212, h=48, x=L2)
    d.n("ds1", "datastore", 2, 338, "audit_logs, tasks, pages,\nmessages", w=206, h=48, x=L2)

    d.n("a3", "action", 0, 408, "Xem nhóm theo ngày, bấm đối tượng\nhoặc bấm Restore / Undo import", w=214, h=50, x=L0)
    d.n("d2", "decision", 1, 408, x=L1M)
    d.n("a_open", "action", 1, 488, "Mở panel việc / Documents /\nMessages (mục xóa hẳn chỉ xem)", w=208, h=48, x=L1M)

    d.n("db2", "action", 2, 488, "Chủ dự án Restore mục xóa hoặc\nUndo import (ghi import_undone)", w=220, h=48, x=L2)
    d.n("ds2", "datastore", 2, 560, "tasks, fields, audit_logs", w=196, h=42, x=L2)

    d.n("m1", "merge", 1, 624, x=L1M)
    d.n("a4", "action", 0, 624, "Cập nhật dòng Activity &\nhiện đối tượng tương ứng", w=198, h=48, x=L0)
    d.n("end", "final", 0, 692, x=L0)

    d.e("init", "a1")
    d.e("a1", "a2", sp="right", dp="left")
    d.e("a2", "d1")
    d.e("d1", "e1", "[Không quyền]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "db1", "[Hợp lệ]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db1", "ds1")
    d.e("ds1", "a3", sp="bottom", dp="top",
        waypoints=[(d.lane_center(2, L2), d.content_top + 370), (d.lane_center(0, L0), d.content_top + 370)])
    d.e("a3", "d2", sp="right", dp="left")
    d.e("d2", "a_open", "[Bấm mở mục]", gt=0.45, gdx=8)
    d.e("a_open", "m1")
    d.e("d2", "db2", "[Restore / Undo import]", sp="right", dp="top", gt=0.48, gdy=-11)
    d.e("db2", "ds2")
    d.e("ds2", "m1", sp="bottom", dp="right")
    d.e("m1", "a4", sp="left", dp="right")
    d.e("a4", "end")
    return d


def uc15_04() -> ActivityDiagram:
    d = _d3("Người dùng / Bộ lập lịch")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Mở nút Trash (xem / Restore)\nhoặc Bộ lập lịch chạy trash:purge", w=214, h=48, x=L0)
    d.n("d0", "decision", 1, 96, x=L1M)

    # Nhánh cron trash:purge mỗi ngày
    d.n("te1", "time_event", 1, 174, "Mỗi ngày\n(quá 30 ngày)", x=L1R, lpos="bottom")
    d.n("db_p", "action", 2, 174, "Xóa hẳn mục > 30 ngày + tệp đĩa\n(giữ nguyên dòng audit_logs)", w=220, h=48, x=L2)
    d.n("ds_p", "datastore", 2, 246, "attachments, comments, pages,\ntasks, projects, calendar_sources", w=224, h=48, x=L2)
    d.n("ff_p", "flow_final", 2, 300, x=L2)

    # Nhánh người dùng xem & Restore
    d.n("db1", "action", 2, 360, "Liệt kê mục do chính mình xóa\n(ẩn mục con có nơi chứa ở Trash)", w=224, h=48, x=L2)
    d.n("ds1", "datastore", 2, 430, "audit_logs, tasks, projects,\npages, messages, attachments", w=220, h=48, x=L2)

    d.n("a2", "action", 0, 496, "Xem chi tiết chỉ đọc hoặc\nbấm Restore một mục đã xóa", w=206, h=48, x=L0)
    d.n("a3", "action", 1, 496, "Kiểm nơi chứa chưa ở Trash, dự\nán chưa lưu trữ & quyền Biên tập", w=216, h=48, x=L1M)
    d.n("d1", "decision", 1, 576, x=L1M)
    d.n("e1", "action", 1, 576, "Trả 403/422: nơi chứa ở Trash\n/ mất quyền / trùng khóa", w=206, h=48, x=L1R)
    d.n("ff1", "flow_final", 1, 638, x=L1R)

    d.n("db2", "action", 2, 670, "Khôi phục cả lô xóa kèm (về\nsection cũ/đầu, bỏ người đã rời)", w=222, h=48, x=L2)
    d.n("ds2", "datastore", 2, 744, "tasks, projects, pages,\nattachments, audit_logs", w=206, h=48, x=L2)

    d.n("a4", "action", 0, 744, "Mục trở lại đúng vị trí cũ &\ndanh sách Trash cập nhật", w=202, h=48, x=L0)
    d.n("end", "final", 0, 812, x=L0)

    d.e("init", "a1")
    d.e("a1", "d0", sp="right", dp="left")
    d.e("d0", "te1", "[trash:purge]", sp="right", dp="top", gt=0.48, gdy=-11)
    d.e("te1", "db_p", sp="right", dp="left")
    d.e("db_p", "ds_p")
    d.e("ds_p", "ff_p")

    d.e("d0", "db1", "[Mở Trash]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db1", "ds1")
    d.e("ds1", "a2", sp="bottom", dp="top",
        waypoints=[(d.lane_center(2, L2), d.content_top + 462), (d.lane_center(0, L0), d.content_top + 462)])
    d.e("a2", "a3", sp="right", dp="left")
    d.e("a3", "d1")
    d.e("d1", "e1", "[Bị chặn]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "db2", "[Hợp lệ]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db2", "ds2")
    d.e("ds2", "a4", sp="left", dp="right")
    d.e("a4", "end")
    return d


# ==============================================================================
# MODULE 16: QUẢN TRỊ HỆ THỐNG (2 UC)
# ==============================================================================

def uc16_01() -> ActivityDiagram:
    d = _d3("Quản trị viên")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Mở Admin console › Users: tìm/lọc\n(25 dòng/trang) & chọn Lock/Unlock", w=216, h=50, x=L0)
    d.n("a2", "action", 1, 96, "Kiểm middleware admin (role=admin)\n& lockForUpdate các admin mở", w=216, h=50, x=L1M)
    d.n("d1", "decision", 1, 180, x=L1M)
    d.n("e1", "action", 1, 180, "Trả 403 / 422: không phải admin,\ntự khóa mình / khóa admin cuối", w=202, h=48, x=L1R)
    d.n("ff1", "flow_final", 1, 242, x=L1R)

    d.n("d2", "decision", 1, 300, x=L1M)
    # Nhánh Chỉ định Timesheet reviewer / Chuyển chủ dự án của TK khóa
    d.n("db_sub", "action", 2, 300, "Cập nhật timesheet_reviewer_id\nhoặc chuyển Chủ dự án (UC03.06)", w=220, h=48, x=L2)
    d.n("ds_sub", "datastore", 2, 372, "users, project_members,\naudit_logs", w=206, h=48, x=L2)

    # Nhánh Khóa / Mở khóa tài khoản
    d.n("fork1", "fork", 1, 444, w=340, h=6, x=0.50)
    d.n("a3a", "action", 1, 510, "Xóa toàn bộ sessions đang mở\n(chặn web, MCP, cron, email)", w=196, h=48, x=0.25)
    d.n("db1", "action", 2, 510, "Cập nhật users.is_locked &\nghi nhật ký locked / unlocked", w=212, h=48, x=L2)
    d.n("ds1", "datastore", 2, 582, "users, sessions, audit_logs", w=200, h=42, x=L2)
    d.n("join1", "join", 1, 640, w=340, h=6, x=0.50)

    d.n("m1", "merge", 1, 704, x=L1M)
    d.n("a4", "action", 0, 704, "Hiện trạng thái Active / Locked\nvà toast xác nhận thao tác", w=206, h=48, x=L0)
    d.n("end", "final", 0, 772, x=L0)

    d.e("init", "a1")
    d.e("a1", "a2", sp="right", dp="left")
    d.e("a2", "d1")
    d.e("d1", "e1", "[Từ chối]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "d2", "[Hợp lệ]", gt=0.46, gdx=8)

    d.e("d2", "db_sub", "[Đổi Reviewer / Chủ]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("db_sub", "ds_sub")
    d.e("ds_sub", "m1", sp="right", dp="right", via_x=d.lane_x[2] + 276)

    d.e("d2", "fork1", "[Lock / Unlock]", dp="top:auto", gt=0.45, gdx=8)
    d.e("fork1", "a3a", sp="bottom:auto")
    d.e("fork1", "db1", sp="right", dp="top")
    d.e("db1", "ds1")
    d.e("a3a", "join1", dp="top:auto")
    d.e("ds1", "join1", sp="bottom", dp="right")
    d.e("join1", "m1", sp="bottom:auto")
    d.e("m1", "a4", sp="left", dp="right")
    d.e("a4", "end")
    return d


def uc16_02() -> ActivityDiagram:
    d = _d3("Quản trị viên")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Mở Admin console › Audit log;\nchọn bộ lọc User, Action, From–To", w=216, h=50, x=L0)
    d.n("a2", "action", 1, 96, "Kiểm quyền quản trị (admin)\n& kiểm định dạng bộ lọc ngày", w=206, h=48, x=L1M)
    d.n("d1", "decision", 1, 178, x=L1M)
    d.n("e1", "action", 1, 178, "Trả 403 (không phải admin)\nhoặc 422 (To < From / ngày sai)", w=198, h=46, x=L1R)
    d.n("ff1", "flow_final", 1, 238, x=L1R)

    d.n("db1", "action", 2, 272, "Chỉ SELECT cột siêu dữ liệu\n(không đọc old/new_values — BR16.02)", w=230, h=50, x=L2)
    d.n("ds1", "datastore", 2, 348, "audit_logs (chỉ đọc siêu dữ liệu)", w=218, h=42, x=L2)

    d.n("a3", "action", 1, 414, "Phân trang 25 dòng/trang (mới\nnhất trước), đổi giờ theo múi giờ", w=214, h=48, x=L1M)
    d.n("a4", "action", 0, 414, "Xem bảng Audit log chỉ đọc\n(không lộ nội dung công việc)", w=206, h=48, x=L0)
    d.n("end", "final", 0, 482, x=L0)

    d.e("init", "a1")
    d.e("a1", "a2", sp="right", dp="left")
    d.e("a2", "d1")
    d.e("d1", "e1", "[Lỗi]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "db1", "[Hợp lệ]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db1", "ds1")
    d.e("ds1", "a3", sp="bottom", dp="right")
    d.e("a3", "a4", sp="left", dp="right")
    d.e("a4", "end")
    return d


DIAGRAMS = {
    ("UC13.01", "Them_sua_xoa_nguon_lich"): uc13_01,
    ("UC13.02", "Dong_bo_nguon_lich"): uc13_02,
    ("UC13.03", "Chuyen_su_kien_thanh_viec"): uc13_03,
    ("UC13.04", "Ket_noi_Google"): uc13_04,
    ("UC13.05", "Chuyen_nguon_iCal_sang_Google_API"): uc13_05,
    ("UC13.06", "Hien_han_tren_Google_Calendar"): uc13_06,
    ("UC13.07", "Dang_ky_lich_ke_hoach"): uc13_07,
    ("UC13.08", "Nhan_email_thanh_viec"): uc13_08,
    ("UC13.09", "Quan_ly_dia_chi_nhan_email"): uc13_09,
    ("UC13.10", "Gan_tep_Google_Drive"): uc13_10,
    ("UC13.11", "Xuat_danh_sach_viec_CSV"): uc13_11,
    ("UC13.12", "Nhap_viec_tu_CSV"): uc13_12,
    ("UC14.01", "Ket_noi_ung_dung_AI"): uc14_01,
    ("UC14.02", "Agent_doc_ghi_du_lieu"): uc14_02,
    ("UC14.03", "Hoan_tac_thao_tac_agent"): uc14_03,
    ("UC14.04", "Them_thanh_vien_qua_agent"): uc14_04,
    ("UC14.05", "Cap_nhat_tai_lieu_bang_page_moi"): uc14_05,
    ("UC14.06", "Dung_prompt_co_san"): uc14_06,
    ("UC14.07", "Ngat_ket_noi_ung_dung"): uc14_07,
    ("UC15.01", "Hoan_tac_Undo"): uc15_01,
    ("UC15.02", "Lich_su_khoi_phuc_gia_tri"): uc15_02,
    ("UC15.03", "Xem_Activity_cua_du_an"): uc15_03,
    ("UC15.04", "Trash_khoi_phuc"): uc15_04,
    ("UC16.01", "Quan_ly_khoa_mo_khoa_tai_khoan"): uc16_01,
    ("UC16.02", "Xem_nhat_ky_thao_tac"): uc16_02,
}
