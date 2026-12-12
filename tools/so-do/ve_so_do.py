# -*- coding: utf-8 -*-
"""
Vẽ 5 sơ đồ kiến trúc, điều hướng, trạng thái của báo cáo bằng Graphviz (thay cho Mermaid).

Chuẩn vẽ:
  - Tổng quan hệ thống, Kiến trúc tổng thể, Các lớp MVC: C4 model (Context, Container, Component);
    màu và ký hiệu theo C4: người dùng xanh đậm, hệ thống xanh, hệ thống ngoài xám, container xanh nhạt,
    component xanh rất nhạt, nhãn nối ghi "việc [giao thức]".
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
FONT = "Segoe UI"

# Màu theo C4 model: (nền, viền, chữ)
C4 = {
    "person": ("#08427B", "#052E56", "#FFFFFF"),
    "system": ("#1168BD", "#0B4884", "#FFFFFF"),
    "ext": ("#8C8C8C", "#6B6B6B", "#FFFFFF"),
    "container": ("#438DD5", "#2E6295", "#FFFFFF"),
    "component": ("#85BBF0", "#5D82A8", "#0B2540"),
    "db": ("#438DD5", "#2E6295", "#FFFFFF"),
}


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


def c4(id_, kind, name, tech="", desc="", width=30):
    """Một ô C4: tên đậm, [công nghệ], mô tả."""
    fill, line, ink = C4[kind]
    rows = [f'<TR><TD><FONT POINT-SIZE="14" COLOR="{ink}"><B>{esc(name)}</B></FONT></TD></TR>']
    if tech:
        rows.append(f'<TR><TD><FONT POINT-SIZE="10" COLOR="{ink}">[{esc(tech)}]</FONT></TD></TR>')
    if desc:
        rows.append(f'<TR><TD><FONT POINT-SIZE="11" COLOR="{ink}">{wrap(desc, width)}</FONT></TD></TR>')
    label = '<<TABLE BORDER="0" CELLBORDER="0" CELLSPACING="0" CELLPADDING="3">' + "".join(rows) + "</TABLE>>"
    shape = "cylinder" if kind == "db" else "box"
    style = "filled" if kind == "db" else "rounded,filled"
    return f'  {id_} [label={label}, shape={shape}, style="{style}", fillcolor="{fill}", color="{line}", penwidth=1.4, margin="0.18,0.12"];\n'


def edge(a, b, label="", tech="", dashed=False, both=False, extra=""):
    text = esc(label) + (f"<BR/>[{esc(tech)}]" if tech else "")
    lab = f"<{text}>" if text else '""'
    attrs = [f"label={lab}", "fontsize=10.5", f'fontname="{FONT}"', 'color="#555555"', 'fontcolor="#333333"', "arrowsize=0.8"]
    if dashed:
        attrs.append('style="dashed"')
    if both:
        attrs.append("dir=both")
    return f'  {a} -> {b} [{", ".join(attrs)}{", " + extra if extra else ""}];\n'


def cluster(id_, title, body, sub=""):
    cap = f"{esc(title)}" + (f'<BR/><FONT POINT-SIZE="10" COLOR="#555555">[{esc(sub)}]</FONT>' if sub else "")
    return (f'  subgraph cluster_{id_} {{\n    label=<<B>{cap}</B>>; labeljust="r"; fontsize=12; fontname="{FONT}";\n'
            f'    style="dashed,rounded"; color="#444444"; penwidth=1.3; margin=18;\n{body}  }}\n')


def graph(body, rankdir="LR", extra=""):
    return (f'digraph G {{\n  rankdir={rankdir}; bgcolor="white"; pad=0.3; nodesep=0.45; ranksep=0.8; splines=true; {extra}\n'
            f'  node [fontname="{FONT}"]; edge [fontname="{FONT}"];\n{body}}}\n')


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
def tong_quan():
    """Hình 1.1, C4 mức 1 (System Context) kèm các phân hệ chính của Kairo."""
    b = c4("U", "person", "Sinh viên, nhóm đồ án", "Người dùng", "Quản lý việc, lên kế hoạch ngày, theo dõi giờ và chi phí")
    b += c4("AI", "ext", "Trợ lý AI", "Claude, MCP client", "Đọc và ghi dữ liệu thay người dùng")
    b += c4("ICS", "ext", "Nguồn lịch .ics", "Moodle, Coursera...", "Hạn nộp bài, lịch học")
    b += c4("MAIL", "ext", "Email chuyển tiếp", "Mailgun, DKIM", "Thư gửi tới địa chỉ riêng của người dùng")
    b += c4("GIN", "ext", "Google Calendar và Meet", "Google APIs", "Lịch bận, bản chép lời cuộc họp")
    b += c4("GOUT", "ext", "Ứng dụng lịch ngoài", "Google Calendar, Apple, Outlook", "Nhận kế hoạch qua link iCal")
    b += c4("GEM", "ext", "Gemini AI", "Gemini API", "Tạo biên bản họp và gợi ý việc")
    body = ""
    body += c4("MT", "container", "My tasks và Dự án", "", "List, Board, Gantt, Calendar, Workload, Documents, Meetings; việc được giao và Import CSV")
    body += c4("IN", "container", "Inbox", "", "Activity, @Mention, Bookmarks")
    body += c4("PL", "container", "Planner", "", "Kế hoạch theo ngày")
    body += c4("SC", "container", "Schedule 24 giờ", "", "Khối giờ, tránh giờ bận")
    body += c4("TS", "container", "Thực hiện và Chi phí", "", "Timer, Time tracking, Budget, Timesheets")
    body += c4("DN", "container", "Hoàn thành", "", "Dashboard, Audit, Contribution")
    body += edge("MT", "PL") + edge("PL", "SC") + edge("SC", "TS") + edge("TS", "DN") + edge("MT", "IN", dashed=True)
    s = b + cluster("K", "Hệ thống Kairo", body, "Software System")
    s += edge("U", "MT", "Dùng qua trình duyệt", "HTTPS")
    s += edge("AI", "MT", "Đọc, ghi việc", "MCP, OAuth 2.0")
    s += edge("ICS", "MT", "Nạp việc theo lịch", "HTTP GET")
    s += edge("MAIL", "MT", "Biến thư thành việc", "Webhook MIME")
    s += edge("GIN", "MT", "Nạp bản chép lời", "REST, OAuth 2.0")
    s += edge("GIN", "SC", "Giờ bận", "REST, OAuth 2.0")
    s += edge("SC", "GOUT", "Đồng bộ kế hoạch", "iCal, REST")
    s += edge("MT", "GEM", "Biên bản và gợi ý việc", "HTTPS")
    s += "  {rank=same; U; AI; ICS; MAIL; GIN;}\n  {rank=same; MT; IN;}\n  {rank=same; PL; GEM;}\n  {rank=same; SC; GOUT;}\n"
    render(graph(s, rankdir="TB", extra="newrank=true; nodesep=0.5; ranksep=0.7;"), "chuong-1/tong-quan-he-thong")


def kien_truc():
    """Hình 2.3, C4 mức 2 (Container)."""
    b = c4("B", "person", "Người dùng", "", "Sinh viên, nhóm đồ án")
    b += c4("MCPC", "ext", "Ứng dụng MCP", "Claude, trợ lý AI", "")
    b += c4("ICS", "ext", "Máy chủ nguồn .ics", "Moodle, lịch trường", "")
    b += c4("GGL", "ext", "Google APIs", "Calendar, Meet, Drive Picker", "")
    b += c4("GEM", "ext", "Gemini AI API", "", "Biên bản họp và gợi ý việc")
    b += c4("MG", "ext", "Mailgun", "", "Nhận thư vào, gửi thư ra")
    b += c4("CAL", "ext", "Ứng dụng lịch ngoài", "", "Đăng ký link iCal kế hoạch")
    dev = c4("SPA", "container", "Giao diện web", "Blade, Tailwind CSS 4, Alpine.js", "FullCalendar, Tiptap, KaTeX", 34)
    sv = c4("W", "container", "Máy chủ web", "Nginx, PHP-FPM 8.4", "HTTPS Let's Encrypt", 30)
    sv += c4("L", "container", "Ứng dụng Laravel 13", "PHP", "Route, Middleware, Controller hoặc MCP, Policy, Service, Model", 34)
    sv += c4("D", "db", "MySQL 8.0", "Cơ sở dữ liệu", "37 bảng nghiệp vụ, jobs, OAuth Passport", 26)
    sv += c4("F", "db", "Kho tệp đính kèm", "Ổ đĩa local riêng tư", "", 26)
    sv += c4("Q", "container", "Queue worker", "kairo-queue.service", "Xử lý job nền", 26)
    sv += c4("S", "container", "Scheduler", "cron, schedule:run, mysqldump", "Chạy định kỳ", 26)
    s = b + cluster("DEV", "Trình duyệt của người dùng", dev, "Desktop, Mobile") + cluster("SV", "Máy chủ ứng dụng", sv, "Ubuntu 24.04, Azure VM")
    s += edge("B", "SPA", "Dùng") + edge("SPA", "W", "Gửi request", "HTTPS") + edge("MCPC", "W", "Gọi 42 tool", "OAuth 2.0, JSON-RPC")
    s += edge("W", "L", "Chuyển request", "FastCGI")
    s += edge("L", "D", "Đọc, ghi", "SQL") + edge("L", "F", "Đọc, ghi tệp")
    s += edge("Q", "L", "Chạy job") + edge("S", "L", "Gọi lệnh định kỳ")
    s += edge("L", "ICS", "Nạp lịch, chống SSRF", "HTTP GET")
    s += edge("L", "GGL", "Đồng bộ hai chiều", "REST, OAuth 2.0", both=True)
    s += edge("L", "GEM", "Tạo biên bản", "HTTPS API")
    s += edge("MG", "W", "Thư tới, tự kiểm DKIM", "POST webhook MIME")
    s += edge("L", "MG", "Gửi thư qua hàng đợi", "SMTP")
    s += edge("CAL", "W", "Lấy lịch kế hoạch", "GET /calendar/{token}.ics")
    render(graph(s, extra="newrank=true;"), "chuong-2/kien-truc-tong-the")


def cac_lop():
    """Hình 2.4, C4 mức 3 (Component) của ứng dụng Laravel."""
    b = c4("B", "person", "Trình duyệt", "Blade, Alpine.js", "")
    b += c4("DB", "db", "MySQL 8", "", "37 bảng nghiệp vụ", 24)
    app = c4("R", "component", "Route", "routes/modules/*.php", "15 tệp", 26)
    app += c4("MW", "component", "Middleware", "", "auth, EnsureAccountActive, EnsurePasswordChanged, EnsureUserIsAdmin, NoStoreHtml", 30)
    app += c4("C", "component", "Controller", "46 lớp", "TaskController, TimeBlockController, MeetingController, TimesheetController...", 32)
    app += c4("V1", "component", "Kiểm tra đầu vào", "FormRequest, validate", "", 26)
    app += c4("P", "component", "Policy", "13 lớp", "TaskPolicy, ProjectPolicy, PagePolicy...", 28)
    app += c4("S", "component", "Service", "44 lớp", "TaskService, PlannerService, MeetingService, TimesheetService, AuditService...", 32)
    app += c4("M", "component", "Model", "34 lớp Eloquent", "trait Auditable", 24)
    app += c4("VW", "component", "View", "Blade", "shared/*, components/*", 24)
    app += c4("MCP", "component", "MCP Server", "app/Mcp/", "OAuth2 Passport, 42 Tool, 4 Prompt", 28)
    app += c4("J", "component", "Scheduler và Queue Jobs", "app/Jobs/", "Mailgun MIME webhook, Link iCal", 28)
    s = b + cluster("APP", "Ứng dụng Laravel 13", app, "Container")
    s += edge("B", "R", "Gửi request", "HTTP, CSRF") + edge("R", "MW") + edge("MW", "C")
    s += edge("C", "V1", "Kiểm tra") + edge("C", "P", "Phân quyền")
    s += edge("C", "S", "Gọi nghiệp vụ") + edge("S", "M") + edge("M", "DB", "Đọc, ghi", "SQL")
    s += edge("C", "VW", "Chọn view")
    s += edge("C", "B", "Trả HTML (qua View) hoặc JSON", dashed=True, extra="constraint=false")
    s += edge("MCP", "S") + edge("J", "S")
    s += "  {rank=same; C; P; V1; VW;}\n  {rank=same; S; MCP; J;}\n"
    render(graph(s, rankdir="TB", extra="newrank=true; nodesep=0.4; ranksep=0.8;"), "chuong-2/cac-lop-mvc")


def node_site(id_, title, sub="", fill="#FFFFFF", line="#7A8696", width=26):
    rows = f'<TR><TD ALIGN="LEFT"><B><FONT POINT-SIZE="12">{esc(title)}</FONT></B></TD></TR>'
    if sub:
        rows += f'<TR><TD ALIGN="LEFT"><FONT POINT-SIZE="10" COLOR="#444444">{wrap(sub, width)}</FONT></TD></TR>'
    return (f'  {id_} [label=<<TABLE BORDER="0" CELLBORDER="0" CELLSPACING="0" CELLPADDING="2">{rows}</TABLE>>, shape=box, '
            f'style="rounded,filled", fillcolor="{fill}", color="{line}", margin="0.14,0.08"];\n')


def dieu_huong():
    """Hình 2.6, site map dạng cây (trái sang phải)."""
    N = [
        ("LG", "Đăng nhập, Đăng ký, Quên mật khẩu", "", "#FDEBD0"),
        ("INV", "Trang nhận lời mời", "/invitations/{token}", "#FDEBD0"),
        ("MT", "My tasks (trang mở mặc định)", "Tab: List, Board, Calendar, Dashboard, Documents, Meetings, Page ghim", "#CFE3F7"),
        ("IN", "Inbox", "Activity, Bookmarks, Archive, @Mentioned", ""),
        ("PL", "Planner", "Cột From previous days, cột ngày, khay Unscheduled", ""),
        ("SC", "Schedule 24 giờ", "Day, Week, Month; giờ nghỉ trưa; khay Unscheduled", ""),
        ("TS", "Timesheets", "My timesheet, Time review, Export CSV", ""),
        ("PJ", "Projects", "", ""),
        ("TR", "Trash", "Mục đã xóa, Restore", ""),
        ("SR", "Search", "/search/results: Tasks, Messages, Projects, Pages", ""),
        ("AV", "Menu avatar", "", ""),
        ("PJL", "Danh sách dự án", "Template gallery (/projects/new)", ""),
        ("PJD", "Chi tiết dự án", "Tab: Overview, List, Board, Gantt, Calendar, Dashboard, Workload, Documents, Messages, Meetings, Timesheets, Embed, Page ghim, Share", "#CFE3F7"),
        ("ACT", "Panel Activity", "Lọc người, Restore, Undo import", ""),
        ("SU", "Status update", "Soạn toàn trang, nháp, nổi bật", ""),
        ("MS", "Messages", "Gửi thảo luận, trả lời, @mention", ""),
        ("OOO", "Set out of office", "", ""),
        ("ST", "Hộp Settings", "", ""),
        ("LO", "Log out", "", ""),
        ("AD", "Admin console", "Users, Audit log (chỉ quản trị viên)", "#EEEEEE"),
        ("S1", "Profile, Account", "Manage emails, đổi mật khẩu, đăng xuất phiên khác", ""),
        ("S2", "Notifications, Email forwarding, Display, Navigation", "Display: Light, Dark, System", ""),
        ("S3", "Schedule", "Giờ làm việc, nghỉ trưa, link iCal kế hoạch", ""),
        ("S4", "Integrations", "Nguồn .ics, Google (Calendar, Meet, Drive), Apps (MCP OAuth)", ""),
    ]
    s = "".join(node_site(i, t, sub, f or "#FFFFFF") for i, t, sub, f in N)
    tree = [("LG", "MT"), ("INV", "LG"), ("MT", "IN"), ("MT", "PL"), ("MT", "SC"), ("MT", "TS"), ("MT", "PJ"), ("MT", "TR"),
            ("MT", "SR"), ("MT", "AV"), ("PJ", "PJL"), ("PJL", "PJD"), ("PJD", "ACT"), ("PJD", "SU"), ("PJD", "MS"),
            ("AV", "OOO"), ("AV", "ST"), ("AV", "LO"), ("AV", "AD"), ("ST", "S1"), ("ST", "S2"), ("ST", "S3"), ("ST", "S4")]
    s += "".join(f'  {a} -> {b} [color="#666666", arrowsize=0.7];\n' for a, b in tree)
    note = ('  NOTE [shape=note, style=filled, fillcolor="#FFFBE6", color="#B8A54A", fontsize=10, fontname="Segoe UI", label=<'
            "Ngăn Today's schedule hiện ở mọi trang.<BR ALIGN=\"LEFT\"/>"
            "Panel chi tiết việc, Page, Dashboard, Meetings mở được<BR ALIGN=\"LEFT\"/>"
            "từ My tasks, Chi tiết dự án, Inbox và Search.<BR ALIGN=\"LEFT\"/>>];\n")
    s += note + "  AV -> NOTE [style=invis];\n"
    render(graph(s, extra='nodesep=0.2; ranksep=0.35; splines=ortho;'), "chuong-2/so-do-dieu-huong")


def trang_thai():
    """Hình 2.5, UML state machine của trạng thái việc."""
    def st(id_, name, dashed=False):
        style = 'rounded,filled,dashed' if dashed else 'rounded,filled'
        return (f'    {id_} [label=<<B>{esc(name)}</B>>, shape=box, style="{style}", fillcolor="#EAF2FB", color="#2E6295", '
                f'penwidth=1.4, fontsize=12, margin="0.2,0.12"];\n')
    inner = st("A", "Chưa xếp (khay Unscheduled)") + st("B", "Có ngày kế hoạch (planned_on)")
    inner += st("C", "Có khối giờ (time_blocks)") + st("D", "Khối lỡ (suy ra, không lưu)", True)
    inner += '    I [shape=circle, style=filled, fillcolor="#222222", label="", width=0.2, fixedsize=true];\n'
    s = cluster("todo", "todo", inner)
    s += '  F [label=<<B>done</B>>, shape=box, style="rounded,filled", fillcolor="#E3F4E3", color="#3F7F3F", penwidth=1.4, fontsize=12, margin="0.3,0.15"];\n'
    def t(a, b, n, extra=""):
        return f'  {a} -> {b} [label="{n}", fontsize=13, fontname="{FONT}", fontcolor="#B22222", color="#444444"{", " + extra if extra else ""}];\n'
    s += t("I", "A", "①") + t("I", "C", "②")
    s += t("B", "A", "④") + t("A", "B", "③") + t("A", "C", "⑤") + t("B", "C", "⑥")
    s += t("D", "C", "⑧") + t("C", "D", "⑦") + t("D", "B", "⑨") + t("D", "A", "⑩") + t("C", "A", "⑪")
    s += t("B", "F", "⑫", "ltail=cluster_todo") + t("F", "D", "", 'lhead=cluster_todo, constraint=false, taillabel="⑬", labeldistance=2.6, labelangle=-30, labelfontsize=13, labelfontcolor="#B22222", labelfontname="Segoe UI"')
    s += "  {rank=same; A; B; F;}\n  {rank=same; C; D;}\n"
    rows = [
        ("①", "Add task, Import CSV, nguồn Task, email, cuộc họp, được giao"),
        ("②", "Bấm ô giờ trống trên Schedule; sự kiện có độ dài chưa kết thúc"),
        ("③", "Kéo vào cột ngày (Planner), Plan for today, Snooze"),
        ("④", "Bỏ ngày kế hoạch (Clear)"),
        ("⑤", "Kéo vào lưới Schedule; chọn giờ ở dòng Planned"),
        ("⑥", "Kéo vào lưới Schedule (ngày kế hoạch về rỗng)"),
        ("⑦", "Mọi khối đã qua mà việc chưa xong"),
        ("⑧", "Kéo khối sang giờ khác hoặc xếp khối mới"),
        ("⑨", "Kéo từ cột From previous days sang cột ngày"),
        ("⑩", "Xóa khối"),
        ("⑪", "Xóa khối khi không còn khối nào"),
        ("⑫", "Mark complete: xóa khối chưa chạy, cắt khối đang chạy"),
        ("⑬", "Mở lại việc"),
    ]
    tr = "".join(f'<TR><TD ALIGN="LEFT"><FONT COLOR="#B22222"><B>{n}</B></FONT></TD><TD ALIGN="LEFT">{esc(x)}</TD></TR>' for n, x in rows)
    s += (f'  LEG [shape=plaintext, label=<<TABLE BORDER="1" CELLBORDER="0" CELLSPACING="0" CELLPADDING="4" COLOR="#999999">'
          f'<TR><TD COLSPAN="2" ALIGN="LEFT"><B>Chuyển trạng thái</B></TD></TR>{tr}</TABLE>>, fontsize=11, fontname="{FONT}"];\n')
    s += "  C -> LEG [style=invis];\n"
    render(graph(s, rankdir="TB", extra="compound=true; newrank=true;"), "chuong-2/trang-thai-viec")


JOBS = {"tong-quan": tong_quan, "kien-truc": kien_truc, "cac-lop": cac_lop, "dieu-huong": dieu_huong, "trang-thai": trang_thai}

if __name__ == "__main__":
    pick = sys.argv[1] if len(sys.argv) > 1 else ""
    for k, f in JOBS.items():
        if pick in k:
            f()
