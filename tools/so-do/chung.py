# -*- coding: utf-8 -*-
"""Phần dùng chung của các script vẽ sơ đồ: đường ra, phông, tìm Graphviz `dot`, ghi .svg và .png."""
import html
import shutil
import subprocess
import sys
import textwrap
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
OUT = ROOT / "docs" / "bao-cao" / "tai-nguyen"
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
