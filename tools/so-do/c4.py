# -*- coding: utf-8 -*-
"""Ký hiệu C4 đơn sắc trắng đen dùng cho tổng quan, kiến trúc tổng thể, các lớp MVC."""
from chung import FONT, esc, wrap

C4 = {k: ("#FFFFFF", "#000000", "#000000") for k in ("person", "system", "ext", "container", "component", "db")}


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
    attrs = [f"label={lab}", "fontsize=10.5", f'fontname="{FONT}"', 'color="#000000"', 'fontcolor="#000000"', "arrowsize=0.8"]
    if dashed:
        attrs.append('style="dashed"')
    if both:
        attrs.append("dir=both")
    return f'  {a} -> {b} [{", ".join(attrs)}{", " + extra if extra else ""}];\n'


def cluster(id_, title, body, sub=""):
    cap = f"{esc(title)}" + (f'<BR/><FONT POINT-SIZE="10" COLOR="#000000">[{esc(sub)}]</FONT>' if sub else "")
    return (f'  subgraph cluster_{id_} {{\n    label=<<B>{cap}</B>>; labeljust="r"; fontsize=12; fontname="{FONT}";\n'
            f'    style="dashed,rounded"; color="#000000"; penwidth=1.3; margin=18;\n{body}  }}\n')
