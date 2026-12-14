# -*- coding: utf-8 -*-
"""Nhóm C: Module 05 (Tiến độ), 06 (Lập kế hoạch), 07 (Thời gian & chi phí), 08 (Báo cáo) — 11 UC."""

from __future__ import annotations

from hoat_dong_engine import ActivityDiagram

L0 = 0.50
L1M = 0.28
L1R = 0.77
L2 = 0.46
L3 = 0.50


def _d3(actor: str = "Người dùng", w0: float = 260, w1: float = 510, w2: float = 295) -> ActivityDiagram:
    return ActivityDiagram([(actor, w0), ("Hệ thống Kairo", w1), ("Cơ sở dữ liệu", w2)])


# ==============================================================================
# MODULE 05: TIẾN ĐỘ VÀ NGUỒN LỰC (1 UC)
# ==============================================================================

def uc05_01() -> ActivityDiagram:
    d = _d3("Thành viên dự án")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Mở tab Gantt dự án; chọn\nzoom / Critical path / Baseline", w=214, h=50, x=L0)
    d.n("db1", "action", 2, 96, "Nạp việc, phụ thuộc, cài đặt\ndependency_shift & audit baseline", w=224, h=50, x=L2)
    d.n("ds1", "datastore", 2, 170, "tasks, task_dependencies,\naudit_logs, views", w=206, h=48, x=L2)
    d.n("a2", "action", 1, 232, "Vẽ bảng trái, thanh việc, đường\ngăng cam & thanh Baseline xám", w=214, h=48, x=L1M)

    d.n("a3", "action", 0, 314, "Kéo thanh 2 chiều (đổi ngày/\nsection), kéo nhóm hoặc nối chấm", w=214, h=50, x=L0)
    d.n("a4", "action", 1, 314, "Kiểm quyền Biên tập, BR06.04\n(khối giờ) & xung đột phụ thuộc", w=212, h=48, x=L1M)
    d.n("d1", "decision", 1, 396, x=L1M)
    d.n("e1", "action", 1, 396, "Từ chối (403/422): trả thanh\nvề chỗ cũ & báo lý do", w=188, h=46, x=L1R)
    d.n("ff1", "flow_final", 1, 456, x=L1R)

    d.n("a5", "action", 1, 492, "Tính dời chuỗi việc chờ theo\ndependency_shift & Work days", w=210, h=48, x=L1M)
    d.n("db2", "action", 2, 492, "Lưu ngày, thứ tự/section mới\ncho 1 việc hoặc cả lô (PATCH)", w=218, h=48, x=L2)
    d.n("ds2", "datastore", 2, 564, "tasks, task_dependencies,\naudit_logs", w=206, h=48, x=L2)

    d.n("a6", "action", 1, 632, "Vẽ lại đường găng, mũi tên đỏ\n(nếu ngược ngày) & tạo 1 Undo", w=210, h=48, x=L1M)
    d.n("a7", "action", 0, 632, "Thấy lịch Gantt cập nhật &\ntoast 'rescheduled · Undo'", w=202, h=48, x=L0)
    d.n("end", "final", 0, 700, x=L0)

    d.e("init", "a1")
    d.e("a1", "db1", sp="right", dp="left")
    d.e("db1", "ds1")
    d.e("ds1", "a2", sp="bottom", dp="right")
    d.e("a2", "a3", sp="left", dp="top")
    d.e("a3", "a4", sp="right", dp="left")
    d.e("a4", "d1")
    d.e("d1", "e1", "[Bị chặn]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "a5", "[Hợp lệ]", gt=0.45, gdx=8)
    d.e("a5", "db2", sp="right", dp="left")
    d.e("db2", "ds2")
    d.e("ds2", "a6", sp="bottom", dp="right")
    d.e("a6", "a7", sp="left", dp="right")
    d.e("a7", "end")
    return d


# ==============================================================================
# MODULE 06: LẬP KẾ HOẠCH CÁ NHÂN (4 UC)
# ==============================================================================

def uc06_01() -> ActivityDiagram:
    d = _d3("Người dùng")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Mở Planner, Schedule (Day/Week/\nMonth) hoặc ngăn Today's schedule", w=214, h=50, x=L0)
    d.n("db1", "action", 2, 96, "Nạp khối giờ (-30/+90 ngày),\nsự kiện lịch, việc & giờ làm việc", w=224, h=50, x=L2)
    d.n("ds1", "datastore", 2, 170, "time_blocks, calendar_events,\ntasks, working_hours", w=214, h=48, x=L2)

    d.n("fork1", "fork", 1, 232, w=360, h=6, x=0.50)
    d.n("a2a", "action", 1, 298, "Tính Planned / Available,\nFrom previous days & khay chờ", w=194, h=48, x=0.24)
    d.n("a2b", "action", 1, 298, "Tự chảy thẻ planned, gắn cờ\noverlap / late / missed & Lunch", w=196, h=48, x=0.76)
    d.n("join1", "join", 1, 360, w=360, h=6, x=0.50)

    d.n("a3", "action", 0, 424, "Xem cột ngày / lưới 00–24h,\nhuy hiệu ⚑ hạn & thẻ việc đang làm", w=214, h=50, x=L0)
    d.n("d1", "decision", 0, 502, x=L0)
    d.n("a4", "action", 1, 502, "Mở panel chi tiết việc hoặc\nmenu sự kiện (Convert / Hide)", w=206, h=48, x=L1M)
    d.n("m1", "merge", 0, 578, x=L0)
    d.n("end", "final", 0, 640, x=L0)

    d.e("init", "a1")
    d.e("a1", "db1", sp="right", dp="left")
    d.e("db1", "ds1")
    d.e("ds1", "fork1", sp="bottom", dp="right")
    d.e("fork1", "a2a", sp="bottom:auto")
    d.e("fork1", "a2b", sp="bottom:auto")
    d.e("a2a", "join1", dp="top:auto")
    d.e("a2b", "join1", dp="top:auto")
    d.e("join1", "a3", sp="bottom:0.25", dp="right")
    d.e("a3", "d1")
    d.e("d1", "a4", "[Bấm việc /\nsự kiện]", sp="right", dp="left", gt=0.48, gdy=-17)
    d.e("a4", "m1", sp="bottom", dp="right")
    d.e("d1", "m1", "[Chỉ xem]", gt=0.45, gdx=-10, ga="end")
    d.e("m1", "end")
    return d


def uc06_02() -> ActivityDiagram:
    d = _d3("Người dùng")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Kéo việc vào lưới / cột ngày,\nhoặc bấm tạo nhanh / Planned", w=214, h=50, x=L0)
    d.n("a2", "action", 1, 96, "Kiểm quyền phụ trách, việc todo,\nkhông phải mốc, chưa qua & ≤ hạn", w=216, h=50, x=L1M)
    d.n("d1", "decision", 1, 180, x=L1M)
    d.n("e1", "action", 1, 180, "Trả 422: vượt hạn (BR06.04),\ngiờ đã qua / trùng khối", w=196, h=48, x=L1R)
    d.n("ff1", "flow_final", 1, 244, x=L1R)

    d.n("d2", "decision", 1, 294, x=L1M)
    # Nhánh chỉ đặt ngày kế hoạch (planned_on)
    d.n("db_day", "action", 2, 294, "Cập nhật tasks.planned_on\n(không tạo khối giờ)", w=206, h=46, x=L2)
    d.n("ds_day", "datastore", 2, 362, "tasks", w=140, h=40, x=L2)

    # Nhánh xếp vào khung giờ (time_blocks)
    d.n("db_blk", "action", 2, 444, "Tạo khối giờ (độ dài = Estimate /\n60p) & xóa planned_on về rỗng", w=224, h=48, x=L2)
    d.n("ds_blk", "datastore", 2, 514, "time_blocks, tasks", w=178, h=42, x=L2)
    d.n("a3", "action", 1, 580, "Kiểm chồng giờ (BR06.03) &\ntrả kèm warnings (nếu có)", w=206, h=48, x=L1M)

    d.n("m1", "merge", 1, 648, x=L1M)
    d.n("a4", "action", 0, 648, "Việc rời khay Unscheduled,\ncập nhật Planned & cảnh báo", w=212, h=50, x=L0)
    d.n("end", "final", 0, 718, x=L0)

    d.e("init", "a1")
    d.e("a1", "a2", sp="right", dp="left")
    d.e("a2", "d1")
    d.e("d1", "e1", "[Vi phạm luật]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "d2", "[Hợp lệ]", gt=0.45, gdx=8)

    d.e("d2", "db_day", "[Đặt ngày kế hoạch]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("db_day", "ds_day")
    d.e("ds_day", "m1", sp="right", dp="right", via_x=d.lane_x[2] + 276)

    d.e("d2", "db_blk", "[Xếp khung giờ]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db_blk", "ds_blk")
    d.e("ds_blk", "a3", sp="bottom", dp="right")
    d.e("a3", "m1")
    d.e("m1", "a4", sp="left", dp="right")
    d.e("a4", "end")
    return d


def uc06_03() -> ActivityDiagram:
    d = _d3("Người dùng")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Kéo dời / giãn khối (bước 15p),\nbấm ✕ xóa khối hoặc xử lý khối lỡ", w=214, h=50, x=L0)
    d.n("a2", "action", 1, 96, "Kiểm quyền sở hữu khối\n(TimeBlockPolicy::manage)", w=206, h=48, x=L1M)
    d.n("d0", "decision", 1, 176, x=L1M)
    d.n("e0", "action", 1, 176, "Trả 403: khối của người khác", w=178, h=42, x=L1R)
    d.n("ff0", "flow_final", 1, 234, x=L1R)

    d.n("d1", "decision", 1, 292, x=L1M)
    # Nhánh Xóa khối
    d.n("db_del", "action", 2, 292, "Xóa khối giờ trong 1 lô\n(có batch_id để Undo)", w=204, h=46, x=L2)
    d.n("ds_del", "datastore", 2, 360, "time_blocks, audit_logs", w=186, h=42, x=L2)

    # Nhánh Sửa giờ / độ dài
    d.n("a3", "action", 1, 376, "Kiểm giờ kết thúc > bắt đầu,\nkhông chồng cùng việc & ≤ hạn", w=212, h=48, x=L1M)
    d.n("d2", "decision", 1, 456, x=L1M)
    d.n("e1", "action", 1, 456, "Trả 422: kéo khối về chỗ cũ\n& báo lỗi kèm hạn chót", w=186, h=46, x=L1R)
    d.n("ff1", "flow_final", 1, 516, x=L1R)

    d.n("db_upd", "action", 2, 548, "Cập nhật start_at, end_at &\ntính cảnh báo overlap / late", w=212, h=48, x=L2)
    d.n("ds_upd", "datastore", 2, 618, "time_blocks", w=150, h=40, x=L2)

    d.n("m1", "merge", 1, 682, x=L1M)
    d.n("a4", "action", 0, 682, "Cập nhật lưới, khay Unscheduled\n& hiện toast Undo", w=204, h=48, x=L0)
    d.n("end", "final", 0, 750, x=L0)

    d.e("init", "a1")
    d.e("a1", "a2", sp="right", dp="left")
    d.e("a2", "d0")
    d.e("d0", "e0", "[Không sở hữu]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e0", "ff0")
    d.e("d0", "d1", "[Hợp lệ]", gt=0.46, gdx=8)

    d.e("d1", "db_del", "[Xóa khối]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("db_del", "ds_del")
    d.e("ds_del", "m1", sp="right", dp="right", via_x=d.lane_x[2] + 276)

    d.e("d1", "a3", "[Dời / Đổi độ dài]", gt=0.45, gdx=8)
    d.e("a3", "d2")
    d.e("d2", "e1", "[Vi phạm]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d2", "db_upd", "[Hợp lệ]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db_upd", "ds_upd")
    d.e("ds_upd", "m1", sp="bottom", dp="top")
    d.e("m1", "a4", sp="left", dp="right")
    d.e("a4", "end")
    return d


def uc06_04() -> ActivityDiagram:
    d = _d3("Người dùng")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Mở trang bất kỳ có khung app\nlần đầu trong ngày", w=202, h=48, x=L0)
    d.n("a2", "action", 1, 96, "Kiểm day_review bật & giành quyền\nhiện duy nhất (DayReviewService)", w=218, h=50, x=L1M)
    d.n("db0", "action", 2, 96, "Ghi users.day_review_on = hôm nay\n& gom nhóm Today, Missed, Due soon", w=228, h=50, x=L2)
    d.n("ds0", "datastore", 2, 170, "users, tasks, time_blocks", w=196, h=42, x=L2)

    d.n("d1", "decision", 1, 246, x=L1M)
    d.n("e1", "action", 1, 246, "Bỏ qua không mở popup\n(đã hiện / tắt / rỗng)", w=190, h=46, x=L1R)
    d.n("ff1", "flow_final", 1, 304, x=L1R)

    d.n("a3", "action", 0, 340, "Xem Your day & chọn: Done /\nSnooze / Schedule today / Tắt", w=216, h=50, x=L0)
    d.n("d2", "decision", 1, 340, x=L1M)
    d.n("db_off", "action", 2, 340, "Tắt users.day_review = false\nvà đóng popup", w=206, h=46, x=L2)
    d.n("ds_off", "datastore", 2, 408, "users", w=130, h=40, x=L2)

    d.n("a4", "action", 1, 432, "Kiểm quy tắc hoàn thành / ngày\nSnooze trước hạn (BR06.01)", w=210, h=48, x=L1M)
    d.n("d3", "decision", 1, 510, x=L1M)
    d.n("e2", "action", 1, 510, "Giữ dòng lại & báo lỗi\nkèm tên việc (422)", w=176, h=44, x=L1R)
    d.n("ff2", "flow_final", 1, 568, x=L1R)

    d.n("db1", "action", 2, 600, "Cập nhật status / planned_on\n(hoặc Move all missed to today)", w=218, h=48, x=L2)
    d.n("ds1", "datastore", 2, 670, "tasks, time_blocks, audit_logs", w=208, h=42, x=L2)

    d.n("m1", "merge", 1, 734, x=L1M)
    d.n("a5", "action", 0, 734, "Đóng popup & đồng bộ lại store\ncủa trang đang mở", w=206, h=48, x=L0)
    d.n("end", "final", 0, 802, x=L0)

    d.e("init", "a1")
    d.e("a1", "a2", sp="right", dp="left")
    d.e("a2", "db0", sp="right", dp="left")
    d.e("db0", "ds0")
    d.e("ds0", "d1", sp="bottom", dp="top",
        waypoints=[(d.lane_center(2, L2), d.content_top + 206), (d.lane_center(1, L1M), d.content_top + 206)])
    d.e("d1", "e1", "[Không hiện]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "a3", "[Có việc cần rà]", sp="left", dp="top", gseg=0, gt=0.45, gdy=-11)
    d.e("a3", "d2", sp="right", dp="left")
    d.e("d2", "db_off", "[Don't show again]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("db_off", "ds_off")
    d.e("ds_off", "m1", sp="right", dp="right", via_x=d.lane_x[2] + 276)
    d.e("d2", "a4", "[Thao tác dòng]", gt=0.45, gdx=8)
    d.e("a4", "d3")
    d.e("d3", "e2", "[Từ chối]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e2", "ff2")
    d.e("d3", "db1", "[Hợp lệ]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db1", "ds1")
    d.e("ds1", "m1", sp="bottom", dp="top")
    d.e("m1", "a5", sp="left", dp="right")
    d.e("a5", "end")
    return d


# ==============================================================================
# MODULE 07: THỜI GIAN VÀ CHI PHÍ (4 UC)
# ==============================================================================

def uc07_01() -> ActivityDiagram:
    d = _d3("Người dùng")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Bấm ô Actual time ở List / panel:\nthêm, sửa hoặc xóa lần ghi giờ", w=210, h=50, x=L0)
    d.n("a2", "action", 1, 96, "Kiểm Time tracking bật (BR07.01),\nquyền ghi & tuần chưa khóa", w=212, h=50, x=L1M)
    d.n("d1", "decision", 1, 180, x=L1M)
    d.n("e1", "action", 1, 180, "Trả 403/422: Viewer, dự án\nlưu trữ hoặc tuần đã khóa", w=188, h=48, x=L1R)
    d.n("ff1", "flow_final", 1, 242, x=L1R)

    d.n("a3", "action", 1, 294, "Khóa theo người: kiểm 1p–24h,\nngày ≤ +1 năm & tổng ngày ≤ 24h", w=214, h=50, x=L1M)
    d.n("d2", "decision", 1, 376, x=L1M)
    d.n("e2", "action", 1, 376, "Trả 422: báo lỗi tại popup\n(không lộ giờ ở dự án khác)", w=186, h=46, x=L1R)
    d.n("ff2", "flow_final", 1, 436, x=L1R)

    d.n("db1", "action", 2, 470, "Lưu / sửa / xóa lần ghi giờ\n(kèm Billing, Description) & log", w=216, h=48, x=L2)
    d.n("ds1", "datastore", 2, 542, "time_entries, audit_logs", w=186, h=42, x=L2)

    d.n("a4", "action", 1, 608, "Cộng lại tổng Actual của việc,\ndòng tổng nhóm & Dashboard", w=208, h=48, x=L1M)
    d.n("a5", "action", 0, 608, "Đóng popup, thấy Actual mới\n& toast Undo (khi xóa lần ghi)", w=206, h=48, x=L0)
    d.n("end", "final", 0, 678, x=L0)

    d.e("init", "a1")
    d.e("a1", "a2", sp="right", dp="left")
    d.e("a2", "d1")
    d.e("d1", "e1", "[Không được ghi]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "a3", "[Được phép]", gt=0.45, gdx=8)
    d.e("a3", "d2")
    d.e("d2", "e2", "[Vượt 24h / sai]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e2", "ff2")
    d.e("d2", "db1", "[Hợp lệ]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db1", "ds1")
    d.e("ds1", "a4", sp="bottom", dp="right")
    d.e("a4", "a5", sp="left", dp="right")
    d.e("a5", "end")
    return d


def uc07_02() -> ActivityDiagram:
    d = _d3("Người dùng")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Bấm ▷ ở ô Actual hoặc\nStart timer trong panel việc", w=202, h=48, x=L0)
    d.n("a2", "action", 1, 96, "Kiểm quyền ghi giờ (BR07.01)\n& tuần hiện tại chưa khóa", w=206, h=48, x=L1M)
    d.n("d0", "decision", 1, 174, x=L1M)
    d.n("a_old", "action", 1, 174, "Dừng & lưu đồng hồ cũ\nđang chạy trên việc khác", w=180, h=46, x=L1R)
    d.n("m0", "merge", 1, 248, x=L1M)

    d.n("db1", "action", 2, 286, "Lưu phiên chạy đồng hồ\n(1 đồng hồ / người)", w=196, h=46, x=L2)
    d.n("ds1", "datastore", 2, 352, "timers", w=130, h=40, x=L2)
    d.n("a3", "action", 1, 412, "Hiển thị đồng hồ chạy ở ô &\nthẻ góc dưới phải (kể cả đóng tab)", w=216, h=48, x=L1M)

    d.n("d1", "decision", 1, 492, x=L1M)
    d.n("a_stop", "action", 0, 492, "Bấm Stop (hoặc nộp tuần /\ntắt Time tracking My tasks)", w=200, h=48, x=L0)
    d.n("te1", "time_event", 1, 562, "Quá 12 giờ\n(tự dừng)", x=L1R, lpos="right")
    d.n("m1", "merge", 1, 630, x=L1M)

    d.n("a4", "action", 1, 698, "Tách giờ theo ngày địa phương,\nkiểm ≥ 1 phút, ≤ 24h & còn quyền", w=216, h=48, x=L1M)
    d.n("d2", "decision", 1, 778, x=L1M)
    d.n("e1", "action", 1, 778, "Xóa timer không lưu (< 1p /\nmất quyền) & báo ghi chú", w=188, h=46, x=L1R)
    d.n("ff1", "flow_final", 1, 838, x=L1R)

    d.n("db2", "action", 2, 870, "Ghi các dòng time_entries,\nxóa timers & báo Inbox (nếu 12h)", w=218, h=48, x=L2)
    d.n("ds2", "datastore", 2, 942, "time_entries, timers,\ninbox_notifications", w=206, h=48, x=L2)
    d.n("a5", "action", 0, 942, "Cập nhật Actual & hiện toast\nđã lưu số phút ghi nhận", w=200, h=48, x=L0)
    d.n("end", "final", 0, 1010, x=L0)

    d.e("init", "a1")
    d.e("a1", "a2", sp="right", dp="left")
    d.e("a2", "d0")
    d.e("d0", "a_old", "[Đang chạy việc khác]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("a_old", "m0", sp="bottom", dp="right")
    d.e("d0", "m0", "[Chưa chạy]", gt=0.45, gdx=8)
    d.e("m0", "db1", sp="bottom", dp="left")
    d.e("db1", "ds1")
    d.e("ds1", "a3", sp="bottom", dp="right")
    d.e("a3", "d1")
    d.e("d1", "a_stop", "[Dừng chủ động]", sp="left", dp="right", gt=0.48, gdy=-11)
    d.e("a_stop", "m1", sp="bottom", dp="left")
    d.e("d1", "te1", "[Quá 12 giờ]", sp="right", dp="top", gt=0.48, gdy=-11)
    d.e("te1", "m1", sp="bottom", dp="right")
    d.e("m1", "a4")
    d.e("a4", "d2")
    d.e("d2", "e1", "[< 1p / mất quyền]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d2", "db2", "[Hợp lệ]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db2", "ds2")
    d.e("ds2", "a5", sp="left", dp="right")
    d.e("a5", "end")
    return d


def uc07_03() -> ActivityDiagram:
    d = _d3("Chủ dự án")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Mở Project settings › Time &\nbudget, bật Budget & nhập mức", w=208, h=48, x=L0)
    d.n("a2", "action", 1, 96, "Kiểm quyền Chủ dự án &\ndự án đang bật Time tracking", w=208, h=48, x=L1M)
    d.n("d1", "decision", 1, 176, x=L1M)
    d.n("e1", "action", 1, 176, "Trả 403 / 422: không phải Chủ\nhoặc nhập số không hợp lệ", w=186, h=46, x=L1R)
    d.n("ff1", "flow_final", 1, 236, x=L1R)

    d.n("a3", "action", 0, 272, "Chọn Costs/Time, tiền tệ, đơn giá\nngười, Included hours & ngưỡng %", w=214, h=50, x=L0)
    d.n("db1", "action", 2, 272, "Lưu budget & đơn giá từng người\n(tính lại mọi giờ cũ theo giá mới)", w=224, h=50, x=L2)
    d.n("ds1", "datastore", 2, 346, "project_budgets, project_rates", w=210, h=42, x=L2)

    d.n("a4", "action", 1, 412, "Tính Estimated, Actual, Remaining\n& Cost over time trên Dashboard", w=216, h=48, x=L1M)
    d.n("te1", "time_event", 1, 488, "Mỗi phút\n(notifications:send)", x=L1M, lpos="right")
    d.n("d2", "decision", 1, 560, x=L1M)
    d.n("db2", "action", 2, 560, "Ghi cảnh báo đạt ngưỡng / 100%\nvào Inbox Chủ dự án (1 lần/mức)", w=224, h=48, x=L2)
    d.n("ds2", "datastore", 2, 632, "inbox_notifications,\nproject_budgets", w=196, h=48, x=L2)

    d.n("m1", "merge", 1, 696, x=L1M)
    d.n("a5", "action", 0, 696, "Theo dõi Budget, cột Cost &\ncảnh báo (chỉ Chủ dự án thấy)", w=214, h=50, x=L0)
    d.n("end", "final", 0, 766, x=L0)

    d.e("init", "a1")
    d.e("a1", "a2", sp="right", dp="left")
    d.e("a2", "d1")
    d.e("d1", "e1", "[Từ chối / sai]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "a3", "[Hợp lệ]", sp="left", dp="top", gseg=0, gt=0.45, gdy=-11)
    d.e("a3", "db1", sp="right", dp="left")
    d.e("db1", "ds1")
    d.e("ds1", "a4", sp="bottom", dp="right")
    d.e("a4", "te1")
    d.e("te1", "d2")
    d.e("d2", "db2", "[Actual ≥ ngưỡng]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("db2", "ds2")
    d.e("ds2", "m1", sp="bottom", dp="right")
    d.e("d2", "m1", "[Chưa chạm mức]", gt=0.45, gdx=8)
    d.e("m1", "a5", sp="left", dp="right")
    d.e("a5", "end")
    return d


def uc07_04() -> ActivityDiagram:
    d = _d3("Người nộp / Người duyệt")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Mở Timesheets › My timesheet,\nnhập giờ theo ô & bấm Submit", w=210, h=48, x=L0)
    d.n("a2", "action", 1, 96, "Kiểm không phải tuần tương lai;\ndừng & lưu đồng hồ chạm tuần", w=212, h=48, x=L1M)
    d.n("d1", "decision", 1, 176, x=L1M)
    d.n("e1", "action", 1, 176, "Từ chối: tuần tương lai\nhoặc trạng thái đã đổi", w=178, h=44, x=L1R)
    d.n("ff1", "flow_final", 1, 234, x=L1R)

    d.n("db1", "action", 2, 266, "Khóa tuần sang In review &\nghi Inbox cho người duyệt", w=210, h=48, x=L2)
    d.n("ds1", "datastore", 2, 338, "timesheet_submissions,\ntime_entries, inbox_notifications", w=220, h=48, x=L2)

    d.n("a3", "action", 0, 412, "Người duyệt mở Time review\n(hoặc người nộp Recall)", w=206, h=48, x=L0)
    d.n("a4", "action", 1, 412, "Kiểm quyền duyệt (Reviewer chỉ\nđịnh hoặc Chủ dự án — BR07.05)", w=214, h=48, x=L1M)
    d.n("d2", "decision", 1, 492, x=L1M)
    d.n("e2", "action", 1, 492, "Trả 403 / 409: không phải\nngười duyệt / lệch trạng thái", w=186, h=46, x=L1R)
    d.n("ff2", "flow_final", 1, 552, x=L1R)

    d.n("d3", "decision", 1, 610, x=L1M)
    d.n("db_rej", "action", 2, 610, "Đặt Rejected / Draft (Recall),\nmở khóa để sửa & báo Inbox", w=216, h=48, x=L2)
    d.n("ds_rej", "datastore", 2, 680, "timesheet_submissions,\ninbox_notifications", w=206, h=48, x=L2)

    d.n("db_app", "action", 2, 762, "Đặt Approved (khóa mọi người)\n& ghi Inbox cho người nộp", w=214, h=48, x=L2)
    d.n("ds_app", "datastore", 2, 834, "timesheet_submissions,\ninbox_notifications", w=206, h=48, x=L2)

    d.n("m1", "merge", 1, 902, x=L1M)
    d.n("a5", "action", 0, 902, "Nhận trạng thái mới (Approved /\nRejected) & cập nhật Dashboard", w=208, h=48, x=L0)
    d.n("end", "final", 0, 970, x=L0)

    d.e("init", "a1")
    d.e("a1", "a2", sp="right", dp="left")
    d.e("a2", "d1")
    d.e("d1", "e1", "[Lỗi]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "db1", "[Hợp lệ]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db1", "ds1")
    d.e("ds1", "a3", sp="bottom", dp="top",
        waypoints=[(d.lane_center(2, L2), d.content_top + 374), (d.lane_center(0, L0), d.content_top + 374)])
    d.e("a3", "a4", sp="right", dp="left")
    d.e("a4", "d2")
    d.e("d2", "e2", "[Không hợp lệ]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e2", "ff2")
    d.e("d2", "d3", "[Hợp lệ]", gt=0.46, gdx=8)
    d.e("d3", "db_rej", "[Reject / Recall]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("db_rej", "ds_rej")
    d.e("ds_rej", "m1", sp="right", dp="right", via_x=d.lane_x[2] + 276)
    d.e("d3", "db_app", "[Approve]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db_app", "ds_app")
    d.e("ds_app", "m1", sp="bottom", dp="top")
    d.e("m1", "a5", sp="left", dp="right")
    d.e("a5", "end")
    return d


# ==============================================================================
# MODULE 08: BÁO CÁO VÀ ĐÓNG GÓP (2 UC)
# ==============================================================================

def uc08_01() -> ActivityDiagram:
    d = _d3("Người dùng")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Mở tab Dashboard ở My tasks\nhoặc dự án (hoặc /dashboard)", w=206, h=48, x=L0)
    d.n("db1", "action", 2, 96, "Nạp toàn bộ việc (kể cả đã xong),\nwithCount dự án, giờ & budget", w=224, h=50, x=L2)
    d.n("ds1", "datastore", 2, 170, "tasks, projects, time_blocks,\ntime_entries, project_budgets", w=216, h=48, x=L2)

    d.n("d0", "decision", 1, 232, x=L1M)
    d.n("a_my", "action", 1, 304, "My tasks: 4 chỉ số, Project\nprogress, section & 14 ngày", w=210, h=50, x=L1M)
    d.n("a_pr", "action", 1, 304, "Dự án: Progress, Time/Budget,\n28 ngày, mốc & Contribution", w=206, h=50, x=L1R)
    d.n("m0", "merge", 1, 384, x=L1M)

    d.n("a2", "action", 0, 384, "Xem biểu đồ & chỉ số;\nbấm vào 1 số / thanh / dự án", w=204, h=48, x=L0)
    d.n("d1", "decision", 0, 464, x=L0)
    d.n("a3", "action", 1, 464, "Mở danh sách drill-down đúng tập\nviệc (hoặc sang trang dự án)", w=212, h=48, x=L1M)
    d.n("m1", "merge", 0, 540, x=L0)
    d.n("end", "final", 0, 602, x=L0)

    d.e("init", "a1")
    d.e("a1", "db1", sp="right", dp="left")
    d.e("db1", "ds1")
    d.e("ds1", "d0", sp="bottom", dp="top")
    d.e("d0", "a_my", "[My tasks]", gt=0.45, gdx=8)
    d.e("d0", "a_pr", "[Dự án]", sp="right", dp="top", gt=0.48, gdy=-11)
    d.e("a_my", "m0")
    d.e("a_pr", "m0", sp="bottom", dp="right")
    d.e("m0", "a2", sp="left", dp="right")
    d.e("a2", "d1")
    d.e("d1", "a3", "[Bấm xem chi tiết]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("a3", "m1", sp="bottom", dp="right")
    d.e("d1", "m1", "[Đóng / xong]", gt=0.45, gdx=-10, ga="end")
    d.e("m1", "end")
    return d


def uc08_02() -> ActivityDiagram:
    d = _d3("Thành viên dự án")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Mở bảng Contribution ở cuối\ntab Dashboard của dự án", w=204, h=48, x=L0)
    d.n("db1", "action", 2, 96, "Tổng hợp việc + việc con (trừ mốc),\nStory points, Updates & Comments", w=226, h=50, x=L2)
    d.n("ds1", "datastore", 2, 170, "tasks, project_members,\naudit_logs, comments, messages", w=218, h=48, x=L2)

    d.n("a2", "action", 1, 232, "Dựng bảng Contribution gồm thành\nviên, Former member & Unassigned", w=218, h=48, x=L1M)
    d.n("d0", "decision", 1, 310, x=L1M)
    d.n("e0", "action", 1, 310, "Hiện trạng thái rỗng &\ntắt 2 nút Export (chưa việc)", w=190, h=46, x=L1R)
    d.n("ff0", "flow_final", 1, 370, x=L1R)

    d.n("a3", "action", 0, 404, "Xem bảng, bấm tên xem việc/\nActivity hoặc bấm Export PDF/CSV", w=212, h=50, x=L0)
    d.n("d1", "decision", 1, 404, x=L1M)
    d.n("a_pdf", "action", 1, 488, "Dựng trang in giấy trắng kèm thời\nđiểm xuất, người xuất & nguồn log", w=218, h=50, x=L1M)
    d.n("a_csv", "action", 1, 488, "Xuất tệp CSV UTF-8 BOM\n(chống CSV injection)", w=198, h=50, x=L1R)
    d.n("m2", "merge", 1, 562, x=L1M)
    d.n("obj1", "object", 1, 616, "Bản minh chứng đóng góp (PDF / CSV)", w=226, h=32, x=L1M)

    d.n("a4", "action", 0, 616, "In / lưu PDF hoặc tải tệp CSV\nminh chứng đóng góp nhóm", w=206, h=48, x=L0)
    d.n("end", "final", 0, 684, x=L0)

    d.e("init", "a1")
    d.e("a1", "db1", sp="right", dp="left")
    d.e("db1", "ds1")
    d.e("ds1", "a2", sp="bottom", dp="right")
    d.e("a2", "d0")
    d.e("d0", "e0", "[Dự án trống]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e0", "ff0")
    d.e("d0", "a3", "[Có dữ liệu]", sp="left", dp="top", gseg=0, gt=0.45, gdy=-11)
    d.e("a3", "d1", sp="right", dp="left")
    d.e("d1", "a_pdf", "[Export PDF]", gt=0.45, gdx=8)
    d.e("d1", "a_csv", "[Export CSV]", sp="right", dp="top", gt=0.48, gdy=-11)
    d.e("a_pdf", "m2")
    d.e("a_csv", "m2", sp="bottom", dp="right")
    d.e("m2", "obj1")
    d.e("obj1", "a4", sp="left", dp="right")
    d.e("a4", "end")
    return d


DIAGRAMS = {
    ("UC05.01", "Xem_dieu_chinh_tien_do_Gantt"): uc05_01,
    ("UC06.01", "Xem_Planner_va_Schedule"): uc06_01,
    ("UC06.02", "Len_ke_hoach_cho_viec"): uc06_02,
    ("UC06.03", "Sua_xoa_khoi_gio"): uc06_03,
    ("UC06.04", "Ra_viec_dau_ngay"): uc06_04,
    ("UC07.01", "Ghi_gio_da_lam"): uc07_01,
    ("UC07.02", "Bam_gio_bang_dong_ho"): uc07_02,
    ("UC07.03", "Dat_budget_theo_doi_chi_phi"): uc07_03,
    ("UC07.04", "Nop_duyet_timesheet"): uc07_04,
    ("UC08.01", "Xem_Dashboard"): uc08_01,
    ("UC08.02", "Xem_bang_Contribution_xuat_minh_chung"): uc08_02,
}
