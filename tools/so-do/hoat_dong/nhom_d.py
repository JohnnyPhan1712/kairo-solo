# -*- coding: utf-8 -*-
"""Nhóm D: Module 09 (Trao đổi), 10 (Tài liệu), 11 (Cuộc họp), 12 (Thông báo) — 15 UC."""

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
# MODULE 09: TRAO ĐỔI (2 UC)
# ==============================================================================

def uc09_01() -> ActivityDiagram:
    d = _d3("Thành viên dự án")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Mở tab Comments của việc:\nviết, @mention, sửa hoặc xóa", w=206, h=48, x=L0)
    d.n("a2", "action", 1, 96, "Kiểm Commenter trở lên, việc\nthuộc dự án chưa lưu trữ", w=206, h=48, x=L1M)
    d.n("d1", "decision", 1, 176, x=L1M)
    d.n("e1", "action", 1, 176, "Trả 403: Chỉ xem, việc cá nhân\nhoặc dự án đã lưu trữ", w=194, h=46, x=L1R)
    d.n("ff1", "flow_final", 1, 236, x=L1R)

    d.n("a3", "action", 1, 294, "Lọc HTML (Html::safe), kiểm\nkhông rỗng & lọc @ thành viên", w=210, h=48, x=L1M)
    d.n("d2", "decision", 1, 374, x=L1M)
    d.n("e2", "action", 1, 374, "Trả 422: nội dung rỗng\n('Write something first.')", w=186, h=46, x=L1R)
    d.n("ff2", "flow_final", 1, 434, x=L1R)

    d.n("db1", "action", 2, 468, "Lưu / sửa (edited_at) / xóa mềm\nbình luận & tự thêm collaborator", w=220, h=48, x=L2)
    d.n("ds1", "datastore", 2, 542, "comments, task_collaborators,\nmention_logs, inbox_notifications", w=224, h=48, x=L2)

    d.n("a4", "action", 1, 610, "Tạo Inbox mention/comment cho\nngười liên quan & trả dữ liệu", w=210, h=48, x=L1M)
    d.n("a5", "action", 0, 610, "Hiện bình luận cuối danh sách\n(hoặc toast Undo khi xóa)", w=206, h=48, x=L0)
    d.n("end", "final", 0, 678, x=L0)

    d.e("init", "a1")
    d.e("a1", "a2", sp="right", dp="left")
    d.e("a2", "d1")
    d.e("d1", "e1", "[Không quyền]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "a3", "[Được phép]", gt=0.45, gdx=8)
    d.e("a3", "d2")
    d.e("d2", "e2", "[Rỗng]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e2", "ff2")
    d.e("d2", "db1", "[Hợp lệ]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db1", "ds1")
    d.e("ds1", "a4", sp="bottom", dp="right")
    d.e("a4", "a5", sp="left", dp="right")
    d.e("a5", "end")
    return d


def uc09_02() -> ActivityDiagram:
    d = _d3("Thành viên dự án")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Tab Messages / + Create:\ngửi mới, trả lời hoặc xóa message", w=214, h=48, x=L0)
    d.n("a2", "action", 1, 96, "Kiểm quyền (Biên tập gửi/xóa,\nCommenter trả lời) & lọc HTML", w=210, h=48, x=L1M)
    d.n("d1", "decision", 1, 176, x=L1M)
    d.n("e1", "action", 1, 176, "Trả 403 / 422: thiếu quyền,\nthiếu Subject hoặc nội dung", w=190, h=46, x=L1R)
    d.n("ff1", "flow_final", 1, 236, x=L1R)

    d.n("d2", "decision", 1, 294, x=L1M)
    d.n("db_del", "action", 2, 294, "Xóa mềm message + trả lời\ntrong 1 lô (vào Trash 30 ngày)", w=214, h=48, x=L2)
    d.n("ds_del", "datastore", 2, 366, "messages, comments, audit_logs", w=216, h=42, x=L2)

    d.n("db_add", "action", 2, 444, "Lưu message / trả lời, cập nhật\nlast_activity_at & ghi Inbox", w=216, h=48, x=L2)
    d.n("ds_add", "datastore", 2, 518, "messages, comments,\ninbox_notifications, mention_logs", w=224, h=48, x=L2)

    d.n("m1", "merge", 1, 586, x=L1M)
    d.n("a3", "action", 0, 586, "Đưa message lên đầu danh sách\n(hoặc toast Undo khi xóa)", w=206, h=48, x=L0)
    d.n("end", "final", 0, 654, x=L0)

    d.e("init", "a1")
    d.e("a1", "a2", sp="right", dp="left")
    d.e("a2", "d1")
    d.e("d1", "e1", "[Lỗi]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "d2", "[Hợp lệ]", gt=0.45, gdx=8)
    d.e("d2", "db_del", "[Xóa message]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("db_del", "ds_del")
    d.e("ds_del", "m1", sp="right", dp="right", via_x=d.lane_x[2] + 276)
    d.e("d2", "db_add", "[Gửi mới / Trả lời]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db_add", "ds_add")
    d.e("ds_add", "m1", sp="bottom", dp="top")
    d.e("m1", "a3", sp="left", dp="right")
    d.e("a3", "end")
    return d


# ==============================================================================
# MODULE 10: TÀI LIỆU (2 UC)
# ==============================================================================

def uc10_01() -> ActivityDiagram:
    d = _d3("Người dùng")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Upload tệp, Add link, Attach page,\nđổi Category, Move to hoặc Remove", w=216, h=50, x=L0)
    d.n("a2", "action", 1, 96, "Kiểm quyền, finfo MIME (chặn\nSVG/HTML/exe), ≤ 100 MB, URL", w=212, h=50, x=L1M)
    d.n("d1", "decision", 1, 180, x=L1M)
    d.n("e1", "action", 1, 180, "Trả 403 / 422: sai loại tệp,\nquá 100 MB hoặc sai đích", w=190, h=46, x=L1R)
    d.n("ff1", "flow_final", 1, 240, x=L1R)

    d.n("d2", "decision", 1, 298, x=L1M)
    d.n("db_md", "action", 2, 298, "Chuyển tệp .md/.markdown\nthành Page mới (BR10.04)", w=206, h=46, x=L2)
    d.n("ds_md", "datastore", 2, 366, "pages, page_versions", w=178, h=42, x=L2)

    d.n("a3", "action", 1, 444, "Lưu tệp ngoài public/ (nosniff,\nCSP sandbox) hoặc link /page/view", w=218, h=48, x=L1M)
    d.n("db1", "action", 2, 444, "Lưu / đổi tên / chuyển / xóa mềm\n& cập nhật Category (nếu có)", w=220, h=48, x=L2)
    d.n("ds1", "datastore", 2, 518, "attachments, projects,\nusers, audit_logs", w=206, h=48, x=L2)

    d.n("m1", "merge", 1, 586, x=L1M)
    d.n("a4", "action", 0, 586, "Hiện tài liệu ở Documents /\nAttachments & toast Undo", w=204, h=48, x=L0)
    d.n("end", "final", 0, 654, x=L0)

    d.e("init", "a1")
    d.e("a1", "a2", sp="right", dp="left")
    d.e("a2", "d1")
    d.e("d1", "e1", "[Vi phạm]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "d2", "[Hợp lệ]", gt=0.46, gdx=8)
    d.e("d2", "db_md", "[Tải tệp .md ở Docs]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("db_md", "ds_md")
    d.e("ds_md", "m1", sp="right", dp="right", via_x=d.lane_x[2] + 276)
    d.e("d2", "a3", "[Tệp / Link / Sửa]", gt=0.45, gdx=8)
    d.e("a3", "db1", sp="right", dp="left")
    d.e("db1", "ds1")
    d.e("ds1", "m1", sp="bottom", dp="top")
    d.e("m1", "a4", sp="left", dp="right")
    d.e("a4", "end")
    return d


def uc10_02() -> ActivityDiagram:
    d = _d3("Người dùng")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Tạo/mở Page: soạn khối, Callout,\nbảng, cột, LaTeX, ghim tab / xóa", w=216, h=50, x=L0)
    d.n("a2", "action", 1, 96, "Gửi nhịp editing 30s (Cache);\nkiểm quyền & không phải biên bản", w=218, h=50, x=L1M)
    d.n("d0", "decision", 1, 180, x=L1M)
    d.n("e0", "action", 1, 180, "Trả 403 / 422: chế độ đọc /\nbiên bản họp / vượt 1 MB", w=190, h=46, x=L1R)
    d.n("ff0", "flow_final", 1, 240, x=L1R)

    d.n("te1", "time_event", 1, 298, "Ngừng gõ 300ms\n(tự lưu)", x=L1M, lpos="right")
    d.n("a3", "action", 1, 366, "Khóa dòng & kiểm pages.version\n(chống ghi đè — BR10.02)", w=212, h=48, x=L1M)
    d.n("d1", "decision", 1, 446, x=L1M)
    d.n("e1", "action", 1, 446, "Trả 409: giữ chữ & hỏi chép\npage mới / ghi đè / lấy bản mới", w=198, h=48, x=L1R)
    d.n("ff1", "flow_final", 1, 508, x=L1R)

    d.n("db1", "action", 2, 540, "Lưu JSON + content_text, gom\npage_versions 30p / ghim tab / xóa", w=226, h=50, x=L2)
    d.n("ds1", "datastore", 2, 616, "pages, page_versions,\nviews, comments, audit_logs", w=216, h=48, x=L2)

    d.n("a4", "action", 1, 684, "Tăng pages.version & cập nhật\nOutline / tab ghim / bình luận", w=212, h=48, x=L1M)
    d.n("a5", "action", 0, 684, "Thấy page đã lưu (hoặc mở tab\nghim / toast Undo khi xóa)", w=208, h=48, x=L0)
    d.n("end", "final", 0, 752, x=L0)

    d.e("init", "a1")
    d.e("a1", "a2", sp="right", dp="left")
    d.e("a2", "d0")
    d.e("d0", "e0", "[Từ chối]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e0", "ff0")
    d.e("d0", "te1", "[Được phép]", gt=0.45, gdx=8)
    d.e("te1", "a3")
    d.e("a3", "d1")
    d.e("d1", "e1", "[Lệch version]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "db1", "[Khớp version]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db1", "ds1")
    d.e("ds1", "a4", sp="bottom", dp="right")
    d.e("a4", "a5", sp="left", dp="right")
    d.e("a5", "end")
    return d


# ==============================================================================
# MODULE 11: CUỘC HỌP & AI BIÊN BẢN (8 UC)
# ==============================================================================

def uc11_01() -> ActivityDiagram:
    d = _d3("Người dùng")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Mở tab Meetings ở My tasks\nhoặc dự án (hoặc /meetings)", w=204, h=48, x=L0)
    d.n("a2", "action", 1, 96, "Kiểm quyền thành viên dự án\n(nếu mở từ dự án)", w=206, h=48, x=L1M)
    d.n("d1", "decision", 1, 174, x=L1M)
    d.n("e1", "action", 1, 174, "Trả 403: không phải\nthành viên dự án", w=170, h=44, x=L1R)
    d.n("ff1", "flow_final", 1, 232, x=L1R)

    d.n("db1", "action", 2, 266, "Nạp tối đa 300 meeting (mới nhất)\nvà ≤ 50 cuộc họp Upcoming", w=222, h=48, x=L2)
    d.n("ds1", "datastore", 2, 340, "meetings, project_meetings,\ncalendar_events, google_connections", w=228, h=48, x=L2)

    d.n("a3", "action", 1, 408, "Khớp email người dự sang tên\nKairo & hiện banner Google", w=214, h=48, x=L1M)
    d.n("a4", "action", 0, 408, "Lọc Project / Người dự / Người\nghi, sắp xếp hoặc bấm dòng", w=212, h=50, x=L0)
    d.n("a5", "action", 0, 488, "Mở trang chi tiết /meetings/{id}\nhoặc hộp Meeting settings", w=206, h=48, x=L0)
    d.n("end", "final", 0, 556, x=L0)

    d.e("init", "a1")
    d.e("a1", "a2", sp="right", dp="left")
    d.e("a2", "d1")
    d.e("d1", "e1", "[Không quyền]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "db1", "[Hợp lệ]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db1", "ds1")
    d.e("ds1", "a3", sp="bottom", dp="right")
    d.e("a3", "a4", sp="left", dp="right")
    d.e("a4", "a5")
    d.e("a5", "end")
    return d


def uc11_02() -> ActivityDiagram:
    d = _d4("Bộ lập lịch", "Google Meet & Gemini")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("te1", "time_event", 0, 96, "Mỗi 10 phút\n(meet:import)", x=L0, lpos="bottom")
    d.n("db0", "action", 2, 96, "Lấy các kết nối Google có quyền\nMeet & chưa needs_reconnect", w=218, h=48, x=L2)
    d.n("ds0", "datastore", 2, 166, "google_connections", w=178, h=42, x=L2)

    d.n("a1", "action", 1, 226, "Gọi Meet API lấy cuộc họp\nkết thúc trong 48 giờ qua", w=206, h=48, x=L1M)
    d.n("a_ext1", "action", 3, 226, "Trả danh sách cuộc họp &\ntrạng thái bản chép lời", w=194, h=48, x=L3)

    d.n("d1", "decision", 1, 304, x=L1M)
    d.n("e1", "action", 1, 304, "Mất quyền (invalid_grant):\nđánh dấu & báo Inbox", w=182, h=46, x=L1R)
    d.n("ff1", "flow_final", 1, 364, x=L1R)

    d.n("d2", "decision", 1, 424, x=L1M)
    d.n("e2", "action", 1, 424, "Bỏ qua (đã nhập hoặc\nchưa FILE_GENERATED)", w=182, h=46, x=L1R)
    d.n("ff2", "flow_final", 1, 484, x=L1R)

    d.n("db1", "action", 2, 518, "Lưu chữ bản chép lời ngay,\nkhớp mã phòng lịch (±2h)", w=212, h=48, x=L2)
    d.n("ds1", "datastore", 2, 590, "meetings, calendar_events,\nproject_meetings", w=206, h=48, x=L2)

    d.n("obj1", "object", 1, 654, "Bản chép lời Meet (Transcript)", w=198, h=32, x=L1M)
    d.n("a_ext2", "action", 3, 654, "Gemini viết biên bản &\ngợi ý việc (JSON schema)", w=194, h=48, x=L3)

    d.n("d3", "decision", 1, 734, x=L1M)
    d.n("db_fail", "action", 2, 734, "Đặt failed & báo Inbox\n(người dùng bấm Try again)", w=208, h=48, x=L2)
    d.n("ds_fail", "datastore", 2, 804, "meetings, inbox_notifications", w=204, h=42, x=L2)
    d.n("ff3", "flow_final", 2, 856, x=L2)

    d.n("db2", "action", 2, 916, "Lưu Page biên bản, gợi ý việc,\nđặt ready & báo Inbox", w=214, h=48, x=L2)
    d.n("ds2", "datastore", 2, 988, "meetings, pages,\npage_versions, inbox_notifications", w=224, h=48, x=L2)
    d.n("end", "final", 1, 988, x=L1M)

    d.e("init", "te1")
    d.e("te1", "db0", sp="right", dp="left")
    d.e("db0", "ds0")
    d.e("ds0", "a1", sp="bottom", dp="top")
    d.e("a1", "a_ext1", sp="right", dp="left")
    d.e("a_ext1", "d1", sp="bottom", dp="top",
        waypoints=[(d.lane_center(3, L3), d.content_top + 266), (d.lane_center(1, L1M), d.content_top + 266)])
    d.e("d1", "e1", "[invalid_grant]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "d2", "[Đọc được]", gt=0.46, gdx=8)
    d.e("d2", "e2", "[Chưa sẵn sàng]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e2", "ff2")
    d.e("d2", "db1", "[Mới & xong]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db1", "ds1")
    d.e("ds1", "obj1", sp="bottom", dp="top")
    d.e("obj1", "a_ext2", sp="right", dp="left")
    d.e("a_ext2", "d3", sp="bottom", dp="top",
        waypoints=[(d.lane_center(3, L3), d.content_top + 696), (d.lane_center(1, L1M), d.content_top + 696)])
    d.e("d3", "db_fail", "[Gemini lỗi]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("db_fail", "ds_fail")
    d.e("ds_fail", "ff3")
    d.e("d3", "db2", "[Thành công]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db2", "ds2")
    d.e("ds2", "end", sp="left", dp="right")
    return d


def uc11_03() -> ActivityDiagram:
    """UC11.03 đã tinh chỉnh hoàn thiện (toàn bộ Object Flow nét liền chuẩn StarUML)."""
    d = ActivityDiagram(
        lanes=[
            ("Người dùng", 275),
            ("Hệ thống Kairo", 470),
            ("Cơ sở dữ liệu", 265),
            ("Gemini AI", 230),
        ],
        margin=18,
        header_h=36,
        corner_r=9,
    )
    u0, u1m, u1r, u2, u3 = 0.42, 0.32, 0.80, 0.50, 0.50

    d.n("init", "initial", 0, 32, x=u0)
    d.n("a1", "action", 0, 94, "Bấm Record now\nhoặc Record ở Upcoming", w=186, h=48, x=u0)
    d.n("a2", "action", 1, 94, "Kiểm tra quyền &\nbản ghi đang mở", w=178, h=48, x=u1m)
    d.n("d1", "decision", 1, 168, x=u1m)
    d.n("e1", "action", 1, 168, "Báo dừng bản ghi\ncũ trước khi ghi mới", w=152, h=44, x=u1r)
    d.n("ff1", "flow_final", 1, 226, x=u1r)

    d.n("db1", "action", 2, 248, "Tạo bản ghi meeting\ntrạng thái recording", w=184, h=44, x=u2)
    d.n("ds1", "datastore", 2, 306, "meetings", w=132, h=38, x=u2)
    d.n("a3", "action", 1, 334, "Mở trang meeting &\nhộp xin phép ghi âm", w=184, h=46, x=u1m)

    d.n("a4", "action", 0, 334, "Tick đã báo mọi người,\nchọn tab họp & Start", w=188, h=50, x=u0)
    d.n("d2", "decision", 0, 406, x=u0)
    d.n("a4b", "action", 0, 462, "Xác nhận ghi\nchỉ bằng micro", w=112, h=44, x=0.77)
    d.n("m1", "merge", 0, 520, x=u0)

    d.n("m2", "merge", 1, 572, x=u1m)
    d.n("te1", "time_event", 1, 628, "Mỗi 30 giây", x=u1m, lpos="right")
    d.n("a5", "action", 1, 694, "Cắt & gửi đoạn âm thanh\n(≤ 2 giờ / 64 MB)", w=194, h=48, x=u1m)
    d.n("obj1", "object", 1, 754, "Đoạn âm thanh (.webm)", w=156, h=32, x=u1m)
    d.n("a6", "action", 1, 816, "Kiểm tra byte xác nhận\n& nối vào tệp tạm", w=194, h=48, x=u1m)
    d.n("d3", "decision", 1, 888, x=u1m)

    d.n("d4", "decision", 1, 968, x=u1m)
    d.n("db2", "action", 2, 968, "Xóa meeting rỗng", w=178, h=42, x=u2)
    d.n("ds2", "datastore", 2, 1024, "meetings", w=132, h=38, x=u2)
    d.n("ff2", "flow_final", 2, 1074, x=u2)

    d.n("a7", "action", 1, 1132, "Đổi processing & đẩy job\nProcessMeeting vào hàng đợi", w=196, h=48, x=u1m)
    d.n("ds3", "datastore", 2, 1132, "meetings (processing)", w=162, h=38, x=u2)

    d.n("obj2", "object", 1, 1210, "Tệp âm thanh từng phần", w=164, h=32, x=u1m)
    d.n("a8", "action", 3, 1260, "Chép lời từng phần\n(người nói, mốc giờ)", w=182, h=48, x=u3)
    d.n("a9", "action", 3, 1336, "Viết biên bản &\ngợi ý công việc (JSON)", w=182, h=48, x=u3)
    d.n("obj3", "object", 3, 1400, "Bản chép lời & Biên bản", w=166, h=32, x=u3)

    d.n("d5", "decision", 1, 1460, x=u1m)
    d.n("db4", "action", 2, 1460, "Đặt failed, giữ âm thanh\n7 ngày & ghi thông báo", w=188, h=48, x=u2)
    d.n("ds4", "datastore", 2, 1520, "meetings, inbox_notifications", w=198, h=38, x=u2)
    d.n("ff3", "flow_final", 2, 1568, x=u2)

    d.n("fork1", "fork", 1, 1608, w=360, h=6, x=0.50)
    d.n("a10a", "action", 1, 1672, "Xóa tệp âm thanh\nở Kairo & Gemini", w=156, h=48, x=0.25)
    d.n("a10b", "action", 1, 1672, "Gửi thông báo Inbox\n(biên bản sẵn sàng)", w=152, h=48, x=0.75)
    d.n("db5", "action", 2, 1660, "Lưu biên bản, gợi ý việc\n& đặt trạng thái ready", w=194, h=46, x=u2)
    d.n("ds5", "datastore", 2, 1726, "meetings, pages,\npage_versions, inbox_notifications", w=228, h=50, x=u2)
    d.n("join1", "join", 1, 1788, w=360, h=6, x=0.50)

    d.n("a11", "action", 0, 1850, "Xem biên bản &\nduyệt việc gợi ý", w=184, h=48, x=u0)
    d.n("end", "final", 0, 1918, x=u0)

    d.e("init", "a1")
    d.e("a1", "a2", sp="right", dp="left")
    d.e("a2", "d1")
    d.e("d1", "e1", "[Đang có\nbản ghi mở]", sp="right", dp="left", gt=0.48, gdy=-17)
    d.e("e1", "ff1")
    d.e("d1", "db1", "[Hợp lệ]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db1", "ds1")
    d.e("ds1", "a3", sp="bottom", dp="right")
    d.e("a3", "a4", sp="left", dp="right")

    d.e("a4", "d2")
    d.e("d2", "m1", "[Có âm thanh\ntab]", gt=0.48, gdx=-10, ga="end")
    d.e("d2", "a4b", "[Chỉ micro]", sp="right", dp="top", gt=0.45, gdy=-11)
    d.e("a4b", "m1", sp="bottom", dp="right")

    d.e("m1", "m2", sp="bottom", dp="left")
    d.e("m2", "te1")
    d.e("te1", "a5")
    d.e("a5", "obj1")
    d.e("obj1", "a6")
    d.e("a6", "d3")
    d.e("d3", "m2", "[Tiếp tục ghi]", sp="right", dp="right", via_x=d.lane_x[1] + 295, gseg=0, gt=0.50, gdy=-11)

    d.e("d3", "d4", "[Stop / đủ 2 giờ / bỏ dở 30p]", gt=0.46, gdx=8)
    d.e("d4", "db2", "[Chưa có đoạn nào]", sp="right", dp="left", gt=0.44, gdy=-11)
    d.e("db2", "ds2")
    d.e("ds2", "ff2")

    d.e("d4", "a7", "[Có âm thanh]", gt=0.45, gdx=8)
    d.e("a7", "ds3", sp="right", dp="left")
    d.e("a7", "obj2")
    d.e("obj2", "a8", sp="right", dp="top")
    d.e("a8", "a9")
    d.e("a9", "obj3")
    d.e("obj3", "d5", sp="left", dp="top")

    d.e("d5", "db4", "[Lỗi / không nghe rõ]", sp="right", dp="left", gt=0.44, gdy=-11)
    d.e("db4", "ds4")
    d.e("ds4", "ff3")

    d.e("d5", "fork1", "[Thành công]", dp="top:auto", gt=0.45, gdx=8)
    d.e("fork1", "a10a", sp="bottom:auto")
    d.e("fork1", "a10b", sp="bottom:auto")
    d.e("fork1", "db5", sp="right", dp="top")
    d.e("db5", "ds5")
    d.e("a10a", "join1", dp="top:auto")
    d.e("a10b", "join1", dp="top:auto")
    d.e("ds5", "join1", sp="bottom", dp="right")

    d.e("join1", "a11", sp="bottom:0.25", dp="right")
    d.e("a11", "end")
    return d


def uc11_04() -> ActivityDiagram:
    d = _d3("Người dùng")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Mở /meetings/{id}: sửa biên bản,\nRegenerate, sửa gợi ý, Add/Dismiss", w=216, h=50, x=L0)
    d.n("a2", "action", 1, 96, "Kiểm quyền xem/sửa & khóa dòng\nmeeting (chống 2 người bấm trùng)", w=218, h=50, x=L1M)
    d.n("d1", "decision", 1, 180, x=L1M)
    d.n("e1", "action", 1, 180, "Trả 403 / 422: Viewer, gợi ý đã\nxử lý hoặc chưa có bản chép lời", w=196, h=48, x=L1R)
    d.n("ff1", "flow_final", 1, 242, x=L1R)

    d.n("d2", "decision", 1, 300, x=L1M)
    # Nhánh Regenerate / Dismiss
    d.n("db_reg", "action", 2, 300, "Xóa gợi ý (Dismiss) hoặc tách\npage_versions & chạy lại AI", w=212, h=48, x=L2)
    d.n("ds_reg", "datastore", 2, 372, "meetings, pages, page_versions", w=210, h=42, x=L2)

    # Nhánh Add / Add all tạo việc thật
    d.n("a3", "action", 1, 448, "Kiểm người gán hợp lệ (BR02.09)\n& gọi TaskService tạo việc mới", w=214, h=48, x=L1M)
    d.n("db1", "action", 2, 448, "Tạo việc (source=meeting), bỏ\ngợi ý đã duyệt & lưu biên bản", w=216, h=48, x=L2)
    d.n("ds1", "datastore", 2, 522, "tasks, meetings, pages,\naudit_logs", w=206, h=48, x=L2)

    d.n("m1", "merge", 1, 590, x=L1M)
    d.n("a4", "action", 0, 590, "Danh sách Tasks hiện việc mới\n(hoặc biên bản đã cập nhật)", w=208, h=48, x=L0)
    d.n("end", "final", 0, 658, x=L0)

    d.e("init", "a1")
    d.e("a1", "a2", sp="right", dp="left")
    d.e("a2", "d1")
    d.e("d1", "e1", "[Vi phạm]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "d2", "[Hợp lệ]", gt=0.46, gdx=8)
    d.e("d2", "db_reg", "[Dismiss / Regenerate]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("db_reg", "ds_reg")
    d.e("ds_reg", "m1", sp="right", dp="right", via_x=d.lane_x[2] + 276)
    d.e("d2", "a3", "[Add / Add all]", gt=0.45, gdx=8)
    d.e("a3", "db1", sp="right", dp="left")
    d.e("db1", "ds1")
    d.e("ds1", "m1", sp="bottom", dp="top")
    d.e("m1", "a4", sp="left", dp="right")
    d.e("a4", "end")
    return d


def uc11_05() -> ActivityDiagram:
    d = _d3("Người dùng")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Chọn Move to project, Add recap\nhoặc Make private cho meeting", w=210, h=48, x=L0)
    d.n("a2", "action", 1, 96, "Kiểm quyền Biên tập ở dự án đích\nhoặc là người tạo (Make private)", w=216, h=48, x=L1M)
    d.n("d1", "decision", 1, 176, x=L1M)
    d.n("e1", "action", 1, 176, "Trả 422: dự án đích không sửa\nđược / không phải người tạo", w=194, h=46, x=L1R)
    d.n("ff1", "flow_final", 1, 236, x=L1R)

    d.n("db1", "action", 2, 270, "Cập nhật project_id cho meeting &\npage biên bản (bỏ Category)", w=218, h=48, x=L2)
    d.n("ds1", "datastore", 2, 342, "meetings, pages, audit_logs", w=206, h=42, x=L2)

    d.n("a3", "action", 1, 408, "Cập nhật phạm vi thấy & danh\nsách người gán gợi ý (BR11.01)", w=212, h=48, x=L1M)
    d.n("a4", "action", 0, 408, "Meeting xuất hiện ở dự án đích\n(hoặc chỉ mình thấy nếu Private)", w=212, h=48, x=L0)
    d.n("end", "final", 0, 476, x=L0)

    d.e("init", "a1")
    d.e("a1", "a2", sp="right", dp="left")
    d.e("a2", "d1")
    d.e("d1", "e1", "[Không hợp lệ]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "db1", "[Hợp lệ]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db1", "ds1")
    d.e("ds1", "a3", sp="bottom", dp="right")
    d.e("a3", "a4", sp="left", dp="right")
    d.e("a4", "end")
    return d


def uc11_06() -> ActivityDiagram:
    d = _d3("Người tạo / Chủ dự án")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Bấm Delete ở menu '…' hoặc\ntrang meeting & xác nhận xóa", w=206, h=48, x=L0)
    d.n("a2", "action", 1, 96, "Kiểm quyền xóa (người tạo hoặc\nChủ dự án — BR11.01)", w=208, h=48, x=L1M)
    d.n("d1", "decision", 1, 174, x=L1M)
    d.n("e1", "action", 1, 174, "Trả 403: không có quyền xóa", w=180, h=42, x=L1R)
    d.n("ff1", "flow_final", 1, 232, x=L1R)

    d.n("fork1", "fork", 1, 272, w=360, h=6, x=0.50)
    d.n("a3a", "action", 1, 336, "Xóa hẳn bản chép lời, gợi ý\nvà tệp âm thanh trên đĩa", w=190, h=48, x=0.24)
    d.n("a3b", "action", 1, 336, "Giữ nguyên các việc đã tạo\n(chỉ bỏ link về meeting)", w=186, h=48, x=0.76)
    d.n("db1", "action", 2, 336, "Xóa meeting & xóa mềm page\nbiên bản vào Trash (1 lô)", w=214, h=48, x=L2)
    d.n("ds1", "datastore", 2, 410, "meetings, pages, audit_logs", w=206, h=42, x=L2)
    d.n("join1", "join", 1, 470, w=360, h=6, x=0.50)

    d.n("a4", "action", 0, 532, "Nhận toast 'Meeting deleted'\n(biên bản khôi phục từ Trash)", w=206, h=48, x=L0)
    d.n("end", "final", 0, 600, x=L0)

    d.e("init", "a1")
    d.e("a1", "a2", sp="right", dp="left")
    d.e("a2", "d1")
    d.e("d1", "e1", "[Không quyền]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "fork1", "[Được phép]", dp="top:auto", gt=0.45, gdx=8)
    d.e("fork1", "a3a", sp="bottom:auto")
    d.e("fork1", "a3b", sp="bottom:auto")
    d.e("fork1", "db1", sp="right", dp="top")
    d.e("db1", "ds1")
    d.e("a3a", "join1", dp="top:auto")
    d.e("a3b", "join1", dp="top:auto")
    d.e("ds1", "join1", sp="bottom", dp="right")
    d.e("join1", "a4", sp="bottom:0.25", dp="right")
    d.e("a4", "end")
    return d


def uc11_07() -> ActivityDiagram:
    d = _d4("Biên tập / Chủ dự án", "Google Calendar")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Mở Schedule meeting (hoặc Edit /\nCancel / Remove ở Upcoming)", w=210, h=48, x=L0)
    d.n("a2", "action", 1, 96, "Kiểm quyền Biên tập, kết nối\nGoogle (calendar.events.owned)", w=210, h=48, x=L1M)
    d.n("d1", "decision", 1, 176, x=L1M)
    d.n("e1", "action", 1, 176, "Mời Connect / Reconnect Google\nhoặc trả 403 / 422", w=194, h=46, x=L1R)
    d.n("ff1", "flow_final", 1, 236, x=L1R)

    d.n("a3", "action", 0, 272, "Nhập Title, Date, Start–End,\nGuests (thành viên), Meet, Agenda", w=214, h=50, x=L0)
    d.n("a4", "action", 1, 272, "Kiểm giờ chưa qua, End > Start\n& mọi khách là thành viên dự án", w=212, h=50, x=L1M)
    d.n("d2", "decision", 1, 354, x=L1M)
    d.n("e2", "action", 1, 354, "Trả 422: khách ngoài dự án\nhoặc giờ không hợp lệ", w=186, h=46, x=L1R)
    d.n("ff2", "flow_final", 1, 414, x=L1R)

    d.n("a_gcal", "action", 3, 456, "Tạo / sửa / hủy sự kiện trên\nlịch chính & gửi lời mời khách", w=206, h=48, x=L3)
    d.n("d3", "decision", 1, 534, x=L1M)
    d.n("e3", "action", 1, 534, "Trả 422: Google từ chối / sự\nkiện đã hủy ở Google", w=186, h=46, x=L1R)
    d.n("ff3", "flow_final", 1, 594, x=L1R)

    d.n("db1", "action", 2, 628, "Lưu / cập nhật / gỡ bản chụp\ncuộc họp dự án (kairoProject)", w=216, h=48, x=L2)
    d.n("ds1", "datastore", 2, 700, "project_meetings, audit_logs", w=206, h=42, x=L2)

    d.n("a5", "action", 0, 700, "Khung Upcoming dự án cập nhật\n& toast xác nhận mời khách", w=206, h=48, x=L0)
    d.n("end", "final", 0, 768, x=L0)

    d.e("init", "a1")
    d.e("a1", "a2", sp="right", dp="left")
    d.e("a2", "d1")
    d.e("d1", "e1", "[Thiếu quyền]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "a3", "[Đủ quyền]", sp="left", dp="top", gseg=0, gt=0.45, gdy=-11)
    d.e("a3", "a4", sp="right", dp="left")
    d.e("a4", "d2")
    d.e("d2", "e2", "[Dữ liệu sai]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e2", "ff2")
    d.e("d2", "a_gcal", "[Hợp lệ]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("a_gcal", "d3", sp="bottom", dp="top",
        waypoints=[(d.lane_center(3, L3), d.content_top + 498), (d.lane_center(1, L1M), d.content_top + 498)])
    d.e("d3", "e3", "[Google lỗi]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e3", "ff3")
    d.e("d3", "db1", "[Thành công]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db1", "ds1")
    d.e("ds1", "a5", sp="left", dp="right")
    d.e("a5", "end")
    return d


def uc11_08() -> ActivityDiagram:
    d = _d3("Người dùng")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Ở Upcoming của My tasks:\nmenu '…' › Add to project…", w=200, h=48, x=L0)
    d.n("a2", "action", 0, 174, "Chọn dự án mình là Biên tập\ntrở lên & bấm Add", w=198, h=48, x=L0)
    d.n("a3", "action", 1, 174, "Kiểm sự kiện thuộc lịch mình,\nchưa kết thúc & quyền sửa dự án", w=214, h=48, x=L1M)
    d.n("d1", "decision", 1, 254, x=L1M)
    d.n("e1", "action", 1, 254, "Trả 404 / 422: không phải sự\nkiện mình / đã qua / sai quyền", w=194, h=46, x=L1R)
    d.n("ff1", "flow_final", 1, 314, x=L1R)

    d.n("db1", "action", 2, 346, "Lưu project_meetings theo khóa\n(uid, recurrence_id) của lịch", w=216, h=48, x=L2)
    d.n("ds1", "datastore", 2, 418, "project_meetings,\ncalendar_events", w=186, h=48, x=L2)

    d.n("a4", "action", 1, 486, "Gắn nhãn dự án ở Upcoming &\nhiện cho mọi thành viên dự án", w=210, h=48, x=L1M)
    d.n("a5", "action", 0, 486, "Nhận toast 'Added to <dự án>'", w=198, h=44, x=L0)
    d.n("end", "final", 0, 552, x=L0)

    d.e("init", "a1")
    d.e("a1", "a2")
    d.e("a2", "a3", sp="right", dp="left")
    d.e("a3", "d1")
    d.e("d1", "e1", "[Không hợp lệ]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "db1", "[Hợp lệ]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db1", "ds1")
    d.e("ds1", "a4", sp="bottom", dp="right")
    d.e("a4", "a5", sp="left", dp="right")
    d.e("a5", "end")
    return d


# ==============================================================================
# MODULE 12: THÔNG BÁO VÀ INBOX (3 UC)
# ==============================================================================

def uc12_01() -> ActivityDiagram:
    d = _d4("Người dùng", "Mailgun")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Mở Settings › Notifications:\nbật/tắt công tắc, DND / Test", w=212, h=50, x=L0)
    d.n("d0", "decision", 1, 96, x=L1M)

    # Nhánh Send a test email
    d.n("a_test", "action", 1, 176, "Kiểm giới hạn 5 lần/phút\ncho route gửi email thử", w=196, h=48, x=L1R)
    d.n("d_lim", "decision", 1, 254, x=L1R)
    d.n("e_lim", "action", 1, 330, "Trả 429 / báo lỗi không gửi\nđược email thử", w=182, h=46, x=L1R)
    d.n("ff_lim", "flow_final", 1, 390, x=L1R)
    d.n("sig_t", "send_signal", 3, 254, "Gửi email thử nghiệm\ntới email tài khoản", w=194, h=46, x=L3)

    # Nhánh lưu công tắc / Do not disturb / Pause / Browser notify
    d.n("a2", "action", 1, 418, "Lọc đúng 13 khóa cho phép &\nkiểm khung giờ Do not disturb", w=212, h=48, x=L1M)
    d.n("d1", "decision", 1, 496, x=L1M)
    d.n("e1", "action", 1, 496, "Hoàn tác công tắc về cũ\nvà hiện toast báo lỗi", w=178, h=44, x=L1R)
    d.n("ff1", "flow_final", 1, 554, x=L1R)

    d.n("db1", "action", 2, 586, "Lưu công tắc email, DND,\nPause & lịch nhắc Timesheet", w=216, h=48, x=L2)
    d.n("ds1", "datastore", 2, 658, "users", w=130, h=40, x=L2)

    d.n("m1", "merge", 1, 720, x=L1M)
    d.n("a3", "action", 0, 720, "Hiện toast xác nhận đã lưu\nhoặc đã gửi email thử", w=202, h=48, x=L0)
    d.n("end", "final", 0, 788, x=L0)

    d.e("init", "a1")
    d.e("a1", "d0", sp="right", dp="left")
    d.e("d0", "a_test", "[Send test email]", sp="right", dp="top", gt=0.48, gdy=-11)
    d.e("a_test", "d_lim")
    d.e("d_lim", "e_lim", "[Quá hạn / lỗi]", gt=0.45, gdx=8)
    d.e("e_lim", "ff_lim")
    d.e("d_lim", "sig_t", "[Hợp lệ]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("sig_t", "m1", sp="bottom", dp="right", via_x=d.lane_x[3] + 234)

    d.e("d0", "a2", "[Đổi cài đặt]", gt=0.45, gdx=8)
    d.e("a2", "d1")
    d.e("d1", "e1", "[Lỗi]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "db1", "[Hợp lệ]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db1", "ds1")
    d.e("ds1", "m1", sp="bottom", dp="top")
    d.e("m1", "a3", sp="left", dp="right")
    d.e("a3", "end")
    return d


def uc12_02() -> ActivityDiagram:
    d = _d4("Bộ lập lịch", "Mailgun")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("te1", "time_event", 0, 96, "Mỗi phút\n(notifications:send)", x=L0, lpos="bottom")
    d.n("db0", "action", 2, 96, "Lấy người dùng hoạt động,\nkhông Pause / không nghỉ phép", w=216, h=48, x=L2)
    d.n("ds0", "datastore", 2, 166, "users, away_ranges,\nworking_hours", w=196, h=48, x=L2)

    d.n("a1", "action", 1, 228, "Kiểm khung giờ Do not disturb\ntheo múi giờ từng người (BR12.02)", w=220, h=48, x=L1M)
    d.n("d0", "decision", 1, 306, x=L1M)
    d.n("e0", "action", 1, 306, "Bỏ qua lượt (đang trong\ngiờ không làm phiền)", w=180, h=44, x=L1R)
    d.n("ff0", "flow_final", 1, 364, x=L1R)

    # Fork 4 luồng email độc lập (try/catch riêng từng bước)
    d.n("fork1", "fork", 1, 412, w=390, h=6, x=0.50)
    d.n("a2a", "action", 1, 478, "Nhắc hạn (7d/1d/1h/due):\nghi reminder_logs chống trùng", w=196, h=48, x=0.25)
    d.n("a2b", "action", 1, 478, "Your day (sáng) & Weekly\noverdue: UPDATE giành quyền", w=196, h=48, x=0.75)
    d.n("a2c", "action", 1, 550, "Email gom 2 giờ (@mention,\nbình luận, giao việc, xong)", w=196, h=48, x=0.25)
    d.n("a2d", "action", 1, 550, "Cảnh báo Budget (80%/100%)\n& nhắc Timesheet tuần", w=196, h=48, x=0.75)
    d.n("join1", "join", 1, 616, w=390, h=6, x=0.50)

    d.n("db1", "action", 2, 680, "Ghi mốc đã gửi trong giao dịch\n(lỗi gửi thì hoàn tác mốc)", w=216, h=48, x=L2)
    d.n("ds1", "datastore", 2, 752, "reminder_logs, users,\ninbox_notifications", w=206, h=48, x=L2)

    d.n("sig1", "send_signal", 3, 680, "Gửi email nhắc / Your day\n/ gom / quá hạn tuần", w=196, h=48, x=L3)
    d.n("end", "final", 1, 816, x=L1M)

    d.e("init", "te1")
    d.e("te1", "db0", sp="right", dp="left")
    d.e("db0", "ds0")
    d.e("ds0", "a1", sp="bottom", dp="top")
    d.e("a1", "d0")
    d.e("d0", "e0", "[Đang DND]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e0", "ff0")
    d.e("d0", "fork1", "[Được phép gửi]", dp="top:auto", gt=0.46, gdx=8)

    d.e("fork1", "a2a", sp="bottom:auto")
    d.e("fork1", "a2b", sp="bottom:auto")
    d.e("a2a", "a2c")
    d.e("a2b", "a2d")
    d.e("a2c", "join1", dp="top:auto")
    d.e("a2d", "join1", dp="top:auto")

    d.e("join1", "db1", sp="bottom:0.50", dp="left")
    d.e("db1", "ds1")
    d.e("db1", "sig1", sp="right", dp="left")
    d.e("sig1", "end", sp="bottom", dp="right")
    return d


def uc12_03() -> ActivityDiagram:
    d = _d3("Người dùng")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Mở Inbox (tab Activity /\nBookmarks / Archive / @Mentioned)", w=216, h=50, x=L0)
    d.n("db1", "action", 2, 96, "Nạp tối đa 300 thông báo mới nhất\n(ẩn mục Trash / dự án đã rời)", w=224, h=50, x=L2)
    d.n("ds1", "datastore", 2, 170, "inbox_notifications", w=178, h=42, x=L2)
    d.n("a2", "action", 1, 232, "Nhóm Today / Past 7 days / Earlier\n& cập nhật chấm đỏ thanh bên", w=220, h=48, x=L1M)

    d.n("a3", "action", 0, 312, "Lọc (Unread/Loại), sắp xếp,\nđọc / Bookmark / Archive dòng", w=212, h=50, x=L0)
    d.n("d0", "decision", 1, 312, x=L1M)
    d.n("a_filt", "action", 1, 392, "Lọc / đổi mật độ (Detailed /\nCompact) ngay trên giao diện", w=206, h=48, x=L1M)

    d.n("db2", "action", 2, 392, "Cập nhật read_at / bookmarked /\narchived (hoặc Mark/Archive all)", w=222, h=48, x=L2)
    d.n("ds2", "datastore", 2, 464, "inbox_notifications, sync_stamps", w=214, h=42, x=L2)

    d.n("m1", "merge", 1, 528, x=L1M)
    d.n("a4", "action", 0, 528, "Mở việc/dự án/message đích\n& đồng bộ số chưa đọc tức thì", w=206, h=48, x=L0)
    d.n("end", "final", 0, 596, x=L0)

    d.e("init", "a1")
    d.e("a1", "db1", sp="right", dp="left")
    d.e("db1", "ds1")
    d.e("ds1", "a2", sp="bottom", dp="right")
    d.e("a2", "a3", sp="left", dp="top")
    d.e("a3", "d0", sp="right", dp="left")
    d.e("d0", "a_filt", "[Lọc / Sắp xếp]", gt=0.45, gdx=8)
    d.e("a_filt", "m1")
    d.e("d0", "db2", "[Đọc / Bookmark / Archive]", sp="right", dp="top", gt=0.48, gdy=-11)
    d.e("db2", "ds2")
    d.e("ds2", "m1", sp="bottom", dp="right")
    d.e("m1", "a4", sp="left", dp="right")
    d.e("a4", "end")
    return d


DIAGRAMS = {
    ("UC09.01", "Binh_luan_trong_viec"): uc09_01,
    ("UC09.02", "Gui_tra_loi_xoa_message"): uc09_02,
    ("UC10.01", "Quan_ly_tep_va_link"): uc10_01,
    ("UC10.02", "Tao_soan_xoa_page_ghim_tab"): uc10_02,
    ("UC11.01", "Xem_view_Meetings"): uc11_01,
    ("UC11.02", "Lay_bien_ban_Google_Meet"): uc11_02,
    ("UC11.03", "Tu_ghi_am_cuoc_hop"): uc11_03,
    ("UC11.04", "Xem_bien_ban_duyet_goi_y"): uc11_04,
    ("UC11.05", "Gan_meeting_vao_du_an"): uc11_05,
    ("UC11.06", "Xoa_meeting"): uc11_06,
    ("UC11.07", "Len_lich_hop_du_an"): uc11_07,
    ("UC11.08", "Gan_cuoc_hop_sap_toi_vao_du_an"): uc11_08,
    ("UC12.01", "Cai_dat_thong_bao_gui_email_thu"): uc12_01,
    ("UC12.02", "Gui_email_nhac_va_tong_hop"): uc12_02,
    ("UC12.03", "Xem_Inbox"): uc12_03,
}
