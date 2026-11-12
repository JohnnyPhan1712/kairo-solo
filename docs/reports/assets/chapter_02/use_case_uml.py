"""Sinh Hình 2.1 dạng UML (người que, elip, khung hệ thống) -> use_case_uml.svg.
Mã UC theo Bảng 2.5 chương 2 (43 UC).
Chạy: python use_case_uml.py ; PNG xuất bằng Edge headless (xem cuối file)."""
import math
from pathlib import Path

W = 2060
RX, RY = 118, 46
TOP = 300  # tâm UC đầu cung

# chữ trên elip
LABEL = {
    'UC01': ['Đăng ký'],
    'UC02': ['Đăng nhập,', 'đăng xuất'],
    'UC03': ['Cập nhật hồ sơ,', 'giờ làm việc'],
    'UC04': ['Thêm việc', 'hoặc mốc'],
    'UC05': ['Xem, sửa,', 'giao việc'],
    'UC06': ['Hoàn thành,', 'mở lại việc'],
    'UC07': ['Thêm, sửa', 'việc con'],
    'UC08': ['Nối, gỡ', 'phụ thuộc'],
    'UC09': ['Xóa việc'],
    'UC10': ['Phân loại việc', 'trong Inbox'],
    'UC11': ['Xem việc qua view;', 'tìm, lọc, nhóm'],
    'UC12': ['Quản lý tab view,', 'Options, lưu view'],
    'UC13': ['Quản lý', 'section'],
    'UC14': ['Quản lý', 'field'],
    'UC16': ['Tạo, sửa, lưu trữ,', 'xóa dự án'],
    'UC17': ['Mời, đổi vai trò,', 'gỡ thành viên'],
    'UC18': ['Tìm, lọc,', 'gắn sao dự án'],
    'UC19': ['Bình luận', 'trong việc'],
    'UC20': ['Gửi, trả lời', 'message dự án'],
    'UC23': ['Quản lý', 'tệp và link'],
    'UC24': ['Soạn page,', 'ghim thành tab'],
    'UC25': ['Xem Schedule'],
    'UC26': ['Xếp việc vào', 'khung giờ'],
    'UC27': ['Sửa, xóa, xếp lại', 'khối giờ'],
    'UC28': ['Quản lý nguồn', 'lịch .ics'],
    'UC29': ['Đồng bộ', 'nguồn lịch'],
    'UC30': ['Chuyển sự kiện', 'thành việc'],
    'UC31': ['Nhận email', 'thành việc'],
    'UC32': ['Địa chỉ email,', 'link xuất lịch'],
    'UC33': ['Tải lịch', 'xuất .ics'],
    'UC34': ['Cài đặt', 'thông báo'],
    'UC35': ['Gửi email nhắc,', 'buổi sáng, @mention'],
    'UC36': ['Xem Dashboard'],
    'UC42': ['Quản lý, khóa', 'tài khoản'],
    'UC43': ['Xem nhật ký', 'thao tác'],
    'UC15': ['Xuất việc', 'ra CSV'],
    'UC21': ['Nhập việc', 'từ CSV'],
    'UC22': ['Tham gia dự án', 'qua lời mời'],
    'UC37': ['Hoàn tác', '(Undo)'],
    'UC38': ['Xem History,', 'khôi phục giá trị'],
    'UC39': ['Xem Activity', 'của dự án'],
    'UC40': ['Xem Trash,', 'khôi phục mục'],
    'UC41': ['Xem Contribution,', 'xuất minh chứng'],
}

# Use case của Người dùng xếp theo cung lồi sang phải để đường nối không cắt elip khác.
# (mã, khoảng trống trên/dưới tính theo đơn vị 62px, các UC mở rộng nằm bên phải)
ARC = [('UC02', 1, []), ('UC22', 1.3, []), ('UC03', 1, []), ('UC04', 1, []),
       ('UC05', 3.5, ['UC06', 'UC07', 'UC08', 'UC09', 'UC19', 'UC38']), ('UC10', 1, []),
       ('UC11', 3.2, ['UC12', 'UC13', 'UC14', 'UC15']), ('UC16', 1.8, ['UC17', 'UC21']), ('UC18', 1, []),
       ('UC20', 1, []), ('UC23', 1, []), ('UC24', 1, []), ('UC25', 2, ['UC26', 'UC27', 'UC30']),
       ('UC28', 1.4, ['UC29']), ('UC32', 1, []), ('UC34', 1, []), ('UC36', 1.2, ['UC41']),
       ('UC37', 1, []), ('UC39', 1, []), ('UC40', 1, [])]
UC = {}
ys, y = [], 0
for _, g, _ in ARC:
    y += g * 62; ys.append(y); y += g * 62
MID = (ys[0] + ys[-1]) / 2
K = 510 / ((ys[-1] - ys[0]) / 2) ** 2  # hai đầu cung lùi về x ≈ 570
for (code, _, ext), yy in zip(ARC, ys):
    x, y = 1080 - K * (yy - MID) ** 2, TOP + yy - ys[0]
    UC[code] = (x, y, LABEL[code])
    for i, e in enumerate(ext):
        UC[e] = (x + 360, y + (i - (len(ext) - 1) / 2) * 104, LABEL[e])
USER_Y = TOP + MID - ys[0] - 50
LAST = TOP + ys[-1] - ys[0]
UC['UC01'] = (560, 175, LABEL['UC01'])
UC['UC42'] = (560, LAST + 130, LABEL['UC42'])
UC['UC43'] = (560, LAST + 250, LABEL['UC43'])
UC['UC35'] = (1560, LAST - 150, LABEL['UC35'])
UC['UC31'] = (1560, LAST - 20, LABEL['UC31'])
UC['UC33'] = (1560, LAST + 140, LABEL['UC33'])

# tên: (x, y_đầu, nhãn)
ACTOR = {
    'guest': (150, 120, ['Khách']),
    'user': (150, USER_Y, ['Người dùng']),
    'admin': (150, LAST + 140, ['Quản trị viên']),
    'ics': (1880, UC['UC29'][1] - 230, ['Máy chủ', 'nguồn .ics']),
    'sched': (1880, LAST - 330, ['Bộ lập lịch']),
    'mail': (1880, LAST - 100, ['Dịch vụ', 'email đến']),
    'cal': (1880, LAST + 170, ['Ứng dụng', 'lịch ngoài']),
}
H = int(LAST + 380)
ASSOC = [
    ('guest', 'UC01'), ('guest', 'UC02'), ('guest', 'UC22'),
    *[('user', c) for c, _, _ in ARC],
    ('admin', 'UC42'), ('admin', 'UC43'),
    ('sched', 'UC29'), ('sched', 'UC35'), ('sched', 'UC40'), ('ics', 'UC29'),
    ('mail', 'UC31'), ('cal', 'UC33'),
]
# (từ, tới, nhãn): mũi tên nét đứt đi từ elip "từ"
DEP = [(e, c, 'extend') for c, _, ext in ARC for e in ext if e != 'UC29'] + [('UC28', 'UC29', 'include')]

FONT = "font-family='Segoe UI, Arial, sans-serif'"
out = []


def edge(cx, cy, tx, ty):
    """Điểm trên viền elip (cx, cy) theo hướng tới (tx, ty)."""
    dx, dy = tx - cx, ty - cy
    k = 1 / math.sqrt((dx / RX) ** 2 + (dy / RY) ** 2)
    return cx + dx * k, cy + dy * k


def actor_anchor(name, tx):
    x, y, _ = ACTOR[name]
    return (x + 28 if tx > x else x - 28), y + 50


def text(x, y, lines, size=17, weight='normal'):
    y0 = y - (len(lines) - 1) * size * 0.6
    for i, ln in enumerate(lines):
        out.append(f"<text x='{x:.0f}' y='{y0 + i * size * 1.2:.0f}' font-size='{size}' "
                   f"font-weight='{weight}' text-anchor='middle' dominant-baseline='middle'>{ln}</text>")


out.append(f"<rect x='330' y='40' width='1440' height='{H - 70}' rx='10' fill='#fff' stroke='#3a414a' stroke-width='3'/>")
text(1050, 110, ['Hệ thống Quản lý công việc', 'và lập lịch cá nhân'], 24, 'bold')

for a, u in ASSOC:
    ux, uy, _ = UC[u]
    ax, ay = actor_anchor(a, ux)
    ex, ey = edge(ux, uy, ax, ay)
    out.append(f"<line x1='{ax}' y1='{ay}' x2='{ex:.1f}' y2='{ey:.1f}' stroke='#333' stroke-width='1.4'/>")

for s, t, lab in DEP:
    sx, sy, _ = UC[s]
    tx, ty, _ = UC[t]
    x1, y1 = edge(sx, sy, tx, ty)
    x2, y2 = edge(tx, ty, sx, sy)
    out.append(f"<line x1='{x1:.1f}' y1='{y1:.1f}' x2='{x2:.1f}' y2='{y2:.1f}' stroke='#333' "
               f"stroke-width='1.3' stroke-dasharray='7 5' marker-end='url(#open)'/>")
    mx, my = (x1 + x2) / 2, (y1 + y2) / 2
    out.append(f"<text x='{mx:.0f}' y='{my - 6:.0f}' font-size='13' text-anchor='middle' "
               f"fill='#333' paint-order='stroke' stroke='#fff' stroke-width='4'>«{lab}»</text>")

# Quản trị viên là một Người dùng: tổng quát hóa, mũi tam giác rỗng
ux, uy, _ = ACTOR['user']
gx, gy, _ = ACTOR['admin']
out.append(f"<line x1='{gx}' y1='{gy - 8}' x2='{ux}' y2='{uy + 172}' stroke='#333' stroke-width='1.4' marker-end='url(#tri)'/>")

for code, (x, y, lines) in UC.items():
    out.append(f"<ellipse cx='{x}' cy='{y}' rx='{RX}' ry='{RY}' fill='#fff' stroke='#000' stroke-width='1.8'/>")
    text(x, y, [f"<tspan font-weight='bold'>{code}</tspan>"] + lines, 15)

for name, (x, y, label) in ACTOR.items():
    out.append(
        f"<g stroke='#000' stroke-width='2' fill='#fff'><circle cx='{x}' cy='{y}' r='20'/>"
        f"<line x1='{x}' y1='{y + 20}' x2='{x}' y2='{y + 80}'/><line x1='{x - 32}' y1='{y + 42}' x2='{x + 32}' y2='{y + 42}'/>"
        f"<line x1='{x}' y1='{y + 80}' x2='{x - 28}' y2='{y + 125}'/><line x1='{x}' y1='{y + 80}' x2='{x + 28}' y2='{y + 125}'/></g>")
    # nền trắng sau tên để đường nối không đè chữ
    for i, ln in enumerate(label):
        out.append(f"<text x='{x}' y='{y + 150 + i * 21}' font-size='17' text-anchor='middle' "
                   f"paint-order='stroke' stroke='#fff' stroke-width='5'>{ln}</text>")

svg = (f"<svg xmlns='http://www.w3.org/2000/svg' width='{W}' height='{H}' viewBox='0 0 {W} {H}' {FONT}>"
       "<defs><marker id='open' viewBox='0 0 10 10' refX='10' refY='5' markerWidth='9' markerHeight='9' orient='auto'>"
       "<path d='M0 0L10 5L0 10' fill='none' stroke='#333' stroke-width='1.5'/></marker>"
       "<marker id='tri' viewBox='0 0 12 12' refX='12' refY='6' markerWidth='16' markerHeight='16' orient='auto' markerUnits='userSpaceOnUse'>"
       "<path d='M0 0L12 6L0 12z' fill='#fff' stroke='#333' stroke-width='1.2'/></marker></defs>"
       f"<rect width='{W}' height='{H}' fill='#fff'/>" + ''.join(out) + "</svg>")
Path(__file__).with_name('use_case_uml.svg').write_text(svg, encoding='utf-8')
print(W, H)
# PNG: msedge --headless --disable-gpu --hide-scrollbars --window-size=W,H --screenshot=use_case_uml.png use_case_uml.svg
