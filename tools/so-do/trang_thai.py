# -*- coding: utf-8 -*-
"""Hình 2.5, trạng thái việc: UML state machine đơn sắc, nhãn ghi thẳng trên đường chuyển. Ra chuong-2/trang-thai-viec."""
from chung import FONT, esc, graph, render


def trang_thai():
    """Hình 2.5, UML state machine đơn sắc: nhãn ghi thẳng trên đường chuyển."""
    def st(id_, name, dashed=False):
        return (f'    {id_} [label=<<B>{esc(name)}</B>>, shape=box, style="rounded{",dashed" if dashed else ""}", color="#000000", '
                f'fontsize=13, penwidth=1.4, margin="0.25,0.14"];\n')
    inner = st("A", "Chưa xếp") + st("B", "Có ngày kế hoạch") + st("C", "Có khối giờ") + st("D", "Khối lỡ (suy ra, không lưu)", True)
    inner += '    I [shape=circle, style=filled, fillcolor="#000000", label="", width=0.25, fixedsize=true];\n'
    s = (f'  subgraph cluster_todo {{ label=<<B>todo</B>>; labeljust="l"; fontsize=13; fontname="{FONT}"; style="rounded"; color="#000000"; '
         f'penwidth=1.6; margin=22;\n{inner}  }}\n')
    s += '  F [label=<<B>done</B>>, shape=box, style="rounded", color="#000000", fontsize=13, penwidth=1.4, margin="0.3,0.15"];\n'
    def t(a, b, n, extra=""):
        return (f'  {a} -> {b} [label=<<TABLE BORDER="0" CELLBORDER="0" CELLPADDING="2" BGCOLOR="white"><TR><TD>{esc(n)}</TD></TR></TABLE>>, fontsize=11, fontname="{FONT}", color="#000000", arrowhead=vee, arrowsize=0.8, penwidth=0.8'
                f'{", " + extra if extra else ""}];\n')
    s += t("I", "A", "thêm việc, nhập CSV, email, cuộc họp, được giao") + t("I", "C", "bấm ô giờ trống trên Schedule")
    s += t("A", "B", "kéo vào cột ngày, Plan for today") + t("B", "A", "bỏ ngày kế hoạch")
    s += t("A", "C", "kéo vào lưới Schedule") + t("B", "C", "kéo vào lưới Schedule")
    s += t("C", "D", "khối đã qua, việc chưa xong") + t("D", "C", "dời hoặc xếp khối mới")
    s += t("D", "B", "kéo từ From previous days") + t("D", "A", "xóa khối") + t("C", "A", "xóa khối cuối cùng")
    s += t("B", "F", "đánh dấu hoàn thành", "ltail=cluster_todo")
    s += t("F", "D", "mở lại việc", 'lhead=cluster_todo, constraint=false')
    s += "  {rank=same; A; B; F;}\n  {rank=same; C; D;}\n"
    render(graph(s, rankdir="TB", extra="compound=true; newrank=true; nodesep=1.1; ranksep=1.1;"), "chuong-2/trang-thai-viec")


if __name__ == "__main__":
    trang_thai()
