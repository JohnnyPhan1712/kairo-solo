# -*- coding: utf-8 -*-
"""A2 (Ch. 2): Sơ đồ phân rã 16 phân hệ theo 5 nhóm chức năng. Ra chuong-2/phan-ra-phan-he."""
from chung import FONT, esc, graph, render


def _box(id_, title, bold=False, pen=1.2):
    t = f"<B>{esc(title)}</B>" if bold else esc(title)
    return f'  {id_} [label=<{t}>, shape=box, style="rounded", color="#000000", fontsize=11, fontname="{FONT}", penwidth={pen}, margin="0.14,0.08"];\n'


def phan_ra_module():
    groups = [
        ("G1", "A. Nền tảng", [
            ("M01", "01. Tài khoản & Cài đặt"),
        ]),
        ("G2", "B. Lõi quản lý việc", [
            ("M02", "02. Công việc"),
            ("M03", "03. Dự án & Thành viên"),
            ("M04", "04. Tổ chức việc & View"),
        ]),
        ("G3", "C. Kế hoạch & Theo dõi", [
            ("M05", "05. Tiến độ & Nguồn lực"),
            ("M06", "06. Lập kế hoạch (Planner/Schedule)"),
            ("M07", "07. Thời gian & Chi phí"),
            ("M08", "08. Báo cáo & Đóng góp"),
        ]),
        ("G4", "D. Cộng tác", [
            ("M09", "09. Trao đổi (Bình luận/Messages)"),
            ("M10", "10. Tài liệu & Page"),
            ("M11", "11. Cuộc họp (Meet & AI)"),
            ("M12", "12. Thông báo & Inbox"),
        ]),
        ("G5", "E. Mở rộng & Vận hành", [
            ("M13", "13. Tích hợp & Nhập/Xuất"),
            ("M14", "14. MCP Server (Trợ lý AI)"),
            ("M15", "15. Lịch sử & Khôi phục"),
            ("M16", "16. Quản trị hệ thống"),
        ]),
    ]
    s = _box("ROOT", "Hệ thống Kairo (16 phân hệ · 75 UC · 115 BR)", bold=True, pen=1.8)
    for gid, glabel, items in groups:
        body = _box(gid, glabel, bold=True, pen=1.4)
        prev = gid
        for mid, mlabel in items:
            body += _box(mid, mlabel)
            body += f'  {prev} -> {mid} [color="#000000", arrowhead=none, penwidth=0.9];\n'
            prev = mid
        s += f'  subgraph cluster_{gid} {{\n    style="dashed,rounded"; color="#444444"; penwidth=1.0; margin=10;\n{body}  }}\n'
        s += f'  ROOT -> {gid} [color="#000000", arrowsize=0.75, penwidth=1.1];\n'
    render(graph(s, rankdir="TB", extra="nodesep=0.25; ranksep=0.45;"), "kien-truc/phan-ra-phan-he")


if __name__ == "__main__":
    phan_ra_module()
