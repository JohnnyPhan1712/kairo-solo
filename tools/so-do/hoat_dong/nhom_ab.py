# -*- coding: utf-8 -*-
"""Nhóm A–B: Module 01 (Tài khoản), 02 (Việc), 03 (Dự án), 04 (Tổ chức việc) — 24 UC."""

from __future__ import annotations

from hoat_dong_engine import ActivityDiagram

# Tỷ lệ cột chuẩn rộng thoáng (tránh tràn biên và chừa hành lang tuyến cạnh sạch)
L0 = 0.50
L1M = 0.28
L1R = 0.77
L2 = 0.46
L3 = 0.50


def _d3(actor: str = "Người dùng", w0: float = 260, w1: float = 510, w2: float = 295) -> ActivityDiagram:
    return ActivityDiagram([(actor, w0), ("Hệ thống Kairo", w1), ("Cơ sở dữ liệu", w2)])


def _d4(actor: str, ext: str, w0: float = 255, w1: float = 505, w2: float = 285, w3: float = 245) -> ActivityDiagram:
    return ActivityDiagram([(actor, w0), ("Hệ thống Kairo", w1), ("Cơ sở dữ liệu", w2), (ext, w3)])


# ==============================================================================
# MODULE 01: TÀI KHOẢN VÀ CÀI ĐẶT (3 UC)
# ==============================================================================

def uc01_01() -> ActivityDiagram:
    d = _d3("Khách")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Mở Log in, nhập email\nvà bấm Continue", w=190, h=48, x=L0)
    d.n("a2", "action", 1, 96, "Kiểm tra cấu hình đăng ký\n& tra email (POST /login/check)", w=206, h=48, x=L1M)
    d.n("d1", "decision", 1, 174, x=L1M)
    d.n("e1", "action", 1, 174, "Trả 404: tính năng\nđăng ký đã tắt", w=158, h=44, x=L1R)
    d.n("ff1", "flow_final", 1, 232, x=L1R)

    d.n("d2", "decision", 1, 294, x=L1M)
    d.n("e2", "action", 1, 294, "Chuyển sang bước nhập\nmật khẩu (UC01.02)", w=168, h=44, x=L1R)
    d.n("ff2", "flow_final", 1, 352, x=L1R)

    d.n("a3", "action", 0, 392, "Mở Sign up (kèm email),\nnhập tên & mật khẩu", w=194, h=48, x=L0)
    d.n("a4", "action", 1, 392, "Kiểm tra hợp lệ đầu vào\n& chuẩn hóa múi giờ", w=194, h=48, x=L1M)
    d.n("d3", "decision", 1, 470, x=L1M)
    d.n("e3", "action", 1, 470, "Báo lỗi 422 theo trường,\ngiữ dữ liệu trừ mật khẩu", w=176, h=46, x=L1R)
    d.n("ff3", "flow_final", 1, 530, x=L1R)

    d.n("db1", "action", 2, 562, "Tạo tài khoản & dữ liệu mặc định\n(User::open trong giao dịch)", w=216, h=48, x=L2)
    d.n("ds1", "datastore", 2, 632, "users, fields, views,\nworking_hours", w=206, h=48, x=L2)
    d.n("a5", "action", 1, 702, "Tạo session đăng nhập\n& điều hướng (My tasks / lời mời)", w=212, h=48, x=L1M)
    d.n("a6", "action", 0, 702, "Truy cập không gian\nlàm việc Kairo", w=180, h=46, x=L0)
    d.n("end", "final", 0, 770, x=L0)

    d.e("init", "a1")
    d.e("a1", "a2", sp="right", dp="left")
    d.e("a2", "d1")
    d.e("d1", "e1", "[Tắt đăng ký]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "d2", "[Đang bật]", gt=0.46, gdx=8)
    d.e("d2", "e2", "[Đã có tài khoản]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e2", "ff2")
    d.e("d2", "a3", "[Chưa có tài khoản]", sp="left", dp="top", gseg=0, gt=0.45, gdy=-11)
    d.e("a3", "a4", sp="right", dp="left")
    d.e("a4", "d3")
    d.e("d3", "e3", "[Không hợp lệ]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e3", "ff3")
    d.e("d3", "db1", "[Hợp lệ]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db1", "ds1")
    d.e("ds1", "a5", sp="bottom", dp="right")
    d.e("a5", "a6", sp="left", dp="right")
    d.e("a6", "end")
    return d


def uc01_02() -> ActivityDiagram:
    d = _d4("Khách / Người dùng", "Mailgun")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 94, "Chọn thao tác:\nĐăng nhập / Quên MK / Đăng xuất", w=206, h=48, x=L0)
    d.n("d0", "decision", 1, 94, x=L1M)

    # Nhánh Đăng xuất
    d.n("a_out", "action", 1, 174, "Hủy session hiện tại\n& tạo lại CSRF token", w=170, h=46, x=L1R)
    d.n("ff_out", "flow_final", 1, 234, x=L1R)

    # Nhánh Quên mật khẩu
    d.n("d_branch", "decision", 1, 294, x=L1M)
    d.n("a_fp", "action", 1, 294, "Tạo token đặt lại (nếu có)\n& gửi yêu cầu email", w=184, h=46, x=L1R)
    d.n("ds_fp", "datastore", 2, 294, "password_reset_tokens,\nusers", w=196, h=46, x=L2)
    d.n("sig_fp", "send_signal", 3, 294, "Gửi email liên kết\nđặt lại mật khẩu", w=186, h=46, x=L3)
    d.n("a_fp2", "action", 0, 390, "Mở link, nhập MK mới 2 lần\n& nhận thông báo chung", w=198, h=48, x=L0)
    d.n("ff_fp", "flow_final", 0, 452, x=L0)

    # Nhánh Đăng nhập chính (đi thẳng xuống từ d_branch.bottom rồi rẽ sang a2 ở dưới ff_fp)
    d.n("a2", "action", 0, 536, "Nhập email, mật khẩu\n& tùy chọn Remember me", w=196, h=48, x=L0)
    d.n("a3", "action", 1, 536, "Kiểm tra throttle (5 lần/IP)\n& đối chiếu mật khẩu băm", w=200, h=48, x=L1M)
    d.n("ds_u", "datastore", 2, 536, "users", w=130, h=40, x=L2)

    d.n("d1", "decision", 1, 616, x=L1M)
    d.n("e1", "action", 1, 616, "Báo sai chung (auth.failed)\nhoặc chặn tạm (throttle)", w=178, h=46, x=L1R)
    d.n("ff1", "flow_final", 1, 676, x=L1R)

    d.n("d2", "decision", 1, 738, x=L1M)
    d.n("e2", "action", 1, 738, "Từ chối: tài khoản\nđang bị khóa (BR16.01)", w=170, h=46, x=L1R)
    d.n("ff2", "flow_final", 1, 798, x=L1R)

    d.n("a4", "action", 1, 838, "Tạo lại session an toàn\n& mở My tasks / trang đích", w=200, h=48, x=L1M)
    d.n("a5", "action", 0, 838, "Vào giao diện chính Kairo", w=186, h=44, x=L0)
    d.n("end", "final", 0, 904, x=L0)

    d.e("init", "a1")
    d.e("a1", "d0", sp="right", dp="left")
    d.e("d0", "a_out", "[Đăng xuất]", sp="right", dp="top", gt=0.45, gdy=-11)
    d.e("a_out", "ff_out")
    d.e("d0", "d_branch", "[Đăng nhập /\nQuên MK]", gt=0.46, gdx=8)

    d.e("d_branch", "a_fp", "[Quên MK]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("a_fp", "ds_fp", sp="right", dp="left")
    d.e("ds_fp", "sig_fp", sp="right", dp="left")
    d.e("sig_fp", "a_fp2", sp="bottom", dp="right")
    d.e("a_fp2", "ff_fp")

    d.e("d_branch", "a2", "[Đăng nhập]", sp="bottom", dp="top",
        waypoints=[(d.lane_center(1, L1M), d.content_top + 486), (d.lane_center(0, L0), d.content_top + 486)],
        gseg=0, gt=0.68, gdx=8)
    d.e("a2", "a3", sp="right", dp="left")
    d.e("a3", "ds_u", sp="right", dp="left")
    d.e("a3", "d1")
    d.e("d1", "e1", "[Sai / bị chặn]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "d2", "[Đúng mật khẩu]", gt=0.46, gdx=8)
    d.e("d2", "e2", "[Tài khoản bị khóa]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e2", "ff2")
    d.e("d2", "a4", "[Hoạt động]", gt=0.45, gdx=8)
    d.e("a4", "a5", sp="left", dp="right")
    d.e("a5", "end")
    return d


def uc01_03() -> ActivityDiagram:
    d = _d3("Người dùng")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Mở hộp Settings hoặc\nSet out of office ở avatar", w=194, h=48, x=L0)
    d.n("a2", "action", 0, 174, "Chỉnh mục: Profile, Account,\nDisplay, Schedule, Navigation", w=204, h=48, x=L0)
    d.n("d0", "decision", 1, 174, x=L1M)

    d.n("a_loc", "action", 1, 248, "Lưu Theme (Light/Dark/System)\nvào localStorage (kairo.theme)", w=194, h=48, x=L1R)
    d.n("ff_loc", "flow_final", 1, 310, x=L1R)

    d.n("a3", "action", 1, 336, "Kiểm tra đầu vào:\nMK cũ, bước 15p, ngày nghỉ", w=200, h=48, x=L1M)
    d.n("d1", "decision", 1, 416, x=L1M)
    d.n("e1", "action", 1, 416, "Trả 422: báo lỗi trường,\nkhông ghi thay đổi", w=170, h=44, x=L1R)
    d.n("ff1", "flow_final", 1, 476, x=L1R)

    d.n("d2", "decision", 1, 536, x=L1M)
    d.n("a_out", "action", 1, 536, "Đăng xuất các phiên khác\n(Auth::logoutOtherDevices)", w=180, h=46, x=L1R)
    d.n("m1", "merge", 1, 616, x=L1M)

    d.n("db1", "action", 2, 650, "Lưu hồ sơ, mật khẩu, giờ làm,\nnghỉ trưa, Out of office", w=214, h=48, x=L2)
    d.n("ds1", "datastore", 2, 720, "users, working_hours,\naway_ranges", w=196, h=48, x=L2)
    d.n("a4", "action", 1, 788, "Áp dụng ngay giao diện &\ngiữ nguyên hộp Settings mở", w=204, h=48, x=L1M)
    d.n("a5", "action", 0, 788, "Nhận toast xác nhận\nvà tiếp tục làm việc", w=184, h=46, x=L0)
    d.n("end", "final", 0, 856, x=L0)

    d.e("init", "a1")
    d.e("a1", "a2")
    d.e("a2", "d0", sp="right", dp="left")
    d.e("d0", "a_loc", "[Chỉ đổi Theme]", sp="right", dp="top", gt=0.48, gdy=-11)
    d.e("a_loc", "ff_loc")
    d.e("d0", "a3", "[Cài đặt máy chủ]", gt=0.46, gdx=8)
    d.e("a3", "d1")
    d.e("d1", "e1", "[Không hợp lệ]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "d2", "[Hợp lệ]", gt=0.46, gdx=8)
    d.e("d2", "a_out", "[Đăng xuất\nphiên khác]", sp="right", dp="left", gt=0.48, gdy=-17)
    d.e("a_out", "m1", sp="bottom", dp="right")
    d.e("d2", "m1", "[Cài đặt khác]", gt=0.45, gdx=8)
    d.e("m1", "db1", sp="bottom", dp="left")
    d.e("db1", "ds1")
    d.e("ds1", "a4", sp="left", dp="right")
    d.e("a4", "a5", sp="left", dp="right")
    d.e("a5", "end")
    return d


# ==============================================================================
# MODULE 02: CÔNG VIỆC (8 UC)
# ==============================================================================

def uc02_01() -> ActivityDiagram:
    d = _d3("Người dùng")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Bấm Add task / Milestone\nhoặc chọn ngày trên Calendar", w=202, h=48, x=L0)
    d.n("a2", "action", 0, 172, "Gõ tiêu đề việc và nhấn Enter", w=194, h=44, x=L0)
    d.n("a3", "action", 1, 172, "Kiểm tra quyền Biên tập &\ndự án chưa lưu trữ", w=194, h=48, x=L1M)

    d.n("d1", "decision", 1, 250, x=L1M)
    d.n("e1", "action", 1, 250, "Trả 403:\nChỉ xem / dự án lưu trữ", w=168, h=44, x=L1R)
    d.n("ff1", "flow_final", 1, 310, x=L1R)

    d.n("d2", "decision", 1, 372, x=L1M)
    d.n("e2", "action", 1, 372, "Báo lỗi 422 tại ô:\ntiêu đề rỗng / > 255 ký tự", w=176, h=46, x=L1R)
    d.n("ff2", "flow_final", 1, 432, x=L1R)

    d.n("a4", "action", 1, 466, "Gán mặc định: todo, section/\nfield của nhóm (BR02.01, BR04.03)", w=214, h=48, x=L1M)
    d.n("db1", "action", 2, 466, "Lưu việc/mốc mới &\nghi nhật ký thao tác", w=194, h=48, x=L2)
    d.n("ds1", "datastore", 2, 536, "tasks, audit_logs", w=164, h=42, x=L2)

    d.n("a5", "action", 1, 600, "Chèn dòng mới vào view;\ngiữ ô nhập ở dưới để thêm tiếp", w=210, h=48, x=L1M)
    d.n("a6", "action", 0, 600, "Thấy việc mới (hoặc panel\nđặt hạn nếu tạo Milestone)", w=196, h=48, x=L0)
    d.n("end", "final", 0, 670, x=L0)

    d.e("init", "a1")
    d.e("a1", "a2")
    d.e("a2", "a3", sp="right", dp="left")
    d.e("a3", "d1")
    d.e("d1", "e1", "[Không đủ quyền]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "d2", "[Có quyền]", gt=0.46, gdx=8)
    d.e("d2", "e2", "[Tiêu đề sai]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e2", "ff2")
    d.e("d2", "a4", "[Hợp lệ]", gt=0.45, gdx=8)
    d.e("a4", "db1", sp="right", dp="left")
    d.e("db1", "ds1")
    d.e("ds1", "a5", sp="bottom", dp="right")
    d.e("a5", "a6", sp="left", dp="right")
    d.e("a6", "end")
    return d


def uc02_02() -> ActivityDiagram:
    d = _d3("Người dùng")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Bấm + Create ở thanh trên\n(hoặc Create follow-up task)", w=202, h=48, x=L0)
    d.n("d0", "decision", 1, 96, x=L1M)
    d.n("a_other", "action", 1, 174, "Mở luồng khác:\nProject / Page / Message / Invite", w=208, h=48, x=L1R)
    d.n("ff_other", "flow_final", 1, 236, x=L1R)

    d.n("a2", "action", 0, 260, "Nhập Title, Description, Due,\nProject, Assignee, Milestone", w=202, h=48, x=L0)
    d.n("a3", "action", 1, 260, "Lọc HTML mô tả (BR02.07) &\nkiểm tra hợp lệ (POST /tasks)", w=206, h=48, x=L1M)
    d.n("db1", "action", 2, 338, "Tạo việc mới (todo)\nvà ghi nhật ký", w=186, h=46, x=L2)
    d.n("ds1", "datastore", 2, 404, "tasks, audit_logs", w=164, h=42, x=L2)

    d.n("d1", "decision", 1, 470, x=L1M)
    d.n("a4", "action", 1, 526, "Gọi PATCH giao cho\nAssignee đã chọn", w=164, h=46, x=L1R)
    d.n("d2", "decision", 1, 602, x=L1R)
    d.n("e1", "action", 1, 678, "Toast tạo thành công\nkèm '(not assigned: …)'", w=170, h=46, x=L1R)
    d.n("db2", "action", 2, 602, "Cập nhật assignee_id &\ntạo Inbox assigned", w=196, h=46, x=L2)
    d.n("ds2", "datastore", 2, 670, "tasks, inbox_notifications", w=198, h=42, x=L2)

    d.n("m1", "merge", 1, 744, x=L1M)
    d.n("a5", "action", 0, 744, "Nhận toast có link mở việc &\nđồng bộ danh sách đang xem", w=204, h=48, x=L0)
    d.n("end", "final", 0, 812, x=L0)

    d.e("init", "a1")
    d.e("a1", "d0", sp="right", dp="left")
    d.e("d0", "a_other", "[Mục khác ngoài Task]", sp="right", dp="top", gt=0.48, gdy=-11)
    d.e("a_other", "ff_other")
    d.e("d0", "a2", "[Chọn Task / Follow-up]", sp="bottom", dp="top",
        waypoints=[(d.lane_center(1, L1M), d.content_top + 174), (d.lane_center(0, L0), d.content_top + 174)],
        gseg=0, gt=0.48, gdx=8)
    d.e("a2", "a3", sp="right", dp="left")
    d.e("a3", "db1", sp="bottom", dp="left")
    d.e("db1", "ds1")
    d.e("ds1", "d1", sp="bottom", dp="top",
        waypoints=[(d.lane_center(2, L2), d.content_top + 440), (d.lane_center(1, L1M), d.content_top + 440)])
    d.e("d1", "a4", "[Có chọn Assignee]", sp="right", dp="top", gt=0.48, gdy=-11)
    d.e("a4", "d2")
    d.e("d2", "e1", "[Giao lỗi]", gt=0.45, gdx=8)
    d.e("e1", "m1", sp="bottom", dp="right")
    d.e("d2", "db2", "[Hợp lệ]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("db2", "ds2")
    d.e("ds2", "m1", sp="bottom", dp="bottom", via_y=d.content_top + 776)
    d.e("d1", "m1", "[Không giao]", gt=0.45, gdx=8)
    d.e("m1", "a5", sp="left", dp="right")
    d.e("a5", "end")
    return d


def uc02_03() -> ActivityDiagram:
    d = _d3("Người dùng")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Bấm dòng việc (hoặc ?task=id)\nđể mở panel chi tiết", w=200, h=48, x=L0)
    d.n("a2", "action", 1, 96, "Kiểm tra quyền xem (BR02.05)\n& nạp chi tiết, field, activity", w=208, h=48, x=L1M)
    d.n("d0", "decision", 1, 174, x=L1M)
    d.n("a_ro", "action", 0, 174, "Xem ở chế độ chỉ đọc\n(Chỉ xem / dự án lưu trữ)", w=194, h=46, x=L0)
    d.n("ff_ro", "flow_final", 0, 236, x=L0)

    d.n("a3", "action", 0, 322, "Sửa tên, mô tả, hạn/lặp,\nngười phụ trách, dự án, field", w=202, h=48, x=L0)
    d.n("a4", "action", 1, 322, "Kiểm tra Policy, Field access,\nHTML mô tả & quy tắc ngày", w=206, h=48, x=L1M)
    d.n("d1", "decision", 1, 400, x=L1M)
    d.n("e1", "action", 1, 400, "Trả 422 / 403: báo lỗi\ntại ô & giữ giá trị cũ", w=182, h=46, x=L1R)
    d.n("ff1", "flow_final", 1, 460, x=L1R)

    d.n("fork1", "fork", 1, 496, w=360, h=6, x=0.50)
    d.n("a5a", "action", 1, 560, "Dời việc chờ theo\ndependency_shift (đổi hạn)", w=186, h=48, x=0.24)
    d.n("a5b", "action", 1, 560, "Xử lý hệ quả giao việc /\nchuyển dự án / mốc (BR02.03–10)", w=196, h=48, x=0.76)
    d.n("db1", "action", 2, 560, "Cập nhật việc, gộp History 5p\n& báo @mention / assigned", w=214, h=48, x=L2)
    d.n("ds1", "datastore", 2, 634, "tasks, time_blocks, audit_logs,\ninbox_notifications", w=220, h=48, x=L2)
    d.n("join1", "join", 1, 696, w=360, h=6, x=0.50)

    d.n("a6", "action", 0, 758, "Đồng bộ tức thì trên mọi view\n& hiện toast Undo (nếu có)", w=202, h=48, x=L0)
    d.n("end", "final", 0, 826, x=L0)

    d.e("init", "a1")
    d.e("a1", "a2", sp="right", dp="left")
    d.e("a2", "d0")
    d.e("d0", "a_ro", "[Chỉ xem]", sp="left", dp="right", gt=0.48, gdy=-11)
    d.e("a_ro", "ff_ro")
    d.e("d0", "a3", "[Được sửa]", sp="bottom", dp="top",
        waypoints=[(d.lane_center(1, L1M), d.content_top + 274), (d.lane_center(0, L0), d.content_top + 274)],
        gseg=0, gt=0.45, gdx=8)
    d.e("a3", "a4", sp="right", dp="left")
    d.e("a4", "d1")
    d.e("d1", "e1", "[Vi phạm luật]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "fork1", "[Hợp lệ]", dp="top:auto", gt=0.45, gdx=8)
    d.e("fork1", "a5a", sp="bottom:auto")
    d.e("fork1", "a5b", sp="bottom:auto")
    d.e("fork1", "db1", sp="right", dp="top")
    d.e("db1", "ds1")
    d.e("a5a", "join1", dp="top:auto")
    d.e("a5b", "join1", dp="top:auto")
    d.e("ds1", "join1", sp="bottom", dp="right")
    d.e("join1", "a6", sp="bottom:0.25", dp="right")
    d.e("a6", "end")
    return d


def uc02_04() -> ActivityDiagram:
    d = _d3("Người dùng")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Bấm vòng tròn / Mark complete\n(hoặc bấm lại để mở lại)", w=204, h=48, x=L0)
    d.n("a2", "action", 1, 96, "Kiểm tra quyền sửa &\ntrạng thái hiện tại (BR02.02)", w=200, h=48, x=L1M)
    d.n("d1", "decision", 1, 174, x=L1M)
    d.n("e1", "action", 1, 174, "Trả 422 / 403:\nkhông thể đổi trạng thái", w=168, h=44, x=L1R)
    d.n("ff1", "flow_final", 1, 232, x=L1R)

    d.n("d2", "decision", 1, 286, x=L1M)
    d.n("db_reopen", "action", 2, 286, "Đổi done → todo, xóa completed_at\n(không phục hồi khối giờ cũ)", w=222, h=48, x=L2)
    d.n("ds_reopen", "datastore", 2, 356, "tasks, audit_logs", w=168, h=42, x=L2)

    d.n("fork1", "fork", 1, 416, w=360, h=6, x=0.50)
    d.n("a3a", "action", 1, 482, "Trả giờ: xóa khối chưa chạy,\ncắt khối đang chạy (BR06.05)", w=192, h=48, x=0.24)
    d.n("a3b", "action", 1, 482, "Hủy mốc nhắc còn lại &\nbáo hết bị chặn (BR02.11)", w=190, h=48, x=0.76)
    d.n("db_done", "action", 2, 482, "Đặt done + completed_at;\nsinh lần lặp mới nếu có lặp", w=214, h=48, x=L2)
    d.n("ds_done", "datastore", 2, 556, "tasks, time_blocks,\ninbox_notifications, audit_logs", w=220, h=48, x=L2)
    d.n("join1", "join", 1, 618, w=360, h=6, x=0.50)

    d.n("m1", "merge", 1, 680, x=L1M)
    d.n("a4", "action", 0, 680, "Cập nhật giao diện &\nhiện toast Undo cả lô", w=194, h=48, x=L0)
    d.n("end", "final", 0, 748, x=L0)

    d.e("init", "a1")
    d.e("a1", "a2", sp="right", dp="left")
    d.e("a2", "d1")
    d.e("d1", "e1", "[Không hợp lệ]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "d2", "[Hợp lệ]", gt=0.45, gdx=8)

    d.e("d2", "db_reopen", "[Mở lại: done → todo]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("db_reopen", "ds_reopen")
    d.e("ds_reopen", "m1", sp="right", dp="right", via_x=d.lane_x[2] + 276)

    d.e("d2", "fork1", "[Hoàn thành: todo → done]", dp="top:auto", gt=0.46, gdx=8)
    d.e("fork1", "a3a", sp="bottom:auto")
    d.e("fork1", "a3b", sp="bottom:auto")
    d.e("fork1", "db_done", sp="right", dp="top")
    d.e("db_done", "ds_done")
    d.e("a3a", "join1", dp="top:auto")
    d.e("a3b", "join1", dp="top:auto")
    d.e("ds_done", "join1", sp="bottom", dp="right")
    d.e("join1", "m1", sp="bottom:auto")
    d.e("m1", "a4", sp="left", dp="right")
    d.e("a4", "end")
    return d


def uc02_05() -> ActivityDiagram:
    d = _d3("Người dùng")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Add subtask, sửa tên/hạn/người\nhoặc Convert to / Remove subtask", w=210, h=50, x=L0)
    d.n("a2", "action", 1, 96, "Kiểm tra quy tắc 1 cấp (BR02.09),\nquyền sửa & người phụ trách", w=214, h=50, x=L1M)
    d.n("d1", "decision", 1, 178, x=L1M)
    d.n("e1", "action", 1, 178, "Trả 422: cha là việc con /\nviệc đã có việc con riêng", w=186, h=46, x=L1R)
    d.n("ff1", "flow_final", 1, 238, x=L1R)

    d.n("d2", "decision", 1, 276, x=L1M)
    d.n("a_cf", "action", 0, 348, "Xác nhận chuyển dự án theo\nviệc cha (Move and convert)", w=202, h=48, x=L0)
    d.n("m1", "merge", 1, 420, x=L1M)

    d.n("db1", "action", 2, 420, "Lưu việc con / đổi parent_id,\nbỏ hoặc gán lại section & ghi log", w=218, h=48, x=L2)
    d.n("ds1", "datastore", 2, 490, "tasks, audit_logs", w=164, h=42, x=L2)
    d.n("a3", "action", 1, 552, "Cập nhật bộ đếm việc con trên\nviệc cha & đồng bộ My tasks", w=206, h=48, x=L1M)
    d.n("a4", "action", 0, 552, "Thấy việc con cập nhật\nvà toast Undo (nếu đổi cha)", w=196, h=48, x=L0)
    d.n("end", "final", 0, 620, x=L0)

    d.e("init", "a1")
    d.e("a1", "a2", sp="right", dp="left")
    d.e("a2", "d1")
    d.e("d1", "e1", "[Vi phạm BR02.09]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "d2", "[Hợp lệ]", gt=0.45, gdx=8)
    d.e("d2", "a_cf", "[Đổi cha khác dự án]", sp="left", dp="top", gseg=0, gt=0.45, gdy=-11)
    d.e("a_cf", "m1", sp="right", dp="left")
    d.e("d2", "m1", "[Cùng nơi]", gt=0.45, gdx=8)
    d.e("m1", "db1", sp="right", dp="left")
    d.e("db1", "ds1")
    d.e("ds1", "a3", sp="bottom", dp="right")
    d.e("a3", "a4", sp="left", dp="right")
    d.e("a4", "end")
    return d


def uc02_06() -> ActivityDiagram:
    d = _d3("Người dùng")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Chọn Add/Remove dependency\ntrong panel hoặc kéo trên Gantt", w=206, h=48, x=L0)
    d.n("d0", "decision", 1, 96, x=L1M)

    d.n("db_del", "action", 2, 168, "Xóa liên kết phụ thuộc FS\n& ghi nhật ký", w=196, h=46, x=L2)
    d.n("ds_del", "datastore", 2, 232, "task_dependencies, audit_logs", w=210, h=42, x=L2)

    d.n("a2", "action", 1, 240, "Kiểm tra cùng dự án, không tự nối,\nkhông trùng & không tạo vòng lặp", w=218, h=50, x=L1M)
    d.n("d1", "decision", 1, 322, x=L1M)
    d.n("e1", "action", 1, 322, "Trả 422: khác dự án /\ntrùng cặp / gây vòng lặp", w=174, h=46, x=L1R)
    d.n("ff1", "flow_final", 1, 382, x=L1R)

    d.n("db_add", "action", 2, 412, "Lưu quan hệ A chờ B (FS)\nvà ghi nhật ký", w=196, h=46, x=L2)
    d.n("ds_add", "datastore", 2, 478, "task_dependencies, audit_logs", w=210, h=42, x=L2)

    d.n("m1", "merge", 1, 540, x=L1M)
    d.n("a3", "action", 1, 604, "Tính lại trạng thái đồng hồ cát &\ncảnh báo đỏ nếu xung đột ngày", w=212, h=48, x=L1M)
    d.n("a4", "action", 0, 604, "Thấy mũi tên phụ thuộc /\nđồng hồ cát cập nhật", w=190, h=48, x=L0)
    d.n("end", "final", 0, 672, x=L0)

    d.e("init", "a1")
    d.e("a1", "d0", sp="right", dp="left")
    d.e("d0", "db_del", "[Gỡ liên kết]", sp="right", dp="top", gt=0.48, gdy=-11)
    d.e("db_del", "ds_del")
    d.e("ds_del", "m1", sp="right", dp="right", via_x=d.lane_x[2] + 276)

    d.e("d0", "a2", "[Nối phụ thuộc]", gt=0.45, gdx=8)
    d.e("a2", "d1")
    d.e("d1", "e1", "[Không hợp lệ]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "db_add", "[Hợp lệ]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db_add", "ds_add")
    d.e("ds_add", "m1", sp="bottom", dp="top")
    d.e("m1", "a3")
    d.e("a3", "a4", sp="left", dp="right")
    d.e("a4", "end")
    return d


def uc02_07() -> ActivityDiagram:
    d = _d3("Người dùng")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Mở menu '…' trong panel việc,\nchọn Duplicate task", w=200, h=48, x=L0)
    d.n("a2", "action", 1, 96, "Kiểm tra quyền sửa nơi chứa\n& việc phải là cấp trên (BR02.12)", w=210, h=48, x=L1M)
    d.n("d1", "decision", 1, 176, x=L1M)
    d.n("e1", "action", 1, 176, "Trả 422 / 403: không nhân\nbản việc con / không quyền", w=176, h=46, x=L1R)
    d.n("ff1", "flow_final", 1, 236, x=L1R)

    d.n("a3", "action", 1, 272, "Dựng bản sao '(copy)' ở todo:\nlọc cột khóa theo Field access", w=210, h=48, x=L1M)
    d.n("obj1", "object", 1, 336, "Bản sao việc + việc con (1 cấp)", w=206, h=32, x=L1M)
    d.n("db1", "action", 2, 336, "Lưu bản sao cuối danh sách\ncùng việc con & field được phép", w=216, h=48, x=L2)
    d.n("ds1", "datastore", 2, 408, "tasks, audit_logs", w=164, h=42, x=L2)

    d.n("a4", "action", 1, 472, "Trả dữ liệu bản sao mới\nvà chuyển panel sang bản sao", w=204, h=48, x=L1M)
    d.n("a5", "action", 0, 472, "Xem & chỉnh sửa bản sao mới", w=190, h=44, x=L0)
    d.n("end", "final", 0, 540, x=L0)

    d.e("init", "a1")
    d.e("a1", "a2", sp="right", dp="left")
    d.e("a2", "d1")
    d.e("d1", "e1", "[Không hợp lệ]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "a3", "[Hợp lệ]", gt=0.45, gdx=8)
    d.e("a3", "obj1")
    d.e("obj1", "db1", sp="right", dp="left")
    d.e("db1", "ds1")
    d.e("ds1", "a4", sp="left", dp="right")
    d.e("a4", "a5", sp="left", dp="right")
    d.e("a5", "end")
    return d


def uc02_08() -> ActivityDiagram:
    d = _d3("Người dùng")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Chọn Delete task ở menu '…'\n(không hỏi xác nhận lại)", w=198, h=48, x=L0)
    d.n("a2", "action", 1, 96, "Kiểm tra quyền xóa\n(TaskPolicy::delete = update)", w=204, h=48, x=L1M)
    d.n("d1", "decision", 1, 174, x=L1M)
    d.n("e1", "action", 1, 174, "Trả 403: Chỉ xem hoặc\ndự án đã lưu trữ", w=168, h=44, x=L1R)
    d.n("ff1", "flow_final", 1, 232, x=L1R)

    d.n("db1", "action", 2, 266, "Xóa mềm theo lô (batch_id):\nviệc, việc con, bình luận, tệp", w=216, h=48, x=L2)
    d.n("ds1", "datastore", 2, 336, "tasks, comments, attachments,\naudit_logs", w=216, h=48, x=L2)
    d.n("a3", "action", 1, 404, "Giữ liên kết phụ thuộc (không\nchặn ai), ẩn khối giờ & trả batch", w=216, h=48, x=L1M)
    d.n("a4", "action", 0, 404, "Thấy toast 'Task deleted · Undo'", w=206, h=44, x=L0)
    d.n("d2", "decision", 0, 476, x=L0)
    d.n("a_undo", "action", 1, 476, "Gọi hoàn tác cả lô\n(UC15.01 — POST /undo/{batch})", w=206, h=46, x=L1M)
    d.n("m1", "merge", 0, 554, x=L0)
    d.n("end", "final", 0, 616, x=L0)

    d.e("init", "a1")
    d.e("a1", "a2", sp="right", dp="left")
    d.e("a2", "d1")
    d.e("d1", "e1", "[Không đủ quyền]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "db1", "[Có quyền]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db1", "ds1")
    d.e("ds1", "a3", sp="bottom", dp="right")
    d.e("a3", "a4", sp="left", dp="right")
    d.e("a4", "d2")
    d.e("d2", "a_undo", "[Bấm Undo]", sp="right", dp="left", gt=0.45, gdy=-11)
    d.e("a_undo", "m1", sp="bottom", dp="right")
    d.e("d2", "m1", "[Vào Trash\n30 ngày]", gt=0.48, gdx=-10, ga="end")
    d.e("m1", "end")
    return d


# ==============================================================================
# MODULE 03: DỰ ÁN VÀ THÀNH VIÊN (7 UC)
# ==============================================================================

def uc03_01() -> ActivityDiagram:
    d = _d3("Người dùng / Chủ dự án")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Chọn thao tác: Tạo mới (Gallery)\n/ Sửa cài đặt / Lưu trữ / Xóa", w=210, h=48, x=L0)
    d.n("d0", "decision", 1, 96, x=L1M)

    # Nhánh Sửa / Lưu trữ / Xóa / Set status / Save template
    d.n("a_mgmt", "action", 1, 174, "Kiểm tra quyền Chủ dự án\n(hoặc Biên tập khi Set status)", w=196, h=48, x=L1R)
    d.n("d_perm", "decision", 1, 250, x=L1R)
    d.n("e_perm", "action", 1, 324, "Trả 403 / 422:\nkhông đủ quyền hoặc tên sai", w=182, h=46, x=L1R)
    d.n("ff_perm", "flow_final", 1, 384, x=L1R)

    d.n("db_mgmt", "action", 2, 250, "Cập nhật dự án / lưu trữ /\nxóa mềm theo lô / lưu mẫu", w=210, h=48, x=L2)
    d.n("ds_mgmt", "datastore", 2, 322, "projects, status_updates,\nproject_templates, audit_logs", w=218, h=48, x=L2)

    # Nhánh Tạo dự án mới (đi xuống từ d0.bottom rồi qua a2 ở y=424)
    d.n("a2", "action", 0, 424, "Chọn Blank hoặc Mẫu, nhập tên,\nmàu, Work days, tab & email mời", w=210, h=50, x=L0)
    d.n("a3", "action", 1, 424, "Kiểm tra tên ≤ 100 ký tự &\nquyền sở hữu mẫu (BR03.08–10)", w=212, h=48, x=L1M)
    d.n("d1", "decision", 1, 504, x=L1M)
    d.n("e1", "action", 1, 504, "Báo lỗi 422 tại biểu mẫu", w=170, h=42, x=L1R)
    d.n("ff1", "flow_final", 1, 562, x=L1R)

    d.n("db_new", "action", 2, 592, "Tạo dự án, gán Owner, dựng\nsection, field, tab, việc từ mẫu", w=218, h=48, x=L2)
    d.n("ds_new", "datastore", 2, 664, "projects, project_members,\nfields, views, tasks", w=210, h=48, x=L2)
    d.n("a4", "action", 1, 732, "Gửi lời mời (nếu có email) &\nchuyển tới trang dự án", w=206, h=48, x=L1M)

    d.n("m1", "merge", 1, 798, x=L1M)
    d.n("a5", "action", 0, 798, "Xem trang dự án / kết quả", w=202, h=44, x=L0)
    d.n("end", "final", 0, 864, x=L0)

    d.e("init", "a1")
    d.e("a1", "d0", sp="right", dp="left")
    d.e("d0", "a_mgmt", "[Sửa / Lưu trữ / Xóa / Mẫu]", sp="right", dp="top", gt=0.48, gdy=-11)
    d.e("a_mgmt", "d_perm")
    d.e("d_perm", "e_perm", "[Lỗi]", gt=0.45, gdx=8)
    d.e("e_perm", "ff_perm")
    d.e("d_perm", "db_mgmt", "[Hợp lệ]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("db_mgmt", "ds_mgmt")
    d.e("ds_mgmt", "m1", sp="right", dp="right", via_x=d.lane_x[2] + 276)

    d.e("d0", "a2", "[Tạo dự án mới]", sp="bottom", dp="top",
        waypoints=[(d.lane_center(1, L1M), d.content_top + 360), (d.lane_center(0, L0), d.content_top + 360)],
        gseg=0, gt=0.45, gdx=8)
    d.e("a2", "a3", sp="right", dp="left")
    d.e("a3", "d1")
    d.e("d1", "e1", "[Sai]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "db_new", "[Hợp lệ]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db_new", "ds_new")
    d.e("ds_new", "a4", sp="bottom", dp="right")
    d.e("a4", "m1")
    d.e("m1", "a5", sp="left", dp="right")
    d.e("a5", "end")
    return d


def uc03_02() -> ActivityDiagram:
    d = _d3("Người dùng")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Mở trang Projects (/projects)", w=194, h=44, x=L0)
    d.n("db1", "action", 2, 96, "Truy vấn các dự án người dùng\nlà thành viên kèm vai trò & status", w=224, h=48, x=L2)
    d.n("ds1", "datastore", 2, 166, "projects, project_members,\nstatus_updates", w=206, h=48, x=L2)
    d.n("a2", "action", 1, 226, "Hiển thị danh sách dự án\n(dự án lưu trữ xếp cuối)", w=200, h=48, x=L1M)

    d.n("a3", "action", 0, 306, "Tìm tên, lọc (Owner/Role/Status/\nStarred), sắp xếp hoặc bấm sao", w=210, h=50, x=L0)
    d.n("d0", "decision", 1, 306, x=L1M)
    d.n("a_filt", "action", 1, 386, "Lọc & sắp xếp trên trình duyệt\n(hiện Clear nếu rỗng)", w=208, h=48, x=L1M)
    d.n("d1", "decision", 1, 386, x=L1R)
    d.n("e1", "action", 1, 464, "Trả 403: dự án đã lưu trữ\nkhông gắn sao được (BR03.04)", w=188, h=48, x=L1R)
    d.n("ff1", "flow_final", 1, 526, x=L1R)

    d.n("db2", "action", 2, 386, "Cập nhật project_members.starred\ncủa riêng người dùng", w=220, h=48, x=L2)
    d.n("ds2", "datastore", 2, 456, "project_members", w=164, h=42, x=L2)

    d.n("m1", "merge", 1, 578, x=L1M)
    d.n("a4", "action", 0, 578, "Cập nhật mục Starred trên thanh\nbên & bảng Projects tức thì", w=206, h=48, x=L0)
    d.n("end", "final", 0, 646, x=L0)

    d.e("init", "a1")
    d.e("a1", "db1", sp="right", dp="left")
    d.e("db1", "ds1")
    d.e("ds1", "a2", sp="bottom", dp="right")
    d.e("a2", "a3", sp="left", dp="top")
    d.e("a3", "d0", sp="right", dp="left")
    d.e("d0", "a_filt", "[Tìm / Lọc / Sắp xếp]", gt=0.45, gdx=8)
    d.e("a_filt", "m1")
    d.e("d0", "d1", "[Gắn / bỏ sao]", sp="right", dp="top", gt=0.48, gdy=-11)
    d.e("d1", "e1", "[Dự án lưu trữ]", gt=0.45, gdx=8)
    d.e("e1", "ff1")
    d.e("d1", "db2", "[Đang hoạt động]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("db2", "ds2")
    d.e("ds2", "m1", sp="bottom", dp="right")
    d.e("m1", "a4", sp="left", dp="right")
    d.e("a4", "end")
    return d


def uc03_03() -> ActivityDiagram:
    d = _d4("Chủ dự án", "Mailgun")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Mở Share: Mời email / Link\n/ Đổi vai trò / Gỡ / Thu hồi", w=206, h=48, x=L0)
    d.n("a2", "action", 1, 96, "Kiểm tra quyền Chủ dự án,\ndự án chưa lưu trữ & giới hạn", w=206, h=48, x=L1M)
    d.n("d0", "decision", 1, 176, x=L1M)
    d.n("e0", "action", 1, 176, "Trả 403 / 422 / 429:\nkhông phép hoặc quá hạn mức", w=180, h=46, x=L1R)
    d.n("ff0", "flow_final", 1, 236, x=L1R)

    d.n("d1", "decision", 1, 294, x=L1M)
    # Nhánh Đổi vai trò / Gỡ thành viên
    d.n("a_role", "action", 1, 356, "Khóa dòng, đổi vai trò / gỡ;\nbỏ giao việc & khối giờ sau", w=204, h=48, x=L1R)
    d.n("db_role", "action", 2, 356, "Cập nhật thành viên, bỏ việc\n& Field access trong 1 lô", w=210, h=48, x=L2)
    d.n("ds_role", "datastore", 2, 428, "project_members, tasks,\ntime_blocks, fields, audit_logs", w=220, h=48, x=L2)

    # Nhánh Mời email / Invite link
    d.n("a3", "action", 1, 466, "Phân loại email (BR03.02):\nđã có tài khoản vs chưa có", w=206, h=48, x=L1M)
    d.n("d2", "decision", 1, 546, x=L1M)
    d.n("db_add", "action", 2, 546, "Thêm thẳng vào dự án &\nghi Inbox 'added'", w=200, h=46, x=L2)
    d.n("ds_add", "datastore", 2, 616, "project_members,\ninbox_notifications, audit_logs", w=218, h=48, x=L2)

    d.n("db_inv", "action", 2, 700, "Tạo token lời mời (hạn 7 ngày)\nhoặc bật/tắt Invite link", w=212, h=48, x=L2)
    d.n("ds_inv", "datastore", 2, 770, "project_invitations, audit_logs", w=214, h=42, x=L2)

    d.n("sig1", "send_signal", 3, 616, "Gửi email 'added'\nhoặc link lời mời", w=186, h=46, x=L3)

    d.n("m1", "merge", 1, 846, x=L1M)
    d.n("a4", "action", 0, 846, "Cập nhật thành viên &\nPending invitations (báo lỗi)", w=210, h=48, x=L0)
    d.n("end", "final", 0, 914, x=L0)

    d.e("init", "a1")
    d.e("a1", "a2", sp="right", dp="left")
    d.e("a2", "d0")
    d.e("d0", "e0", "[Từ chối]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e0", "ff0")
    d.e("d0", "d1", "[Hợp lệ]", gt=0.46, gdx=8)

    d.e("d1", "a_role", "[Đổi vai trò / Gỡ / Thu hồi]", sp="right", dp="top", gt=0.48, gdy=-11)
    d.e("a_role", "db_role", sp="right", dp="left")
    d.e("db_role", "ds_role")
    d.e("ds_role", "m1", sp="bottom", dp="top", via_x=d.lane_x[1] + 490)

    d.e("d1", "a3", "[Mời email / Link]", gt=0.45, gdx=8)
    d.e("a3", "d2")
    d.e("d2", "db_add", "[Đã có tài khoản]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("db_add", "ds_add")
    d.e("ds_add", "sig1", sp="right", dp="left")
    d.e("d2", "db_inv", "[Chưa có TK / Link]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db_inv", "ds_inv")
    d.e("ds_inv", "sig1", sp="right", dp="bottom",
        waypoints=[(d.lane_center(3, L3), d.content_top + 770)])
    d.e("sig1", "m1", sp="right", dp="right", via_x=d.lane_x[3] + 230)
    d.e("m1", "a4", sp="left", dp="right")
    d.e("a4", "end")
    return d


def uc03_04() -> ActivityDiagram:
    d = _d3("Khách / Người dùng")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Mở liên kết mời\n(/invitations/{token})", w=190, h=48, x=L0)
    d.n("d0", "decision", 1, 96, x=L1M)
    d.n("a_auth", "action", 0, 174, "Đăng nhập hoặc Đăng ký\nrồi quay lại link mời", w=194, h=48, x=L0)
    d.n("m0", "merge", 1, 198, x=L1M)
    d.n("a2", "action", 1, 266, "Kiểm tra token, hạn 7 ngày,\ntrạng thái dự án & khớp email", w=210, h=48, x=L1M)
    d.n("ds0", "datastore", 2, 266, "project_invitations,\nprojects, project_members", w=206, h=48, x=L2)

    d.n("d1", "decision", 1, 328, x=L1M)
    d.n("e1", "action", 1, 328, "Báo lỗi: link hỏng / hết hạn\n/ đã dùng / sai email / lưu trữ", w=198, h=48, x=L1R)
    d.n("ff1", "flow_final", 1, 390, x=L1R)

    d.n("d2", "decision", 1, 452, x=L1M)
    d.n("a_has", "action", 1, 452, "Mở thẳng trang dự án\n(giữ nguyên vai trò)", w=180, h=46, x=L1R)
    d.n("ff2", "flow_final", 1, 512, x=L1R)

    d.n("a3", "action", 0, 544, "Xem tên dự án, vai trò &\nbấm Join project", w=190, h=48, x=L0)
    d.n("db1", "action", 2, 544, "Thêm thành viên, đánh dấu\naccepted_at & ghi nhật ký", w=210, h=48, x=L2)
    d.n("ds1", "datastore", 2, 616, "project_members,\nproject_invitations, audit_logs", w=218, h=48, x=L2)

    d.n("a4", "action", 1, 684, "Mở trang dự án với vai trò mới", w=200, h=44, x=L1M)
    d.n("a5", "action", 0, 684, "Bắt đầu cộng tác trong dự án", w=190, h=44, x=L0)
    d.n("end", "final", 0, 750, x=L0)

    d.e("init", "a1")
    d.e("a1", "d0", sp="right", dp="left")
    d.e("d0", "m0", "[Đã đăng nhập]", gt=0.72, gdx=8)
    d.e("d0", "a_auth", "[Chưa đăng nhập]", sp="right", dp="top",
        waypoints=[(d.lane_center(1, L1M) + 132, d.content_top + 96), (d.lane_center(1, L1M) + 132, d.content_top + 136), (d.lane_center(0, L0), d.content_top + 136)],
        gseg=0, gt=0.56, gdy=-12)
    d.e("a_auth", "m0", sp="right", dp="left")
    d.e("m0", "a2")
    d.e("a2", "ds0", sp="right", dp="left")
    d.e("a2", "d1")
    d.e("d1", "e1", "[Không hợp lệ]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "d2", "[Hợp lệ]", gt=0.46, gdx=8)
    d.e("d2", "a_has", "[Đã là thành viên]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("a_has", "ff2")
    d.e("d2", "a3", "[Chưa tham gia]", sp="left", dp="top", gseg=0, gt=0.45, gdy=-11)
    d.e("a3", "db1", sp="right", dp="left")
    d.e("db1", "ds1")
    d.e("ds1", "a4", sp="left", dp="right")
    d.e("a4", "a5", sp="left", dp="right")
    d.e("a5", "end")
    return d


def uc03_05() -> ActivityDiagram:
    d = _d3("Thành viên")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Mở menu ⌄ dự án, chọn\nLeave project & xác nhận Leave", w=206, h=48, x=L0)
    d.n("a2", "action", 1, 96, "Khóa dòng thành viên &\nkiểm tra vai trò hiện tại", w=200, h=48, x=L1M)
    d.n("d1", "decision", 1, 174, x=L1M)
    d.n("e1", "action", 1, 174, "Trả 422: Chủ dự án phải\nchuyển chủ trước khi rời", w=178, h=46, x=L1R)
    d.n("ff1", "flow_final", 1, 234, x=L1R)

    d.n("fork1", "fork", 1, 274, w=360, h=6, x=0.50)
    d.n("a3a", "action", 1, 338, "Bỏ giao việc, xóa khối giờ\ntương lai & planned_on", w=186, h=48, x=0.24)
    d.n("a3b", "action", 1, 338, "Gỡ collaborator, Field access\n& bỏ giá trị field cá nhân", w=190, h=48, x=0.76)
    d.n("db1", "action", 2, 338, "Xóa dòng thành viên &\nghi 1 lô nhật ký (không Undo)", w=212, h=48, x=L2)
    d.n("ds1", "datastore", 2, 414, "project_members, tasks,\ntime_blocks, task_collaborators,\nfields, audit_logs", w=222, h=60, x=L2)
    d.n("join1", "join", 1, 478, w=360, h=6, x=0.50)

    d.n("a4", "action", 0, 540, "Về trang Projects kèm toast\n(bình luận giữ nguyên)", w=200, h=48, x=L0)
    d.n("end", "final", 0, 608, x=L0)

    d.e("init", "a1")
    d.e("a1", "a2", sp="right", dp="left")
    d.e("a2", "d1")
    d.e("d1", "e1", "[Là Chủ dự án]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "fork1", "[Không phải Chủ]", dp="top:auto", gt=0.45, gdx=8)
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


def uc03_06() -> ActivityDiagram:
    d = _d3("Chủ dự án / Quản trị viên")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Mở Share (hoặc Admin Users),\nchọn Biên tập → Owner & xác nhận", w=214, h=50, x=L0)
    d.n("a2", "action", 1, 96, "Kiểm tra quyền chuyển chủ\n(Chủ hoặc Admin khi chủ bị khóa)", w=212, h=50, x=L1M)
    d.n("d1", "decision", 1, 178, x=L1M)
    d.n("e1", "action", 1, 178, "Trả 403: không có quyền\nchuyển Chủ dự án", w=172, h=44, x=L1R)
    d.n("ff1", "flow_final", 1, 236, x=L1R)

    d.n("d2", "decision", 1, 298, x=L1M)
    d.n("e2", "action", 1, 298, "Trả 422: người nhận phải là\nBiên tập đang hoạt động", w=184, h=46, x=L1R)
    d.n("ff2", "flow_final", 1, 358, x=L1R)

    d.n("db1", "action", 2, 392, "Đổi vai trò trong 1 giao dịch:\nchủ cũ → Editor, người mới → Owner", w=228, h=50, x=L2)
    d.n("ds1", "datastore", 2, 466, "project_members, audit_logs,\ninbox_notifications", w=218, h=48, x=L2)
    d.n("a3", "action", 1, 534, "Báo Inbox cho Chủ dự án mới\n& tải lại hộp Share (không Undo)", w=210, h=48, x=L1M)
    d.n("a4", "action", 0, 534, "Thấy vai trò mới cập nhật", w=186, h=44, x=L0)
    d.n("end", "final", 0, 600, x=L0)

    d.e("init", "a1")
    d.e("a1", "a2", sp="right", dp="left")
    d.e("a2", "d1")
    d.e("d1", "e1", "[Sai quyền]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "d2", "[Đúng quyền]", gt=0.46, gdx=8)
    d.e("d2", "e2", "[Không phải\nBiên tập mở]", sp="right", dp="left", gt=0.48, gdy=-17)
    d.e("e2", "ff2")
    d.e("d2", "db1", "[Hợp lệ]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db1", "ds1")
    d.e("ds1", "a3", sp="bottom", dp="right")
    d.e("a3", "a4", sp="left", dp="right")
    d.e("a4", "end")
    return d


def uc03_07() -> ActivityDiagram:
    d = _d3("Người dùng")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Chọn Save to my fields ở cột,\nhoặc dùng/xóa mẫu ở Saved fields", w=212, h=50, x=L0)
    d.n("d0", "decision", 1, 96, x=L1M)

    d.n("a2", "action", 1, 178, "Kiểm tên ≠ Section/Story points\n& tổng số mẫu ≤ 50 (BR03.11)", w=212, h=48, x=L1M)
    d.n("d1", "decision", 1, 256, x=L1M)
    d.n("e1", "action", 1, 256, "Trả 422: tên hệ thống\nhoặc đã đủ 50 mẫu", w=168, h=44, x=L1R)
    d.n("ff1", "flow_final", 1, 314, x=L1R)

    d.n("db1", "action", 2, 344, "Lưu / cập nhật mẫu theo tên\n(kiểu, định dạng, option + màu)", w=216, h=48, x=L2)
    d.n("ds1", "datastore", 2, 414, "field_templates", w=160, h=42, x=L2)

    d.n("db2", "action", 2, 168, "Tạo field từ mẫu tại nơi mở\nhoặc xóa hẳn mẫu (nút ✕)", w=212, h=48, x=L2)
    d.n("ds2", "datastore", 2, 238, "field_templates, fields", w=186, h=42, x=L2)

    d.n("m1", "merge", 1, 476, x=L1M)
    d.n("a3", "action", 0, 476, "Cập nhật danh sách Saved fields\nhoặc cột field mới trên List", w=204, h=48, x=L0)
    d.n("end", "final", 0, 544, x=L0)

    d.e("init", "a1")
    d.e("a1", "d0", sp="right", dp="left")
    d.e("d0", "db2", "[Dùng / Xóa mẫu]", sp="right", dp="top", gt=0.48, gdy=-11)
    d.e("db2", "ds2")
    d.e("ds2", "m1", sp="right", dp="right", via_x=d.lane_x[2] + 276)

    d.e("d0", "a2", "[Lưu mẫu]", gt=0.45, gdx=8)
    d.e("a2", "d1")
    d.e("d1", "e1", "[Vi phạm]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "db1", "[Hợp lệ]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db1", "ds1")
    d.e("ds1", "m1", sp="bottom", dp="top")
    d.e("m1", "a3", sp="left", dp="right")
    d.e("a3", "end")
    return d


# ==============================================================================
# MODULE 04: VIEW VÀ TỔ CHỨC VIỆC (6 UC)
# ==============================================================================

def uc04_01() -> ActivityDiagram:
    d = _d3("Người dùng")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Mở My tasks hoặc dự án &\nchọn tab List / Board / Calendar", w=208, h=48, x=L0)
    d.n("db1", "action", 2, 96, "Nạp mọi việc chưa xong +\n50 việc đã xong đầu, views, fields", w=222, h=48, x=L2)
    d.n("ds1", "datastore", 2, 166, "tasks, views, fields,\ntask_collaborators", w=196, h=48, x=L2)
    d.n("a2", "action", 1, 226, "Dựng state trình duyệt,\nbỏ cột/lọc của field đã xóa", w=206, h=48, x=L1M)

    d.n("a3", "action", 0, 306, "Tìm, lọc, sắp xếp, nhóm;\nhoặc kéo thả / chọn nhiều việc", w=206, h=48, x=L0)
    d.n("d0", "decision", 1, 306, x=L1M)

    d.n("a_br", "action", 1, 386, "Tính nhóm/lọc ở trình duyệt\n& lưu cấu hình theo BR04.01", w=210, h=48, x=L1M)

    d.n("d1", "decision", 1, 386, x=L1R)
    d.n("e1", "action", 1, 464, "Chặn: Chỉ xem / Field khóa /\nSort chưa là Custom order", w=190, h=48, x=L1R)
    d.n("ff1", "flow_final", 1, 526, x=L1R)

    d.n("db2", "action", 2, 386, "Lưu thứ tự (position/my_position),\nđổi nhóm/hạn hoặc sửa hàng loạt", w=224, h=48, x=L2)
    d.n("ds2", "datastore", 2, 458, "tasks, audit_logs", w=164, h=42, x=L2)

    d.n("m1", "merge", 1, 578, x=L1M)
    d.n("a4", "action", 0, 578, "Hiển thị kết quả cập nhật &\ntoast Undo (khi đổi dữ liệu)", w=200, h=48, x=L0)
    d.n("end", "final", 0, 646, x=L0)

    d.e("init", "a1")
    d.e("a1", "db1", sp="right", dp="left")
    d.e("db1", "ds1")
    d.e("ds1", "a2", sp="bottom", dp="right")
    d.e("a2", "a3", sp="left", dp="top")
    d.e("a3", "d0", sp="right", dp="left")
    d.e("d0", "a_br", "[Tìm / Lọc / Nhóm]", gt=0.45, gdx=8)
    d.e("a_br", "m1")
    d.e("d0", "d1", "[Kéo thả / Sửa loạt]", sp="right", dp="top", gt=0.48, gdy=-11)
    d.e("d1", "e1", "[Không hợp lệ]", gt=0.45, gdx=8)
    d.e("e1", "ff1")
    d.e("d1", "db2", "[Hợp lệ]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("db2", "ds2")
    d.e("ds2", "m1", sp="bottom", dp="right")
    d.e("m1", "a4", sp="left", dp="right")
    d.e("a4", "end")
    return d


def uc04_02() -> ActivityDiagram:
    d = _d3("Người dùng")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Thêm/đổi tên/xóa/kéo tab,\nchỉnh Options hoặc dán Embed", w=206, h=48, x=L0)
    d.n("a2", "action", 1, 96, "Kiểm tra luật tab (BR04.01):\ncòn ≥ 1 List, nguồn Embed hợp lệ", w=214, h=48, x=L1M)
    d.n("d1", "decision", 1, 176, x=L1M)
    d.n("e1", "action", 1, 176, "Trả 422 / toast: giữ ≥ 1 List\nhoặc link Embed không hỗ trợ", w=186, h=46, x=L1R)
    d.n("ff1", "flow_final", 1, 236, x=L1R)

    d.n("d2", "decision", 1, 272, x=L1M)
    d.n("a_draft", "action", 0, 344, "Giữ bản nháp cấu hình ở trình\nduyệt; bấm Save view / Revert", w=206, h=48, x=L0)
    d.n("m1", "merge", 1, 418, x=L1M)

    d.n("a3", "action", 1, 488, "Khóa dòng chủ & đối chiếu\nversion danh sách tab", w=202, h=48, x=L1M)
    d.n("d3", "decision", 1, 566, x=L1M)
    d.n("e2", "action", 1, 566, "Trả 409: người khác vừa đổi,\ntải lại danh sách tab mới", w=188, h=46, x=L1R)
    d.n("ff2", "flow_final", 1, 626, x=L1R)

    d.n("db1", "action", 2, 658, "Lưu tab / views.config\nhoặc tạo tab mới (Save as)", w=206, h=48, x=L2)
    d.n("ds1", "datastore", 2, 728, "views, pages", w=150, h=42, x=L2)
    d.n("a4", "action", 0, 728, "Áp dụng cấu hình tab\n(mọi thành viên thấy nếu dự án)", w=206, h=48, x=L0)
    d.n("end", "final", 0, 796, x=L0)

    d.e("init", "a1")
    d.e("a1", "a2", sp="right", dp="left")
    d.e("a2", "d1")
    d.e("d1", "e1", "[Vi phạm]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "d2", "[Hợp lệ]", gt=0.45, gdx=8)
    d.e("d2", "a_draft", "[Đổi Options dự án]", sp="left", dp="top", gseg=0, gt=0.45, gdy=-11)
    d.e("a_draft", "m1", sp="right", dp="left")
    d.e("d2", "m1", "[My tasks / Đổi tab]", gt=0.45, gdx=8)
    d.e("m1", "a3")
    d.e("a3", "d3")
    d.e("d3", "e2", "[Lệch version]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e2", "ff2")
    d.e("d3", "db1", "[Khớp version]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db1", "ds1")
    d.e("ds1", "a4", sp="left", dp="right")
    d.e("a4", "end")
    return d


def uc04_03() -> ActivityDiagram:
    d = _d3("Người dùng")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Thêm, đổi tên, kéo thứ tự,\nẩn trong view hoặc xóa section", w=206, h=48, x=L0)
    d.n("d0", "decision", 1, 96, x=L1M)

    d.n("a_hide", "action", 1, 174, "Cập nhật hiddenGroups\n& hiện nút Hidden (N)", w=194, h=48, x=L1R)
    d.n("ds_v", "datastore", 2, 174, "views", w=130, h=40, x=L2)

    d.n("a2", "action", 1, 246, "Kiểm tên duy nhất, còn ≥ 1\nsection & kiểm Field::version()", w=210, h=48, x=L1M)
    d.n("d1", "decision", 1, 326, x=L1M)
    d.n("e1", "action", 1, 326, "Trả 422 / 409: trùng tên,\nsection cuối / lệch version", w=194, h=48, x=L1R)
    d.n("ff1", "flow_final", 1, 388, x=L1R)

    d.n("db1", "action", 2, 418, "Cập nhật options field Section;\nnếu xóa thì dời việc về section đầu", w=224, h=50, x=L2)
    d.n("ds1", "datastore", 2, 490, "fields, tasks, audit_logs", w=190, h=42, x=L2)

    d.n("m1", "merge", 1, 550, x=L1M)
    d.n("a3", "action", 0, 550, "Cập nhật danh sách section &\ntoast Undo (nếu xóa section)", w=202, h=48, x=L0)
    d.n("end", "final", 0, 618, x=L0)

    d.e("init", "a1")
    d.e("a1", "d0", sp="right", dp="left")
    d.e("d0", "a_hide", "[Hide in view]", sp="right", dp="top", gt=0.48, gdy=-11)
    d.e("a_hide", "ds_v", sp="right", dp="left")
    d.e("ds_v", "m1", sp="right", dp="right", via_x=d.lane_x[2] + 276)

    d.e("d0", "a2", "[Thêm / Sửa / Xóa]", gt=0.45, gdx=8)
    d.e("a2", "d1")
    d.e("d1", "e1", "[Lỗi]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "db1", "[Hợp lệ]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db1", "ds1")
    d.e("ds1", "m1", sp="bottom", dp="top")
    d.e("m1", "a3", sp="left", dp="right")
    d.e("a3", "end")
    return d


def uc04_04() -> ActivityDiagram:
    d = _d3("Người dùng / Chủ dự án")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Thêm, sửa, xóa field (6 kiểu)\nhoặc đặt Field access ở menu cột", w=210, h=50, x=L0)
    d.n("d0", "decision", 1, 96, x=L1M)

    d.n("a_fa", "action", 1, 178, "Kiểm Chủ dự án & người chọn\nphải là Biên tập (BR04.04)", w=196, h=48, x=L1R)
    d.n("d_fa", "decision", 1, 254, x=L1R)
    d.n("e_fa", "action", 1, 328, "Trả 403 / 422:\nchỉ Chủ dự án / chọn Biên tập", w=186, h=46, x=L1R)
    d.n("ff_fa", "flow_final", 1, 388, x=L1R)
    d.n("db_fa", "action", 2, 254, "Lưu edit_access, editor_ids\nhoặc projects.column_access", w=214, h=48, x=L2)
    d.n("ds_fa", "datastore", 2, 326, "fields, projects, audit_logs", w=206, h=42, x=L2)

    d.n("a2", "action", 1, 412, "Kiểm quyền Field::editableBy,\ntên duy nhất & ≠ Section/SP", w=212, h=48, x=L1M)
    d.n("d1", "decision", 1, 492, x=L1M)
    d.n("e1", "action", 1, 492, "Trả 403 / 422: field bị khóa,\ntrùng tên hoặc field hệ thống", w=188, h=46, x=L1R)
    d.n("ff1", "flow_final", 1, 552, x=L1R)

    d.n("db1", "action", 2, 584, "Tạo/sửa/xóa field; nếu xóa thì\nxóa giá trị trên mọi việc theo lô", w=220, h=48, x=L2)
    d.n("ds1", "datastore", 2, 654, "fields, tasks, audit_logs", w=190, h=42, x=L2)

    d.n("m1", "merge", 1, 718, x=L1M)
    d.n("a3", "action", 0, 718, "Cập nhật cột, biểu tượng ổ khóa\n& hiện toast Undo (khi sửa/xóa)", w=208, h=48, x=L0)
    d.n("end", "final", 0, 786, x=L0)

    d.e("init", "a1")
    d.e("a1", "d0", sp="right", dp="left")
    d.e("d0", "a_fa", "[Field access]", sp="right", dp="top", gt=0.48, gdy=-11)
    d.e("a_fa", "d_fa")
    d.e("d_fa", "e_fa", "[Lỗi]", gt=0.45, gdx=8)
    d.e("e_fa", "ff_fa")
    d.e("d_fa", "db_fa", "[Hợp lệ]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("db_fa", "ds_fa")
    d.e("ds_fa", "m1", sp="right", dp="right", via_x=d.lane_x[2] + 276)

    d.e("d0", "a2", "[Thêm / Sửa / Xóa]", gt=0.45, gdx=8)
    d.e("a2", "d1")
    d.e("d1", "e1", "[Vi phạm]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "db1", "[Hợp lệ]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db1", "ds1")
    d.e("ds1", "m1", sp="bottom", dp="top")
    d.e("m1", "a3", sp="left", dp="right")
    d.e("a3", "end")
    return d


def uc04_05() -> ActivityDiagram:
    d = _d3("Người dùng")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Bấm ô Search (Mod+K), chọn chip\nhoặc gõ từ khóa / bấm Enter", w=208, h=48, x=L0)
    d.n("d0", "decision", 1, 96, x=L1M)
    d.n("a_rec", "action", 1, 174, "Hiện Recents tối đa 8 mục\ntừ localStorage (kairo.recents)", w=198, h=48, x=L1R)
    d.n("ff_rec", "flow_final", 1, 236, x=L1R)

    d.n("a2", "action", 1, 260, "Kiểm q ≤ 100 ký tự, giới hạn\n20 lượt/phút & thoát ký tự LIKE", w=210, h=48, x=L1M)
    d.n("d1", "decision", 1, 338, x=L1M)
    d.n("e1", "action", 1, 338, "Trả 422 / 429:\ntừ khóa quá dài / quá nhanh", w=178, h=46, x=L1R)
    d.n("ff1", "flow_final", 1, 398, x=L1R)

    d.n("db1", "action", 2, 428, "Tìm trên chữ thuần theo quyền xem\n(Tasks, Projects, People / 4 tab)", w=224, h=48, x=L2)
    d.n("ds1", "datastore", 2, 502, "tasks, projects, users,\nmessages, pages, comments", w=212, h=48, x=L2)

    d.n("a3", "action", 1, 566, "Trả tối đa 20 mục/nhóm (ô nhanh)\nhoặc 100 dòng/tab (trang kết quả)", w=218, h=48, x=L1M)
    d.n("a4", "action", 0, 566, "Chọn kết quả mở panel việc /\ndự án / message / page", w=198, h=48, x=L0)
    d.n("end", "final", 0, 636, x=L0)

    d.e("init", "a1")
    d.e("a1", "d0", sp="right", dp="left")
    d.e("d0", "a_rec", "[Chưa gõ & không chip]", sp="right", dp="top", gt=0.48, gdy=-11)
    d.e("a_rec", "ff_rec")
    d.e("d0", "a2", "[Có từ khóa / chip]", gt=0.45, gdx=8)
    d.e("a2", "d1")
    d.e("d1", "e1", "[Lỗi]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "db1", "[Hợp lệ]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db1", "ds1")
    d.e("ds1", "a3", sp="bottom", dp="right")
    d.e("a3", "a4", sp="left", dp="right")
    d.e("a4", "end")
    return d


def uc04_06() -> ActivityDiagram:
    d = _d3("Người dùng")
    d.n("init", "initial", 0, 32, x=L0)
    d.n("a1", "action", 0, 96, "Bấm tổ hợp phím tắt\n(hoặc Mod+/ mở bảng phím tắt)", w=206, h=48, x=L0)
    d.n("a2", "action", 1, 96, "Kiểm ngữ cảnh (BR04.06): không\nđang gõ ô nhập / mở hộp thoại", w=212, h=48, x=L1M)
    d.n("d1", "decision", 1, 176, x=L1M)
    d.n("e1", "action", 1, 176, "Bỏ qua phím tắt,\ngiữ hành vi gõ mặc định", w=172, h=44, x=L1R)
    d.n("ff1", "flow_final", 1, 234, x=L1R)

    d.n("d2", "decision", 1, 294, x=L1M)
    d.n("a_nav", "action", 1, 294, "Điều hướng / dời con trỏ\nhoặc mở bảng phím tắt", w=186, h=48, x=L1R)

    d.n("a3", "action", 1, 376, "Kiểm quyền vai trò, Field access\n& Sort = Custom order (Mod+↑/↓)", w=216, h=48, x=L1M)
    d.n("d3", "decision", 1, 456, x=L1M)
    d.n("e2", "action", 1, 456, "Không thực thi & hiện toast\nnhắc lý do (khóa / sai Sort)", w=178, h=46, x=L1R)
    d.n("ff2", "flow_final", 1, 516, x=L1R)

    d.n("db1", "action", 2, 548, "Thực thi API tương ứng (hoàn\nthành, dời việc, xóa, tạo mới…)", w=218, h=48, x=L2)
    d.n("ds1", "datastore", 2, 620, "tasks, fields, pages,\ninbox_notifications, audit_logs", w=218, h=48, x=L2)

    d.n("m1", "merge", 1, 686, x=L1M)
    d.n("a4", "action", 0, 686, "Cập nhật giao diện tức thì &\nhiện toast Undo (nếu có)", w=206, h=48, x=L0)
    d.n("end", "final", 0, 754, x=L0)

    d.e("init", "a1")
    d.e("a1", "a2", sp="right", dp="left")
    d.e("a2", "d1")
    d.e("d1", "e1", "[Đang gõ / mở popup]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e1", "ff1")
    d.e("d1", "d2", "[Hợp lệ]", gt=0.46, gdx=8)

    d.e("d2", "a_nav", "[Điều hướng / Mod+/]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("a_nav", "m1", sp="right", dp="right", via_x=d.lane_x[1] + 498)

    d.e("d2", "a3", "[Thao tác dữ liệu]", gt=0.45, gdx=8)
    d.e("a3", "d3")
    d.e("d3", "e2", "[Bị chặn]", sp="right", dp="left", gt=0.48, gdy=-11)
    d.e("e2", "ff2")
    d.e("d3", "db1", "[Được phép]", sp="bottom", dp="left", gseg=0, gt=0.45, gdx=8)
    d.e("db1", "ds1")
    d.e("ds1", "m1", sp="bottom", dp="top")
    d.e("m1", "a4", sp="left", dp="right")
    d.e("a4", "end")
    return d


DIAGRAMS = {
    ("UC01.01", "Dang_ky"): uc01_01,
    ("UC01.02", "Dang_nhap_xuat_mat_khau"): uc01_02,
    ("UC01.03", "Cap_nhat_ho_so_cai_dat"): uc01_03,
    ("UC02.01", "Them_viec_hoac_moc"): uc02_01,
    ("UC02.02", "Tao_nhanh_tu_Create"): uc02_02,
    ("UC02.03", "Xem_sua_chi_tiet_viec"): uc02_03,
    ("UC02.04", "Hoan_thanh_mo_lai_viec"): uc02_04,
    ("UC02.05", "Them_sua_viec_con"): uc02_05,
    ("UC02.06", "Noi_go_phu_thuoc"): uc02_06,
    ("UC02.07", "Nhan_ban_viec"): uc02_07,
    ("UC02.08", "Xoa_viec"): uc02_08,
    ("UC03.01", "Tao_sua_luu_tru_xoa_du_an"): uc03_01,
    ("UC03.02", "Tim_loc_sap_xep_du_an_gan_sao"): uc03_02,
    ("UC03.03", "Moi_quan_ly_thanh_vien"): uc03_03,
    ("UC03.04", "Tham_gia_qua_loi_moi"): uc03_04,
    ("UC03.05", "Roi_du_an"): uc03_05,
    ("UC03.06", "Chuyen_chu_du_an"): uc03_06,
    ("UC03.07", "Luu_va_dung_mau_thuoc_tinh"): uc03_07,
    ("UC04.01", "Xem_viec_qua_view_loc_nhom"): uc04_01,
    ("UC04.02", "Quan_ly_tab_view"): uc04_02,
    ("UC04.03", "Quan_ly_section"): uc04_03,
    ("UC04.04", "Them_sua_xoa_field_Field_access"): uc04_04,
    ("UC04.05", "Tim_kiem_tren_thanh_tren"): uc04_05,
    ("UC04.06", "Dung_phim_tat"): uc04_06,
}
