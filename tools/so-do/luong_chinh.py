# -*- coding: utf-8 -*-
"""A1 (Ch. 2): Sơ đồ hoạt động tổng thể luồng nghiệp vụ chính. Ra chuong-2/luong-nghiep-vu-chinh."""
from chung import FONT, esc, graph, render, wrap


def box(id_, title, sub="", w=24):
    rows = [f'<TR><TD><FONT POINT-SIZE="12"><B>{esc(title)}</B></FONT></TD></TR>']
    if sub:
        rows.append(f'<TR><TD><FONT POINT-SIZE="10">{wrap(sub, w)}</FONT></TD></TR>')
    lab = '<<TABLE BORDER="0" CELLBORDER="0" CELLSPACING="0" CELLPADDING="2">' + "".join(rows) + "</TABLE>>"
    return f'  {id_} [label={lab}, shape=box, style="rounded", color="#000000", penwidth=1.3, margin="0.16,0.10"];\n'


def edge(a, b, label="", extra=""):
    lab = f'<<TABLE BORDER="0" CELLBORDER="0" CELLPADDING="2" BGCOLOR="white"><TR><TD>{esc(label)}</TD></TR></TABLE>>' if label else '""'
    return f'  {a} -> {b} [label={lab}, fontsize=10, fontname="{FONT}", color="#000000", arrowsize=0.8{", " + extra if extra else ""}];\n'


def luong_chinh():
    s = '  ST [shape=circle, style=filled, fillcolor="#000000", label="", width=0.24, fixedsize=true];\n'
    s += '  EN [shape=doublecircle, style=filled, fillcolor="#000000", label="", width=0.22, fixedsize=true];\n'
    s += box("S1", "Tạo tay / Giao việc", "CSV, nút + Create", 20)
    s += box("S2", "Nguồn lịch ngoài", ".ics, Google Calendar", 22)
    s += box("S3", "Email chuyển tiếp", "Mailgun + tự kiểm DKIM", 22)
    s += box("S4", "Họp AI & MCP", "Gợi ý Gemini, 47 tool", 22)
    s += box("MT", "My tasks (todo)", "Vào section đầu", 24)
    s += box("IN", "Thông báo Inbox", "Activity, @Mention", 22)
    s += box("PL", "Planner", "Đặt ngày kế hoạch (planned_on)", 28)
    s += box("SC", "Schedule 24 giờ", "Xếp khối giờ, tránh giờ bận & nghỉ trưa", 30)
    s += box("DO", "Thực hiện & Ghi giờ", "Dock góc phải, Timer, Time tracking", 30)
    s += f'  DEC [label=<<B>Hoàn thành?</B>>, shape=diamond, color="#000000", fontsize=11, fontname="{FONT}", penwidth=1.3, margin="0.12,0.08"];\n'
    s += box("MS", "Khối lỡ", "From previous days, dời lịch", 24)
    s += box("DN", "Hoàn thành (done)", "Cắt/xóa khối thừa, sinh kỳ lặp, mở chặn", 32)
    s += box("RP", "Tổng hợp & Minh chứng", "Dashboard, Workload, Timesheets, Contribution", 34)

    for src in ("S1", "S2", "S3", "S4"):
        s += edge("ST", src) + edge(src, "MT")
    s += edge("MT", "IN", "ghi dòng báo", "style=dashed")
    s += edge("MT", "PL") + edge("PL", "SC") + edge("SC", "DO") + edge("DO", "DEC")
    s += edge("DEC", "MS", "[Chưa xong, quá giờ]") + edge("MS", "SC", "xếp lại khối", "constraint=false")
    s += edge("DEC", "DN", "[Đánh dấu xong]") + edge("DN", "RP") + edge("RP", "EN")
    s += "  {rank=same; S1; S2; S3; S4;}\n  {rank=same; MT; IN;}\n  {rank=same; DEC; MS;}\n"
    render(graph(s, rankdir="TB", extra="newrank=true; nodesep=0.4; ranksep=0.55;"), "van-hanh/luong-nghiep-vu-chinh")


if __name__ == "__main__":
    luong_chinh()
