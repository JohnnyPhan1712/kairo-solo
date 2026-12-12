# -*- coding: utf-8 -*-
"""
Vẽ 5 sơ đồ kiến trúc, điều hướng, trạng thái của báo cáo bằng Graphviz (thay cho Mermaid).

Chuẩn vẽ:
  - Tổng quan hệ thống, Các lớp MVC: UML component diagram; Kiến trúc tổng thể: UML deployment diagram.
    Kiểu StarUML: nền vàng nhạt FFFFCC, nét đen, phông Arial, «stereotype» trên tên, «giao thức» cạnh đường nối.
    Đổi màu, phông ở hằng FILL, LINE, FONT.
  - Điều hướng: sơ đồ cây site map (trang cha, trang con, thành phần mở được ở nhiều trang chỉ liệt kê một lần).
  - Trạng thái việc: UML state machine (trạng thái ghép, trạng thái khởi tạo, chuyển trạng thái đánh số kèm bảng chú giải).

Chạy (cần Graphviz `dot`; Windows: winget install Graphviz.Graphviz):
  python tools/so-do/ve_so_do.py            # vẽ cả 5
  python tools/so-do/ve_so_do.py tong-quan  # chỉ vẽ sơ đồ có tên chứa chuỗi này
Đầu ra: docs/bao-cao/tai-nguyen/chuong-N/<ten>.svg và .png (200 dpi).
"""
import html
import shutil
import subprocess
import sys
import textwrap
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
OUT = ROOT / "docs" / "bao-cao" / "tai-nguyen"

# Kiểu StarUML: nền vàng nhạt, nét đen, phông Arial. Đổi ở đây để chỉnh cả bộ.
FILL, LINE = "#FFFFCC", "#000000"
FONT = "Arial"

def dot_exe():
    p = shutil.which("dot")
    if p:
        return p
    for c in ("C:/Program Files/Graphviz/bin/dot.exe", "C:/Program Files (x86)/Graphviz/bin/dot.exe"):
        if Path(c).exists():
            return c
    sys.exit("Không tìm thấy Graphviz `dot`. Cài: winget install Graphviz.Graphviz")


def esc(s):
    return html.escape(s, quote=False)


def wrap(s, width):
    return "<BR/>".join(esc(l) for l in textwrap.wrap(s, width)) if s else ""





def render(src, rel):
    """Ghi .svg và .png cạnh nhau; rel: 'chuong-2/ten'."""
    base = OUT / rel
    base.parent.mkdir(parents=True, exist_ok=True)
    for fmt, extra in (("svg", []), ("png", ["-Gdpi=200"])):
        r = subprocess.run([dot_exe(), f"-T{fmt}", *extra, "-o", str(base.with_suffix("." + fmt))],
                           input=src.encode("utf-8"), capture_output=True)
        if r.returncode:
            sys.exit(r.stderr.decode("utf-8", "replace"))
    print("Đã vẽ", base.with_suffix(".png").relative_to(ROOT))


# ---------------------------------------------------------------------------------------------


def uml(id_, shape, stereo, name, desc="", width=26):
    """Một phần tử UML: «stereotype», tên đậm, mô tả. shape: component, box3d, note, cylinder, box."""
    rows = f'<TR><TD><FONT POINT-SIZE="9" COLOR="#333333">«{esc(stereo)}»</FONT></TD></TR>' if stereo else ""
    rows += f'<TR><TD><B>{esc(name)}</B></TD></TR>'
    if desc:
        rows += f'<TR><TD><FONT POINT-SIZE="10">{wrap(desc, width)}</FONT></TD></TR>'
    return (f'  {id_} [label=<<TABLE BORDER="0" CELLBORDER="0" CELLSPACING="0" CELLPADDING="2">{rows}</TABLE>>, shape={shape}, '
            f'style=filled, fillcolor="{FILL}", color="{LINE}", penwidth=1, fontsize=12, margin="0.22,0.14"];\n')


def link(a, b, label="", stereo="", dashed=False, both=False, extra=""):
    """Đường nối: nhãn và «giao thức» đặt cạnh đường."""
    text = esc(label) + (("<BR/>" if label else "") + f"«{esc(stereo)}»" if stereo else "")
    attrs = [f'label=<{text}>' if text else 'label=""', "fontsize=10", f'fontname="{FONT}"', f'color="{LINE}"', "arrowsize=0.8", "arrowhead=vee"]
    if dashed:
        attrs.append('style="dashed"')
    if both:
        attrs.append("dir=both, arrowtail=vee")
    return f'  {a} -> {b} [{", ".join(attrs)}{", " + extra if extra else ""}];\n'


def pack(id_, stereo, title, body):
    """Khung gói hoặc nút (package, node): nét liền, tên ở góc trên."""
    return (f'  subgraph cluster_{id_} {{\n    label=<<FONT POINT-SIZE="9">«{esc(stereo)}»</FONT><BR/><B>{esc(title)}</B>>; labeljust="l"; '
            f'fontsize=12; fontname="{FONT}"; style="solid"; color="{LINE}"; penwidth=1.2; margin=18;\n{body}  }}\n')


def graph(body, rankdir="LR", extra=""):
    return (f'digraph G {{\n  rankdir={rankdir}; bgcolor="white"; pad=0.3; nodesep=0.45; ranksep=0.8; splines=true; {extra}\n'
            f'  node [fontname="{FONT}"]; edge [fontname="{FONT}"];\n{body}}}\n')


def tong_quan():
    """Hình 1.1, UML component diagram: tác nhân, các phân hệ của hệ thống, hệ thống ngoài."""
    s = uml("U", "box", "actor", "Sinh viên, nhóm đồ án")
    for i, n, d in [("AI", "Trợ lý AI", "Claude, MCP client"), ("ICS", "Nguồn lịch .ics", "Moodle, Coursera"),
                    ("MAIL", "Email chuyển tiếp", "Mailgun, DKIM"), ("GIN", "Google Calendar và Meet", "Lịch bận, bản chép lời họp"),
                    ("GOUT", "Ứng dụng lịch ngoài", "Nhận kế hoạch qua link iCal"), ("GEM", "Gemini AI", "Biên bản họp và gợi ý việc")]:
        s += uml(i, "component", "external system", n, d)
    body = uml("MT", "component", "subsystem", "My tasks và Dự án", "List, Board, Gantt, Calendar, Workload, Documents, Meetings; việc được giao và Import CSV", 30)
    for i, n, d in [("IN", "Inbox", "Activity, @Mention, Bookmarks"), ("PL", "Planner", "Kế hoạch theo ngày"), ("SC", "Schedule 24 giờ", "Khối giờ, tránh giờ bận"),
                    ("TS", "Thực hiện và Chi phí", "Timer, Time tracking, Budget, Timesheets"), ("DN", "Hoàn thành", "Dashboard, Audit, Contribution")]:
        body += uml(i, "component", "subsystem", n, d)
    body += link("MT", "PL") + link("PL", "SC") + link("SC", "TS") + link("TS", "DN") + link("MT", "IN", dashed=True)
    s += pack("K", "system", "Hệ thống Kairo", body)
    s += link("U", "MT", "Dùng qua trình duyệt", "HTTPS") + link("AI", "MT", "Đọc, ghi việc", "MCP, OAuth 2.0")
    s += link("ICS", "MT", "Nạp việc theo lịch", "HTTP GET") + link("MAIL", "MT", "Biến thư thành việc", "Webhook MIME")
    s += link("GIN", "MT", "Nạp bản chép lời", "REST, OAuth 2.0") + link("GIN", "SC", "Giờ bận", "REST, OAuth 2.0")
    s += link("SC", "GOUT", "Đồng bộ kế hoạch", "iCal, REST") + link("MT", "GEM", "Biên bản và gợi ý việc", "HTTPS")
    s += "  {rank=same; U; AI; ICS; MAIL; GIN;}\n  {rank=same; MT; IN;}\n  {rank=same; PL; GEM;}\n  {rank=same; SC; GOUT;}\n"
    render(graph(s, rankdir="TB", extra="newrank=true; nodesep=0.5; ranksep=0.7;"), "chuong-1/tong-quan-he-thong")


def kien_truc():
    """Hình 2.3, UML deployment diagram: nút, tiểu phẩm và đường truyền thông."""
    s = uml("B", "box", "actor", "Người dùng", "Sinh viên, nhóm đồ án")
    s += pack("DEV", "device", "Thiết bị người dùng", uml("SPA", "note", "artifact", "Giao diện web", "Blade, Tailwind CSS 4, Alpine.js, FullCalendar, Tiptap, KaTeX", 32))
    for i, n, d in [("MCPC", "Ứng dụng MCP", "Claude, trợ lý AI"), ("ICS", "Máy chủ nguồn .ics", "Moodle, lịch trường"),
                    ("GGL", "Google APIs", "Calendar, Meet, Drive Picker"), ("GEM", "Gemini AI API", "Biên bản họp và gợi ý việc"),
                    ("MG", "Mailgun", "Nhận thư vào, gửi thư ra"), ("CAL", "Ứng dụng lịch ngoài", "Đăng ký link iCal kế hoạch")]:
        s += uml(i, "box3d", "external node", n, d)
    sv = uml("W", "box3d", "execution environment", "Máy chủ web", "Nginx, PHP-FPM 8.4, HTTPS Let's Encrypt", 28)
    sv += uml("L", "note", "artifact", "Ứng dụng Laravel 13", "Route, Middleware, Controller hoặc MCP, Policy, Service, Model", 30)
    sv += uml("D", "cylinder", "database", "MySQL 8.0", "37 bảng nghiệp vụ, jobs, OAuth Passport", 24)
    sv += uml("F", "cylinder", "file store", "Kho tệp đính kèm", "Ổ đĩa local riêng tư", 24)
    sv += uml("Q", "box3d", "service", "Queue worker", "kairo-queue.service", 24)
    sv += uml("S", "box3d", "service", "Scheduler", "cron, schedule:run, mysqldump", 24)
    s += pack("SV", "node", "Máy chủ ứng dụng (Ubuntu 24.04, Azure VM)", sv)
    s += link("B", "SPA", "Dùng") + link("SPA", "W", "Gửi request", "HTTPS") + link("MCPC", "W", "Gọi 42 tool", "OAuth 2.0, JSON-RPC")
    s += link("W", "L", "Chuyển request", "FastCGI") + link("L", "D", "Đọc, ghi", "SQL") + link("L", "F", "Đọc, ghi tệp")
    s += link("Q", "L", "Chạy job") + link("S", "L", "Gọi lệnh định kỳ")
    s += link("L", "ICS", "Nạp lịch, chống SSRF", "HTTP GET") + link("L", "GGL", "Đồng bộ hai chiều", "REST, OAuth 2.0", both=True)
    s += link("L", "GEM", "Tạo biên bản", "HTTPS API") + link("MG", "W", "Thư tới, tự kiểm DKIM", "POST webhook MIME")
    s += link("L", "MG", "Gửi thư qua hàng đợi", "SMTP") + link("CAL", "W", "Lấy lịch kế hoạch", "GET /calendar/{token}.ics")
    render(graph(s, extra="newrank=true;"), "chuong-2/kien-truc-tong-the")


def cac_lop():
    """Hình 2.4, UML component diagram: các lớp trong ứng dụng Laravel."""
    s = uml("B", "box", "actor", "Trình duyệt", "Blade, Alpine.js") + uml("DB", "cylinder", "database", "MySQL 8", "37 bảng nghiệp vụ", 24)
    app = uml("R", "component", "layer", "Route", "routes/modules/*.php, 15 tệp", 26)
    app += uml("MW", "component", "layer", "Middleware", "auth, EnsureAccountActive, EnsurePasswordChanged, EnsureUserIsAdmin, NoStoreHtml", 30)
    app += uml("C", "component", "layer", "Controller", "46 lớp: TaskController, TimeBlockController, MeetingController, TimesheetController...", 32)
    app += uml("V1", "component", "layer", "Kiểm tra đầu vào", "FormRequest, validate", 26)
    app += uml("P", "component", "layer", "Policy", "13 lớp: TaskPolicy, ProjectPolicy, PagePolicy...", 28)
    app += uml("S", "component", "layer", "Service", "44 lớp: TaskService, PlannerService, MeetingService, TimesheetService, AuditService...", 32)
    app += uml("M", "component", "layer", "Model", "34 lớp Eloquent, trait Auditable", 24)
    app += uml("VW", "component", "layer", "View", "Blade: shared/*, components/*", 24)
    app += uml("MCP", "component", "layer", "MCP Server", "app/Mcp/: OAuth2 Passport, 42 Tool, 4 Prompt", 28)
    app += uml("J", "component", "layer", "Scheduler và Queue Jobs", "app/Jobs/: Mailgun MIME webhook, Link iCal", 28)
    s += pack("APP", "subsystem", "Ứng dụng Laravel 13", app)
    s += link("B", "R", "Gửi request", "HTTP, CSRF") + link("R", "MW") + link("MW", "C")
    s += link("C", "V1", "Kiểm tra") + link("C", "P", "Phân quyền") + link("C", "S", "Gọi nghiệp vụ") + link("S", "M")
    s += link("M", "DB", "Đọc, ghi", "SQL") + link("C", "VW", "Chọn view")
    s += link("C", "B", "Trả HTML (qua View) hoặc JSON", dashed=True, extra="constraint=false")
    s += link("MCP", "S") + link("J", "S")
    s += "  {rank=same; C; P; V1; VW;}\n  {rank=same; S; MCP; J;}\n"
    render(graph(s, rankdir="TB", extra="newrank=true; nodesep=0.4; ranksep=0.8;"), "chuong-2/cac-lop-mvc")


# --- Site map tự bố cục (Graphviz định tuyến đường nối cây không gọn) ---------------------------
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
    path = OUT / "chuong-2" / "so-do-dieu-huong.svg"
    path.write_text(svg, encoding="utf-8")
    r = subprocess.run(["node", str(ROOT / "tools" / "so-do" / "render_png.mjs"), str(path)], cwd=ROOT, capture_output=True)
    if r.returncode:
        sys.exit(r.stderr.decode("utf-8", "replace"))
    print("Đã vẽ", path.with_suffix(".png").relative_to(ROOT))


def trang_thai():
    """Hình 2.5, UML state machine của trạng thái việc."""
    def st(id_, name, dashed=False):
        return (f'    {id_} [label=<{esc(name)}>, shape=box, style="rounded,filled{",dashed" if dashed else ""}", fillcolor="{FILL}", color="{LINE}", '
                f'fontsize=12, margin="0.2,0.12"];\n')
    inner = st("A", "Chưa xếp (khay Unscheduled)") + st("B", "Có ngày kế hoạch (planned_on)")
    inner += st("C", "Có khối giờ (time_blocks)") + st("D", "Khối lỡ (suy ra, không lưu)", True)
    inner += '    I [shape=circle, style=filled, fillcolor="#000000", label="", width=0.2, fixedsize=true];\n'
    s = (f'  subgraph cluster_todo {{ label=<<B>todo</B>>; labeljust="l"; fontsize=12; fontname="{FONT}"; style="rounded"; color="{LINE}"; '
         f'penwidth=1.2; margin=18;\n{inner}  }}\n')
    s += f'  F [label=<done>, shape=box, style="rounded,filled", fillcolor="{FILL}", color="{LINE}", fontsize=12, margin="0.3,0.15"];\n'
    def t(a, b, n, extra=""):
        return f'  {a} -> {b} [label="{n}", fontsize=13, fontname="{FONT}", color="{LINE}", arrowhead=vee{", " + extra if extra else ""}];\n'
    s += t("I", "A", "1") + t("I", "C", "2")
    s += t("B", "A", "4") + t("A", "B", "3") + t("A", "C", "5") + t("B", "C", "6")
    s += t("D", "C", "8") + t("C", "D", "7") + t("D", "B", "9") + t("D", "A", "10") + t("C", "A", "11")
    s += t("B", "F", "12", "ltail=cluster_todo")
    s += t("F", "D", "", 'lhead=cluster_todo, constraint=false, taillabel="13", labeldistance=2.6, labelangle=-30, labelfontsize=13, labelfontname="Arial"')
    s += "  {rank=same; A; B; F;}\n  {rank=same; C; D;}\n"
    rows = [
        ("1", "Add task, Import CSV, nguồn Task, email, cuộc họp, được giao"),
        ("2", "Bấm ô giờ trống trên Schedule; sự kiện có độ dài chưa kết thúc"),
        ("3", "Kéo vào cột ngày (Planner), Plan for today, Snooze"),
        ("4", "Bỏ ngày kế hoạch (Clear)"),
        ("5", "Kéo vào lưới Schedule; chọn giờ ở dòng Planned"),
        ("6", "Kéo vào lưới Schedule (ngày kế hoạch về rỗng)"),
        ("7", "Mọi khối đã qua mà việc chưa xong"),
        ("8", "Kéo khối sang giờ khác hoặc xếp khối mới"),
        ("9", "Kéo từ cột From previous days sang cột ngày"),
        ("10", "Xóa khối"),
        ("11", "Xóa khối khi không còn khối nào"),
        ("12", "Mark complete: xóa khối chưa chạy, cắt khối đang chạy"),
        ("13", "Mở lại việc"),
    ]
    tr = "".join(f'<TR><TD ALIGN="LEFT"><B>{n}</B></TD><TD ALIGN="LEFT">{esc(x)}</TD></TR>' for n, x in rows)
    s += (f'  LEG [shape=plaintext, label=<<TABLE BORDER="1" CELLBORDER="0" CELLSPACING="0" CELLPADDING="4" COLOR="{LINE}">'
          f'<TR><TD COLSPAN="2" ALIGN="LEFT"><B>Chuyển trạng thái</B></TD></TR>{tr}</TABLE>>, fontsize=11, fontname="{FONT}"];\n')
    s += "  C -> LEG [style=invis];\n"
    render(graph(s, rankdir="TB", extra="compound=true; newrank=true;"), "chuong-2/trang-thai-viec")


JOBS = {"tong-quan": tong_quan, "kien-truc": kien_truc, "cac-lop": cac_lop, "dieu-huong": dieu_huong, "trang-thai": trang_thai}

if __name__ == "__main__":
    pick = sys.argv[1] if len(sys.argv) > 1 else ""
    for k, f in JOBS.items():
        if pick in k:
            f()
