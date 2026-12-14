# -*- coding: utf-8 -*-
"""Hình 2.6, sơ đồ điều hướng: site map dạng cây tự bố cục (Graphviz định tuyến đường nối cây không gọn).
Đo chữ bằng Pillow, vẽ SVG trực tiếp, ra PNG qua render_png.mjs (Playwright). Ra chuong-2/so-do-dieu-huong."""
import subprocess
import sys

from chung import FONT, OUT, ROOT, esc

from PIL import ImageFont

_F = {}


def _tw(text, size, bold=False):
    key = (size, bold)
    if key not in _F:
        _F[key] = ImageFont.truetype("C:/Windows/Fonts/arial%s.ttf" % ("bd" if bold else ""), size * 4)
    return _F[key].getlength(text) / 4


def _lines(text, size, maxw):
    out, cur = [], ""
    for w in text.split():
        t = (cur + " " + w).strip()
        if cur and _tw(t, size) > maxw:
            out.append(cur)
            cur = w
        else:
            cur = t
    return out + [cur]


class Page:
    """Một hộp trang: tên, dòng phụ (tab), các trang con xếp ngang ('h') hoặc dọc ('v')."""

    def __init__(self, title, sub="", kids=(), mode="h", home=False, maxw=190):
        self.t = _lines(title, 13, maxw)
        self.s = _lines(sub, 10, maxw) if sub else []
        self.kids, self.mode, self.home = list(kids), mode, home
        self.w = max([_tw(x, 13) for x in self.t] + [_tw(x, 10) for x in self.s]) + 26
        self.h = 14 + 17 * len(self.t) + (4 + 14 * len(self.s) if self.s else 0)
        self.x = self.y = 0
        self.tw = self.th = 0

    def measure(self):
        for k in self.kids:
            k.measure()
        if not self.kids:
            self.tw, self.th = self.w, self.h
        elif self.mode == "h":
            self.tw = max(self.w, sum(k.tw for k in self.kids) + 26 * (len(self.kids) - 1))
            self.th = self.h + 44 + max(k.th for k in self.kids)
        else:
            self.tw = max(self.w, 26 + max(k.tw for k in self.kids))
            self.th = self.h + sum(10 + k.th for k in self.kids)

    def place(self, left, top):
        self.y = top
        if self.mode == "h" and self.kids:
            row = sum(k.tw for k in self.kids) + 26 * (len(self.kids) - 1)
            cx = left + (self.tw - row) / 2
            for k in self.kids:
                k.place(cx, top + self.h + 44)
                cx += k.tw + 26
            self.x = left + (self.tw - self.w) / 2
        else:
            self.x = left
            y = top + self.h
            for k in self.kids:
                k.place(left + 26, y + 10)
                y += 10 + k.th

    def draw(self, out):
        stroke = 2.2 if self.home else 1.1
        out.append(f'<rect x="{self.x:.1f}" y="{self.y:.1f}" width="{self.w:.1f}" height="{self.h:.1f}" fill="#fff" stroke="#222" stroke-width="{stroke}"/>')
        cx, ty = self.x + self.w / 2, self.y + 7
        for l in self.t:
            ty += 17
            out.append(f'<text x="{cx:.1f}" y="{ty - 4:.1f}" font-size="13" text-anchor="middle" fill="#111">{esc(l)}</text>')
        ty += 4 if self.s else 0
        for l in self.s:
            ty += 14
            out.append(f'<text x="{cx:.1f}" y="{ty - 3:.1f}" font-size="10" text-anchor="middle" fill="#555">{esc(l)}</text>')
        line = 'stroke="#222" stroke-width="1.1" stroke-dasharray="1.5 3.5" fill="none"'
        if self.kids and self.mode == "h":
            by = self.y + self.h + 22
            xs = [k.x + k.w / 2 for k in self.kids]
            out.append(f'<path d="M{cx:.1f},{self.y + self.h:.1f} V{by} M{min(xs + [cx]):.1f},{by} H{max(xs + [cx]):.1f}'
                       + "".join(f" M{x:.1f},{by} V{k.y:.1f}" for x, k in zip(xs, self.kids)) + f'" {line}/>')
        elif self.kids:
            bx = self.x + 13
            last = self.kids[-1]
            d = f"M{bx:.1f},{self.y + self.h:.1f} V{last.y + last.h / 2:.1f}"
            d += "".join(f" M{bx:.1f},{k.y + k.h / 2:.1f} H{k.x:.1f}" for k in self.kids)
            out.append(f'<path d="{d}" {line}/>')
        for k in self.kids:
            k.draw(out)


def dieu_huong():
    """Hình 2.6, site map dạng cây (Home, Section, Subpage), đường nối chấm; xếp dọc cho nhóm trang con."""
    P = Page
    settings = P("Settings", kids=[P("Profile, Account"), P("Notifications, Email forwarding, Display, Navigation", maxw=210),
                                   P("Schedule"), P("Integrations")], mode="v")
    avatar = P("Menu avatar", kids=[P("Set out of office"), settings, P("Log out"), P("Admin console", "chỉ quản trị viên")], mode="v")
    detail = P("Chi tiết dự án", "Overview, List, Board, Gantt, Calendar, Dashboard, Workload, Documents, Messages, Meetings, Timesheets, Embed, Page ghim, Share",
               kids=[P("Panel Activity"), P("Status update"), P("Messages")], mode="v", maxw=230)
    projects = P("Projects", kids=[P("Danh sách dự án", "Template gallery"), detail], mode="v")
    home = P("My tasks (Home)", "List, Board, Calendar, Dashboard, Documents, Meetings, Page ghim", home=True, maxw=230, kids=[
        P("Inbox", "Activity, Bookmarks, Archive, @Mentioned"), P("Planner"), P("Schedule 24 giờ", "Day, Week, Month"),
        P("Timesheets", "My timesheet, Time review"), projects, P("Trash"), P("Search", "Tasks, Messages, Projects, Pages"), avatar])
    root = P("Đăng nhập, Đăng ký, Quên mật khẩu", kids=[P("Trang nhận lời mời", "/invitations/{token}"), home], maxw=300)
    root.measure()
    pad = 30
    root.place(pad, pad)
    out = []
    root.draw(out)
    note = ["Ngăn Today's schedule hiện ở mọi trang.",
            "Panel chi tiết việc, Page, Dashboard, Meetings mở được từ My tasks, Chi tiết dự án, Inbox và Search."]
    H = root.th + pad * 2 + 50
    W = root.tw + pad * 2
    for i, l in enumerate(note):
        out.append(f'<text x="{pad}" y="{root.th + pad + 30 + i * 16}" font-size="11" fill="#444">{esc(l)}</text>')
    svg = (f'<svg xmlns="http://www.w3.org/2000/svg" width="{W:.0f}" height="{H:.0f}" viewBox="0 0 {W:.0f} {H:.0f}" '
           f'font-family="{FONT}, Arial, sans-serif"><rect width="100%" height="100%" fill="#fff"/>' + "".join(out) + "</svg>")
    path = OUT / "kien-truc" / "so-do-dieu-huong.svg"
    path.write_text(svg, encoding="utf-8")
    r = subprocess.run(["node", str(ROOT / "tools" / "so-do" / "render_png.mjs"), str(path)], cwd=ROOT, capture_output=True)
    if r.returncode:
        sys.exit(r.stderr.decode("utf-8", "replace"))
    print("Đã vẽ", path.with_suffix(".png").relative_to(ROOT))


if __name__ == "__main__":
    dieu_huong()
