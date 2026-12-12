# -*- coding: utf-8 -*-
"""
Trình sinh sơ đồ ERD Kairo (chuẩn Chen / Merise UIT học theo mẫu IS201).
Đọc nguồn dữ liệu từ `schema.py`, giải bố cục & chống va chạm, rồi xuất đồng thời:
  1. 6 file SVG vector sắc nét (`docs/diagrams/erd/kairo-erd-*.svg`)
  2. 1 file `.drawio` 6 trang chỉnh tay kéo thả được (`docs/diagrams/erd/kairo-erd.drawio`)
  3. 1 file `.html` tương tác (zoom/pan, hover highlight, tìm kiếm, bật/tắt màu nhóm, xuất SVG/PNG)

Chạy:
  python tools/so-do/erd/generate.py
"""

from __future__ import annotations

import html
import json
import math
import os
import sys
from pathlib import Path
from typing import Any
from xml.sax.saxutils import escape as xml_escape

ROOT = Path(__file__).resolve().parents[3]
sys.path.insert(0, str(Path(__file__).resolve().parent))

from schema import ENTITIES, GROUPS, PAGES, REL_BY_ID, RELATIONSHIPS  # noqa: E402

OUT_DIR = ROOT / "docs" / "bao-cao" / "tai-nguyen" / "chuong-2" / "erd"

# ======================================================================================
# 1. TIỆN ÍCH ĐO CHỮ & HÌNH HỌC
# ======================================================================================

NARROW_CHARS = set("ilIjtfr1.,:;!|'\"()[]{}")
WIDE_CHARS = set("mwMWGOQ@#%&")


def measure_line(text: str, font_size: float = 13.0, bold: bool = False) -> float:
    w = 0.0
    for ch in text:
        if ch == " ":
            w += 0.30
        elif ch in NARROW_CHARS:
            w += 0.36
        elif ch in WIDE_CHARS:
            w += 0.86
        elif ch.isupper():
            w += 0.68
        else:
            w += 0.56
    factor = 1.07 if bold else 1.0
    return w * font_size * factor


def measure_text(text: str, font_size: float = 13.0, bold: bool = False) -> tuple[float, float]:
    lines = text.split("\n")
    max_w = max((measure_line(line, font_size, bold) for line in lines), default=0.0)
    h = len(lines) * (font_size * 1.28)
    return max_w, h


def rect_border_point(cx: float, cy: float, w: float, h: float, tx: float, ty: float) -> tuple[float, float]:
    dx = tx - cx
    dy = ty - cy
    if abs(dx) < 1e-6 and abs(dy) < 1e-6:
        return cx, cy
    hw, hh = w / 2.0, h / 2.0
    sx = hw / abs(dx) if abs(dx) > 1e-6 else 1e9
    sy = hh / abs(dy) if abs(dy) > 1e-6 else 1e9
    t = min(sx, sy)
    return cx + dx * t, cy + dy * t


def diamond_border_point(cx: float, cy: float, w: float, h: float, tx: float, ty: float) -> tuple[float, float]:
    dx = tx - cx
    dy = ty - cy
    if abs(dx) < 1e-6 and abs(dy) < 1e-6:
        return cx, cy
    hw, hh = w / 2.0, h / 2.0
    denom = abs(dx) / hw + abs(dy) / hh
    if denom < 1e-6:
        return cx, cy
    t = 1.0 / denom
    return cx + dx * t, cy + dy * t


def ellipse_border_point(cx: float, cy: float, rx: float, ry: float, tx: float, ty: float) -> tuple[float, float]:
    dx = tx - cx
    dy = ty - cy
    if abs(dx) < 1e-6 and abs(dy) < 1e-6:
        return cx, cy
    denom = math.hypot(dx / rx, dy / ry)
    if denom < 1e-6:
        return cx, cy
    return cx + dx / denom, cy + dy / denom


def aabb_overlap(a: tuple[float, float, float, float], b: tuple[float, float, float, float], pad: float = 0.0) -> tuple[float, float]:
    """Trả về độ lấn (ox, oy) giữa 2 hộp (x1, y1, x2, y2). Nếu không giao trả về (0, 0)."""
    ox = min(a[2] + pad, b[2] + pad) - max(a[0] - pad, b[0] - pad)
    oy = min(a[3] + pad, b[3] + pad) - max(a[1] - pad, b[1] - pad)
    if ox > 0 and oy > 0:
        return ox, oy
    return 0.0, 0.0


def polyline_point_at_dist(pts: list[tuple[float, float]], dist: float) -> tuple[float, float]:
    """Lấy tọa độ điểm cách đầu polyline một khoảng `dist` (nếu ngắn hơn thì lấy trung điểm)."""
    if len(pts) < 2:
        return pts[0] if pts else (0.0, 0.0)
    total = 0.0
    segs = []
    for i in range(len(pts) - 1):
        d = math.hypot(pts[i + 1][0] - pts[i][0], pts[i + 1][1] - pts[i][1])
        segs.append((pts[i], pts[i + 1], d))
        total += d
    if total < 1e-6:
        return pts[0]
    target = min(dist, total * 0.42)
    acc = 0.0
    for p0, p1, d in segs:
        if d > 1e-6 and acc + d >= target:
            u = (target - acc) / d
            return p0[0] + (p1[0] - p0[0]) * u, p0[1] + (p1[1] - p0[1]) * u
        acc += d
    return pts[len(pts) // 2]


# ======================================================================================
# 2. TÍNH TOÁN BỐ CỤC & GIẢI VA CHẠM CHO TỪNG TRANG
# ======================================================================================

def rounded_diamond_path(cx: float, cy: float, w: float, h: float, corner: float = 7.0) -> str:
    """Vẽ hình thoi bo góc đỉnh tinh tế giống hệt mẫu Lucidchart SVG."""
    hw, hh = w / 2.0, h / 2.0
    top = (cx, cy - hh)
    right = (cx + hw, cy)
    bottom = (cx, cy + hh)
    left = (cx - hw, cy)
    verts = [top, right, bottom, left]

    def lerp(p1: tuple[float, float], p2: tuple[float, float], dist: float) -> tuple[float, float]:
        L = math.hypot(p2[0] - p1[0], p2[1] - p1[1])
        u = min(dist / max(L, 1.0), 0.25)
        return p1[0] + (p2[0] - p1[0]) * u, p1[1] + (p2[1] - p1[1]) * u

    parts = []
    for i in range(4):
        prev_v = verts[(i - 1) % 4]
        curr_v = verts[i]
        next_v = verts[(i + 1) % 4]
        p_in = lerp(curr_v, prev_v, corner)
        p_out = lerp(curr_v, next_v, corner)
        if i == 0:
            parts.append(f"M {p_in[0]:.1f} {p_in[1]:.1f}")
        else:
            parts.append(f"L {p_in[0]:.1f} {p_in[1]:.1f}")
        parts.append(f"Q {curr_v[0]:.1f} {curr_v[1]:.1f} {p_out[0]:.1f} {p_out[1]:.1f}")
    parts.append("Z")
    return " ".join(parts)


def rounded_polyline_path(pts: list[tuple[float, float]], radius: float = 10.0) -> str:
    if len(pts) < 2:
        return ""
    if len(pts) == 2:
        return f"M {pts[0][0]:.1f} {pts[0][1]:.1f} L {pts[1][0]:.1f} {pts[1][1]:.1f}"
    parts = [f"M {pts[0][0]:.1f} {pts[0][1]:.1f}"]
    for i in range(1, len(pts) - 1):
        p0, p1, p2 = pts[i - 1], pts[i], pts[i + 1]
        d1 = math.hypot(p1[0] - p0[0], p1[1] - p0[1])
        d2 = math.hypot(p2[0] - p1[0], p2[1] - p1[1])
        r = min(radius, d1 * 0.4, d2 * 0.4)
        if r < 1.5:
            parts.append(f"L {p1[0]:.1f} {p1[1]:.1f}")
            continue
        q1 = (p1[0] - (p1[0] - p0[0]) * r / d1, p1[1] - (p1[1] - p0[1]) * r / d1)
        q2 = (p1[0] + (p2[0] - p1[0]) * r / d2, p1[1] + (p2[1] - p1[1]) * r / d2)
        parts.append(f"L {q1[0]:.1f} {q1[1]:.1f}")
        parts.append(f"Q {p1[0]:.1f} {p1[1]:.1f} {q2[0]:.1f} {q2[1]:.1f}")
    parts.append(f"L {pts[-1][0]:.1f} {pts[-1][1]:.1f}")
    return " ".join(parts)


def compute_attr_oval_size(name: str, is_pk: bool = False, is_comp: bool = False) -> tuple[float, float]:
    fs = 12.5 if not is_comp else 12.8
    tw, _ = measure_text(name, fs, bold=(is_pk or is_comp))
    rx = max(34.0, tw / 2.0 + 15.0)
    ry = 17.5 if not is_comp else 19.0
    return rx, ry


def place_attrs_on_arcs(
    parent_id: str,
    px: float,
    py: float,
    pw: float,
    ph: float,
    attr_items: list[dict[str, Any]],
    arcs: list[tuple[float, float]],
    ring_r: tuple[float, float],
    parent_kind: str = "entity",
) -> list[dict[str, Any]]:
    """Rải danh sách thuộc tính hình bầu dục theo 1 hoặc 2 vòng cung so le đẹp mắt."""
    n = len(attr_items)
    if n == 0:
        return []
    r1, r2 = ring_r
    # Mở rộng bán kính theo chiều rộng thực thể (để không chìm vào cạnh ngang dài)
    extra_x = max(0.0, pw / 2.0 - 65.0)
    extra_y = max(0.0, ph / 2.0 - 30.0)

    # Phân bổ số lượng phần tử vào từng cung theo độ rộng góc của cung
    arc_spans = [max(10.0, b - a) for a, b in arcs]
    total_span = sum(arc_spans)
    counts = [max(1, round(n * sp / total_span)) for sp in arc_spans]
    while sum(counts) > n:
        idx = counts.index(max(counts))
        if counts[idx] > 1:
            counts[idx] -= 1
        else:
            break
    while sum(counts) < n:
        idx = arc_spans.index(max(arc_spans))
        counts[idx] += 1

    placed = []
    cursor = 0
    for (a_deg, b_deg), cnt in zip(arcs, counts):
        chunk = attr_items[cursor : cursor + cnt]
        cursor += cnt
        if not chunk:
            continue
        span = b_deg - a_deg
        use_double = (len(chunk) >= 7) or (len(chunk) >= 5 and span < 155)
        for i, item in enumerate(chunk):
            if len(chunk) == 1:
                deg = (a_deg + b_deg) / 2.0
            else:
                deg = a_deg + span * (i / (len(chunk) - 1))
            rad = math.radians(deg)
            ring_idx = (i % 2) if use_double else 0
            base_r = r1 if ring_idx == 0 else r2
            rx, ry = compute_attr_oval_size(item["name"], item.get("pk", False), item.get("composite", False))
            # Bán kính theo hướng góc tính đến chiều rộng oval để chữ dài ở ngang không chạm hộp
            dist_x = base_r + extra_x + abs(math.cos(rad)) * (rx * 0.42)
            dist_y = base_r + extra_y + abs(math.sin(rad)) * (ry * 0.65)
            ax = px + math.cos(rad) * dist_x
            ay = py + math.sin(rad) * dist_y
            placed.append({
                "id": f"ATTR_{parent_id}_{item['name']}",
                "parent": parent_id,
                "parent_kind": parent_kind,
                "name": item["name"],
                "pk": item.get("pk", False),
                "composite": item.get("composite", False),
                "group": item.get("group", "tai_khoan"),
                "x": ax,
                "y": ay,
                "ax0": ax,
                "ay0": ay,
                "rx": rx,
                "ry": ry,
            })
    return placed


def build_page_scene(page_cfg: dict[str, Any]) -> dict[str, Any]:
    show_attrs = page_cfg["show_attrs"]
    ent_nodes: dict[str, dict[str, Any]] = {}
    rel_nodes: dict[str, dict[str, Any]] = {}
    attr_nodes: list[dict[str, Any]] = []
    comp_nodes: dict[str, dict[str, Any]] = {}

    # 1. Khởi tạo các Thực thể
    for ename, cfg in page_cfg["entities"].items():
        edata = ENTITIES[ename]
        tw, _ = measure_text(ename, 15.0, bold=True)
        w = cfg.get("w", max(148.0, tw + 38.0))
        h = cfg.get("h", 66.0)
        ent_nodes[ename] = {
            "id": ename,
            "label": ename,
            "table": edata["table"],
            "group": edata["group"],
            "weak": edata.get("weak", False),
            "brief": cfg.get("brief", False),
            "x": float(cfg["x"]),
            "y": float(cfg["y"]),
            "w": float(w),
            "h": float(h),
            "xor_note": edata.get("xor_note"),
            "morph_note": edata.get("morph_note"),
        }

    # 2. Khởi tạo các Hình thoi mối kết hợp
    for rid, rcfg in page_cfg["rels"].items():
        rdata = REL_BY_ID[rid]
        label = rdata["label"]
        is_assoc = rdata.get("assoc", False)
        tw, th = measure_text(label, 12.8 if not is_assoc else 13.0, bold=is_assoc)
        # Hình thoi cần dư ngang để chữ nằm gọn trong vùng giữa của thoi
        w = rcfg.get("w", max(112.0 if not is_assoc else 156.0, tw * 1.48 + 40.0))
        h = rcfg.get("h", max(62.0 if not is_assoc else 76.0, th * 1.85 + 26.0))
        # Xác định group theo thực thể con (b) hoặc thực thể a
        grp = ENTITIES[rdata["b"]]["group"] if rdata["b"] in ENTITIES else "du_an"
        rel_nodes[rid] = {
            "id": rid,
            "label": label,
            "assoc": is_assoc,
            "table": rdata.get("table"),
            "a": rdata["a"],
            "b": rdata["b"],
            "card_a": rdata["card_a"],
            "card_b": rdata["card_b"],
            "role_a": rdata.get("role_a"),
            "role_b": rdata.get("role_b"),
            "fk": rdata.get("fk", ""),
            "group": grp,
            "x": float(rcfg["x"]),
            "y": float(rcfg["y"]),
            "w": float(w),
            "h": float(h),
            "self_dir": rcfg.get("self_dir"),
            "via_a": rcfg.get("via_a", []),
            "via_b": rcfg.get("via_b", []),
        }

    # 3. Sinh hình bầu dục thuộc tính (nếu show_attrs)
    if show_attrs:
        for ename, cfg in page_cfg["entities"].items():
            enode = ent_nodes[ename]
            edata = ENTITIES[ename]
            is_brief = cfg.get("brief", False)
            items = [{"name": pk, "pk": True, "group": edata["group"]} for pk in edata["pk"]]
            if is_brief:
                for a in edata.get("brief_attrs", edata["attrs"][:3]):
                    items.append({"name": a, "pk": False, "group": edata["group"]})
            else:
                for a in edata["attrs"]:
                    items.append({"name": a, "pk": False, "group": edata["group"]})
            arcs = cfg.get("attr_arcs", [(0, 340)])
            ring_r = cfg.get("ring_r", (165, 235))
            attr_nodes.extend(
                place_attrs_on_arcs(ename, enode["x"], enode["y"], enode["w"], enode["h"], items, arcs, ring_r, "entity")
            )

            # Thuộc tính phức hợp (Composite attributes cho USER khi không ở chế độ brief)
            if not is_brief and "composites" in cfg and "composites" in edata:
                comp_cfg_map = cfg["composites"]
                for comp in edata["composites"]:
                    cname = comp["name"]
                    if cname not in comp_cfg_map:
                        continue
                    cc = comp_cfg_map[cname]
                    crx, cry = compute_attr_oval_size(cname, is_comp=True)
                    cid = f"COMP_{ename}_{cname}"
                    cnode = {
                        "id": cid,
                        "parent": ename,
                        "parent_kind": "entity",
                        "name": cname,
                        "pk": False,
                        "composite": True,
                        "group": edata["group"],
                        "x": float(cc["x"]),
                        "y": float(cc["y"]),
                        "ax0": float(cc["x"]),
                        "ay0": float(cc["y"]),
                        "rx": crx,
                        "ry": cry,
                        "fixed_comp": True,
                    }
                    comp_nodes[cid] = cnode
                    attr_nodes.append(cnode)
                    child_items = [{"name": ch, "pk": False, "group": edata["group"]} for ch in comp["children"]]
                    attr_nodes.extend(
                        place_attrs_on_arcs(
                            cid, cnode["x"], cnode["y"], crx * 2, cry * 2,
                            child_items, [cc["arc"]], cc["r"], "composite",
                        )
                    )

        # Thuộc tính của các mối kết hợp (PROJECT_MEMBER, PROJECT_RATE, COLLABORATOR, TIMER, Giao việc)
        for rid, rcfg in page_cfg["rels"].items():
            rdata = REL_BY_ID[rid]
            rattrs = rdata.get("attrs", [])
            if not rattrs:
                continue
            rnode = rel_nodes[rid]
            items = [{"name": a, "pk": False, "group": rnode["group"]} for a in rattrs]
            arcs = rcfg.get("attr_arcs", [(210, 330)])
            ring_r = rcfg.get("ring_r", (115, 165))
            attr_nodes.extend(
                place_attrs_on_arcs(rid, rnode["x"], rnode["y"], rnode["w"], rnode["h"], items, arcs, ring_r, "rel")
            )

    # 4. Iterative Collision Relaxation cho thuộc tính (đẩy sạch chồng đè giữa bầu dục với nhau và với hộp/hình thoi)
    fixed_boxes: list[tuple[str, tuple[float, float, float, float]]] = []
    for e in ent_nodes.values():
        fixed_boxes.append((e["id"], (e["x"] - e["w"] / 2, e["y"] - e["h"] / 2, e["x"] + e["w"] / 2, e["y"] + e["h"] / 2)))
    for r in rel_nodes.values():
        fixed_boxes.append((r["id"], (r["x"] - r["w"] / 2, r["y"] - r["h"] / 2, r["x"] + r["w"] / 2, r["y"] + r["h"] / 2)))

    if attr_nodes:
        for iteration in range(95):
            step = 0.55 if iteration < 60 else 0.35
            forces = [[0.0, 0.0] for _ in attr_nodes]
            # (a) Bầu dục ↔ Bầu dục
            for i in range(len(attr_nodes)):
                a = attr_nodes[i]
                ba = (a["x"] - a["rx"], a["y"] - a["ry"], a["x"] + a["rx"], a["y"] + a["ry"])
                for j in range(i + 1, len(attr_nodes)):
                    b = attr_nodes[j]
                    bb = (b["x"] - b["rx"], b["y"] - b["ry"], b["x"] + b["rx"], b["y"] + b["ry"])
                    ox, oy = aabb_overlap(ba, bb, pad=5.0)
                    if ox > 0 and oy > 0:
                        dx = a["x"] - b["x"]
                        dy = a["y"] - b["y"]
                        if abs(dx) < 1e-3 and abs(dy) < 1e-3:
                            dx, dy = 1.0, 0.5
                        # Đẩy theo hướng cần dịch ít nhất (ưu tiên đẩy tách gọn)
                        if ox < oy * 1.15:
                            push = (ox * 0.55) * (1.0 if dx >= 0 else -1.0)
                            if not a.get("fixed_comp"):
                                forces[i][0] += push
                            if not b.get("fixed_comp"):
                                forces[j][0] -= push
                        else:
                            push = (oy * 0.55) * (1.0 if dy >= 0 else -1.0)
                            if not a.get("fixed_comp"):
                                forces[i][1] += push
                            if not b.get("fixed_comp"):
                                forces[j][1] -= push

            # (b) Bầu dục ↔ Thực thể / Hình thoi
            for i, a in enumerate(attr_nodes):
                if a.get("fixed_comp"):
                    continue
                ba = (a["x"] - a["rx"], a["y"] - a["ry"], a["x"] + a["rx"], a["y"] + a["ry"])
                for fid, fb in fixed_boxes:
                    pad = 12.0 if fid == a["parent"] else 14.0
                    ox, oy = aabb_overlap(ba, fb, pad=pad)
                    if ox > 0 and oy > 0:
                        fcx = (fb[0] + fb[2]) / 2.0
                        fcy = (fb[1] + fb[3]) / 2.0
                        dx = a["x"] - fcx
                        dy = a["y"] - fcy
                        if ox < oy:
                            forces[i][0] += (ox + 3.0) * (1.0 if dx >= 0 else -1.0)
                        else:
                            forces[i][1] += (oy + 3.0) * (1.0 if dy >= 0 else -1.0)

            # (c) Lực kéo nhẹ giữ gần vị trí gốc quanh thực thể mẹ
            for i, a in enumerate(attr_nodes):
                if a.get("fixed_comp"):
                    continue
                if iteration < 55:
                    forces[i][0] += (a["ax0"] - a["x"]) * 0.04
                    forces[i][1] += (a["ay0"] - a["y"]) * 0.04
                a["x"] += max(-45.0, min(45.0, forces[i][0] * step))
                a["y"] += max(-45.0, min(45.0, forces[i][1] * step))

    # 5. Tính toán đường nối Quan hệ (Entity <-> Diamond) với Port Distribution sạch sẽ
    # Gom các đầu nối chạm vào từng cạnh (N, S, E, W) của mỗi Thực thể để chia cổng không đâm chùm
    port_requests: dict[tuple[str, str], list[dict[str, Any]]] = {}

    def pick_side(en: dict[str, Any], tx: float, ty: float) -> str:
        dx = (tx - en["x"]) / max(en["w"], 1.0)
        dy = (ty - en["y"]) / max(en["h"], 1.0)
        if abs(dx) >= abs(dy):
            return "E" if dx >= 0 else "W"
        return "S" if dy >= 0 else "N"

    rel_edges: list[dict[str, Any]] = []

    for rid, rn in rel_nodes.items():
        ea = ent_nodes[rn["a"]]
        eb = ent_nodes[rn["b"]]
        if rn["a"] == rn["b"]:
            # Quan hệ đệ quy (Self-relationship): 2 nhánh đi từ 2 phía của hình thoi vào 2 điểm trên cạnh thực thể
            sd = rn.get("self_dir") or "tr"
            if sd == "tr":
                p_a = (ea["x"] + ea["w"] * 0.25, ea["y"] - ea["h"] / 2.0)
                d_a = (rn["x"] - rn["w"] / 2.0, rn["y"])
                pts_a = [p_a, (p_a[0], rn["y"]), d_a]
                p_b = (ea["x"] + ea["w"] / 2.0, ea["y"] - ea["h"] * 0.15)
                d_b = (rn["x"], rn["y"] + rn["h"] / 2.0)
                pts_b = [p_b, (rn["x"], p_b[1]), d_b]
            elif sd == "tl":
                p_a = (ea["x"] - ea["w"] * 0.25, ea["y"] - ea["h"] / 2.0)
                d_a = (rn["x"] + rn["w"] / 2.0, rn["y"])
                pts_a = [p_a, (p_a[0], rn["y"]), d_a]
                p_b = (ea["x"] - ea["w"] / 2.0, ea["y"] - ea["h"] * 0.15)
                d_b = (rn["x"], rn["y"] + rn["h"] / 2.0)
                pts_b = [p_b, (rn["x"], p_b[1]), d_b]
            elif sd == "br":
                p_a = (ea["x"] + ea["w"] / 2.0, ea["y"] + ea["h"] * 0.15)
                d_a = (rn["x"], rn["y"] - rn["h"] / 2.0)
                pts_a = [p_a, (rn["x"], p_a[1]), d_a]
                p_b = (ea["x"] + ea["w"] * 0.25, ea["y"] + ea["h"] / 2.0)
                d_b = (rn["x"] - rn["w"] / 2.0, rn["y"])
                pts_b = [p_b, (p_b[0], rn["y"]), d_b]
            else:  # "r"
                p_a = (ea["x"] + ea["w"] / 2.0, ea["y"] - ea["h"] * 0.24)
                d_a = (rn["x"], rn["y"] - rn["h"] / 2.0)
                pts_a = [p_a, (rn["x"], p_a[1]), d_a]
                p_b = (ea["x"] + ea["w"] / 2.0, ea["y"] + ea["h"] * 0.24)
                d_b = (rn["x"], rn["y"] + rn["h"] / 2.0)
                pts_b = [p_b, (rn["x"], p_b[1]), d_b]

            ca_txt = f"{rn['card_a']} {rn['role_a']}" if rn.get("role_a") else rn["card_a"]
            cb_txt = f"{rn['card_b']} {rn['role_b']}" if rn.get("role_b") else rn["card_b"]
            rel_edges.append({
                "rel_id": rid, "entity": rn["a"], "end": "a", "pts": pts_a,
                "card": ca_txt, "group": rn["group"], "custom": True,
            })
            rel_edges.append({
                "rel_id": rid, "entity": rn["b"], "end": "b", "pts": pts_b,
                "card": cb_txt, "group": rn["group"], "custom": True,
            })
            continue

        for end_key, en, card, via in [
            ("a", ea, rn["card_a"], rn["via_a"]),
            ("b", eb, rn["card_b"], rn["via_b"]),
        ]:
            if via:
                # Quy ước trong schema.py: via_a đi theo chiều Entity A -> Diamond;
                # via_b đi theo chiều Diamond -> Entity B, nên cần đảo ngược để pts luôn bắt đầu từ Entity -> Diamond.
                ordered_via = list(via) if end_key == "a" else list(reversed(via))
                first_t = ordered_via[0]
                last_s = ordered_via[-1]
                p_ent = rect_border_point(en["x"], en["y"], en["w"], en["h"], first_t[0], first_t[1])
                p_dia = diamond_border_point(rn["x"], rn["y"], rn["w"], rn["h"], last_s[0], last_s[1])
                pts = [p_ent] + [(float(vx), float(vy)) for vx, vy in ordered_via] + [p_dia]
                rel_edges.append({
                    "rel_id": rid, "entity": en["id"], "end": end_key, "pts": pts,
                    "card": card, "group": rn["group"], "custom": True,
                })
            else:
                side = pick_side(en, rn["x"], rn["y"])
                rec = {
                    "rel_id": rid, "entity": en["id"], "end": end_key, "side": side,
                    "target_x": rn["x"], "target_y": rn["y"], "card": card, "group": rn["group"],
                    "custom": False,
                }
                port_requests.setdefault((en["id"], side), []).append(rec)
                rel_edges.append(rec)

    # Phân bổ vị trí cổng đều trên mỗi cạnh thực thể theo thứ tự vị trí đích để không cắt chéo
    for (ename, side), reqs in port_requests.items():
        en = ent_nodes[ename]
        if side in ("N", "S"):
            reqs.sort(key=lambda r: r["target_x"])
            usable = en["w"] * 0.78
            n = len(reqs)
            for idx, r in enumerate(reqs):
                u = 0.0 if n == 1 else (idx / (n - 1) - 0.5)
                px = en["x"] + u * usable
                py = en["y"] - en["h"] / 2.0 if side == "N" else en["y"] + en["h"] / 2.0
                rn = rel_nodes[r["rel_id"]]
                p_dia = diamond_border_point(rn["x"], rn["y"], rn["w"], rn["h"], px, py)
                r["pts"] = [(px, py), p_dia]
        else:
            reqs.sort(key=lambda r: r["target_y"])
            usable = en["h"] * 0.76
            n = len(reqs)
            for idx, r in enumerate(reqs):
                u = 0.0 if n == 1 else (idx / (n - 1) - 0.5)
                px = en["x"] + en["w"] / 2.0 if side == "E" else en["x"] - en["w"] / 2.0
                py = en["y"] + u * usable
                rn = rel_nodes[r["rel_id"]]
                p_dia = diamond_border_point(rn["x"], rn["y"], rn["w"], rn["h"], px, py)
                r["pts"] = [(px, py), p_dia]

    # 6. Tính tọa độ nhãn bản số (min,max) & chống đè triệt để giữa nhãn bản số với nhau và với hình/bầu dục
    for idx, edge in enumerate(rel_edges):
        base_d = 34.0 + (idx % 4) * 18.0
        cx, cy = polyline_point_at_dist(edge["pts"], base_d)
        tw, th = measure_text(edge["card"], 11.5, bold=False)
        edge["card_d"] = base_d
        edge["card_x"] = cx
        edge["card_y"] = cy
        edge["card_w"] = tw + 8.0
        edge["card_h"] = th + 4.0

    # Đẩy tránh chồng đè nhãn bản số dọc theo chính dây của nó (tránh cả nhãn khác và bầu dục thuộc tính)
    attr_boxes = [(a["x"] - a["rx"], a["y"] - a["ry"], a["x"] + a["rx"], a["y"] + a["ry"]) for a in attr_nodes]
    for _ in range(30):
        moved = False
        for i in range(len(rel_edges)):
            ei = rel_edges[i]
            bi = (ei["card_x"] - ei["card_w"] / 2, ei["card_y"] - ei["card_h"] / 2,
                  ei["card_x"] + ei["card_w"] / 2, ei["card_y"] + ei["card_h"] / 2)
            for j in range(i + 1, len(rel_edges)):
                ej = rel_edges[j]
                bj = (ej["card_x"] - ej["card_w"] / 2, ej["card_y"] - ej["card_h"] / 2,
                      ej["card_x"] + ej["card_w"] / 2, ej["card_y"] + ej["card_h"] / 2)
                ox, oy = aabb_overlap(bi, bj, pad=3.0)
                if ox > 0 and oy > 0:
                    ej["card_d"] += 22.0
                    nx, ny = polyline_point_at_dist(ej["pts"], ej["card_d"])
                    if math.hypot(nx - ej["card_x"], ny - ej["card_y"]) > 1.0:
                        ej["card_x"], ej["card_y"] = nx, ny
                        moved = True
            for ab in attr_boxes:
                ox, oy = aabb_overlap(bi, ab, pad=2.0)
                if ox > 0 and oy > 0:
                    ei["card_d"] += 22.0
                    nx, ny = polyline_point_at_dist(ei["pts"], ei["card_d"])
                    if math.hypot(nx - ei["card_x"], ny - ei["card_y"]) > 1.0:
                        ei["card_x"], ei["card_y"] = nx, ny
                        moved = True
                        break
        if not moved:
            break

    # 7. Tính khung bao (bounding box) toàn trang + chừa chỗ tiêu đề & chú giải Legend
    xs, ys = [], []
    for e in ent_nodes.values():
        xs.extend([e["x"] - e["w"] / 2, e["x"] + e["w"] / 2])
        ys.extend([e["y"] - e["h"] / 2, e["y"] + e["h"] / 2])
    for r in rel_nodes.values():
        xs.extend([r["x"] - r["w"] / 2, r["x"] + r["w"] / 2])
        ys.extend([r["y"] - r["h"] / 2, r["y"] + r["h"] / 2])
    for a in attr_nodes:
        xs.extend([a["x"] - a["rx"], a["x"] + a["rx"]])
        ys.extend([a["y"] - a["ry"], a["y"] + a["ry"]])
    for edge in rel_edges:
        for px, py in edge["pts"]:
            xs.append(px)
            ys.append(py)

    min_x = min(xs) - 90.0
    max_x = max(xs) + 90.0
    min_y = min(ys) - 145.0  # chừa header tiêu đề phía trên
    max_y = max(ys) + 155.0  # chừa thanh chú giải Legend phía dưới

    # Dời toàn bộ tọa độ để góc trên-trái bắt đầu từ (0, 0)
    dx_shift = -min_x
    dy_shift = -min_y
    width = max_x - min_x
    height = max_y - min_y

    for e in ent_nodes.values():
        e["x"] += dx_shift
        e["y"] += dy_shift
    for r in rel_nodes.values():
        r["x"] += dx_shift
        r["y"] += dy_shift
    for a in attr_nodes:
        a["x"] += dx_shift
        a["y"] += dy_shift
    for edge in rel_edges:
        edge["pts"] = [(px + dx_shift, py + dy_shift) for px, py in edge["pts"]]
        edge["card_x"] += dx_shift
        edge["card_y"] += dy_shift

    # 8. QA Audit đếm va chạm thật sau khi giải bố cục
    overlaps = {"box_box": 0, "attr_attr": 0, "attr_box": 0, "card_card": 0, "details": []}
    all_boxes = (
        [(e["id"], (e["x"] - e["w"] / 2, e["y"] - e["h"] / 2, e["x"] + e["w"] / 2, e["y"] + e["h"] / 2)) for e in ent_nodes.values()]
        + [(r["id"], (r["x"] - r["w"] / 2, r["y"] - r["h"] / 2, r["x"] + r["w"] / 2, r["y"] + r["h"] / 2)) for r in rel_nodes.values()]
    )
    for i in range(len(all_boxes)):
        for j in range(i + 1, len(all_boxes)):
            ox, oy = aabb_overlap(all_boxes[i][1], all_boxes[j][1], pad=0.0)
            if ox > 2 and oy > 2:
                overlaps["box_box"] += 1
                overlaps["details"].append(f"BOX {all_boxes[i][0]} <-> {all_boxes[j][0]} ({ox:.0f}x{oy:.0f})")
    for i in range(len(attr_nodes)):
        ai = attr_nodes[i]
        bi = (ai["x"] - ai["rx"], ai["y"] - ai["ry"], ai["x"] + ai["rx"], ai["y"] + ai["ry"])
        for j in range(i + 1, len(attr_nodes)):
            aj = attr_nodes[j]
            bj = (aj["x"] - aj["rx"], aj["y"] - aj["ry"], aj["x"] + aj["rx"], aj["y"] + aj["ry"])
            ox, oy = aabb_overlap(bi, bj, pad=-1.0)
            if ox > 2 and oy > 2:
                overlaps["attr_attr"] += 1
                if len(overlaps["details"]) < 15:
                    overlaps["details"].append(f"ATTR {ai['id']} <-> {aj['id']} ({ox:.0f}x{oy:.0f})")
        for bid, bb in all_boxes:
            ox, oy = aabb_overlap(bi, bb, pad=-1.0)
            if ox > 2 and oy > 2:
                overlaps["attr_box"] += 1
                if len(overlaps["details"]) < 15:
                    overlaps["details"].append(f"ATTR_BOX {ai['id']} <-> {bid} ({ox:.0f}x{oy:.0f})")
    for i in range(len(rel_edges)):
        ei = rel_edges[i]
        bi = (ei["card_x"] - ei["card_w"] / 2, ei["card_y"] - ei["card_h"] / 2,
              ei["card_x"] + ei["card_w"] / 2, ei["card_y"] + ei["card_h"] / 2)
        for j in range(i + 1, len(rel_edges)):
            ej = rel_edges[j]
            bj = (ej["card_x"] - ej["card_w"] / 2, ej["card_y"] - ej["card_h"] / 2,
                  ej["card_x"] + ej["card_w"] / 2, ej["card_y"] + ej["card_h"] / 2)
            ox, oy = aabb_overlap(bi, bj, pad=-1.0)
            if ox > 2 and oy > 2:
                overlaps["card_card"] += 1

    return {
        "cfg": page_cfg,
        "width": width,
        "height": height,
        "entities": ent_nodes,
        "rels": rel_nodes,
        "attrs": attr_nodes,
        "comp_map": comp_nodes,
        "rel_edges": rel_edges,
        "overlaps": overlaps,
    }


# ======================================================================================
# 3. BỘ XUẤT SVG CHUẨN PHONG CÁCH MẪU IS201
# ======================================================================================

def render_svg(scene: dict[str, Any], embed_id: str | None = None) -> str:
    cfg = scene["cfg"]
    W = scene["width"]
    H = scene["height"]
    ent_nodes = scene["entities"]
    rel_nodes = scene["rels"]
    attr_nodes = scene["attrs"]
    comp_map = scene["comp_map"]
    rel_edges = scene["rel_edges"]

    # Xây dựng CSS biến màu theo từng phân hệ (mặc định tắt = trắng đen học thuật chuẩn mẫu IS201)
    group_css = []
    for gkey, ginfo in GROUPS.items():
        group_css.append(
            f".colored .grp-{gkey} .node-shape {{ fill: {ginfo['bg']}; stroke: {ginfo['color']}; }}\n"
            f".colored .grp-{gkey} .attr-shape {{ fill: {ginfo['bg']}; stroke: {ginfo['color']}; }}\n"
            f".colored .grp-{gkey} .rel-line {{ stroke: {ginfo['color']}; }}"
        )

    svg_id_attr = f' id="{embed_id}"' if embed_id else ""
    out = [
        f'<svg xmlns="http://www.w3.org/2000/svg"{svg_id_attr} width="{W:.0f}" height="{H:.0f}" viewBox="0 0 {W:.0f} {H:.0f}" class="erd-svg">',
        "<defs>",
        "<style><![CDATA[",
        "  .erd-svg { background: #ffffff; font-family: 'Segoe UI', Arial, Helvetica, sans-serif; }",
        "  .erd-title { font-size: 22px; font-weight: 700; fill: #111111; letter-spacing: 0.3px; }",
        "  .erd-sub { font-size: 13.5px; fill: #4a5568; }",
        "  .ent-box { fill: #ffffff; stroke: #000000; stroke-width: 2; }",
        "  .ent-box-weak { fill: #ffffff; stroke: #000000; stroke-width: 2; }",
        "  .ent-box-brief { fill: #fafafa; stroke: #333333; stroke-width: 1.8; stroke-dasharray: 6 3; }",
        "  .ent-label { font-size: 15px; font-weight: 700; fill: #000000; text-anchor: middle; dominant-baseline: central; }",
        "  .ent-sub { font-size: 10.5px; fill: #555555; text-anchor: middle; dominant-baseline: central; }",
        "  .rel-shape { fill: #ffffff; stroke: #000000; stroke-width: 2; }",
        "  .rel-shape-assoc { fill: #ffffff; stroke: #000000; stroke-width: 2.2; }",
        "  .rel-label { font-size: 12.8px; font-weight: 500; fill: #000000; text-anchor: middle; dominant-baseline: central; }",
        "  .rel-label-assoc { font-size: 12.5px; font-weight: 700; fill: #000000; text-anchor: middle; dominant-baseline: central; }",
        "  .attr-oval { fill: #ffffff; stroke: #3a414a; stroke-width: 1.15; }",
        "  .attr-oval-comp { fill: #f8f9fa; stroke: #111111; stroke-width: 1.5; }",
        "  .attr-label { font-size: 12.2px; fill: #111111; text-anchor: middle; dominant-baseline: central; }",
        "  .attr-label-pk { font-size: 12.4px; font-weight: 700; fill: #000000; text-anchor: middle; dominant-baseline: central; }",
        "  .attr-label-comp { font-size: 12.4px; font-weight: 600; font-style: italic; fill: #111111; text-anchor: middle; dominant-baseline: central; }",
        "  .attr-line { stroke: #3a414a; stroke-width: 1.05; fill: none; }",
        "  .rel-line { stroke: #3a414a; stroke-width: 1.25; fill: none; stroke-linecap: round; stroke-linejoin: round; }",
        "  .card-bg { fill: #ffffff; stroke: none; }",
        "  .card-txt { font-size: 11.5px; font-weight: 600; fill: #222222; text-anchor: middle; dominant-baseline: central; }",
        "  .legend-box { fill: #ffffff; stroke: #cbd5e1; stroke-width: 1.2; }",
        "  .legend-title { font-size: 12.5px; font-weight: 700; fill: #111111; }",
        "  .legend-txt { font-size: 11.5px; fill: #334155; }",
        "  .dimmed { opacity: 0.14 !important; transition: opacity 0.16s ease; }",
        "  .highlighted { opacity: 1 !important; }",
        "  .highlighted .rel-line { stroke: #0f4c81 !important; stroke-width: 2.4 !important; }",
        "  .highlighted .ent-box, .highlighted .rel-shape { stroke: #0f4c81 !important; stroke-width: 2.8 !important; }",
        "  .hide-attrs .attr-layer { display: none; }",
        *group_css,
        "]]></style>",
        "</defs>",
        # Nền trắng tuyệt đối
        f'<rect x="0" y="0" width="{W:.0f}" height="{H:.0f}" fill="#ffffff"/>',
        # Header tiêu đề
        f'<text x="48" y="46" class="erd-title">{xml_escape(cfg["title"])}</text>',
        f'<text x="48" y="72" class="erd-sub">{xml_escape(cfg["subtitle"])}</text>',
        f'<line x1="48" y1="88" x2="{W - 48:.0f}" y2="88" stroke="#e2e8f0" stroke-width="1.2"/>',
    ]

    # --- Lớp 1: Đường nối thuộc tính ---
    out.append('<g class="attr-layer attr-lines">')
    for a in attr_nodes:
        pid = a["parent"]
        pkind = a["parent_kind"]
        if pkind == "entity":
            p = ent_nodes[pid]
            x1, y1 = rect_border_point(p["x"], p["y"], p["w"], p["h"], a["x"], a["y"])
        elif pkind == "rel":
            p = rel_nodes[pid]
            x1, y1 = diamond_border_point(p["x"], p["y"], p["w"], p["h"], a["x"], a["y"])
        else:
            p = comp_map[pid]
            x1, y1 = ellipse_border_point(p["x"], p["y"], p["rx"], p["ry"], a["x"], a["y"])
        x2, y2 = ellipse_border_point(a["x"], a["y"], a["rx"], a["ry"], x1, y1)
        owner = pid if pkind != "composite" else comp_map[pid]["parent"]
        out.append(
            f'  <line x1="{x1:.1f}" y1="{y1:.1f}" x2="{x2:.1f}" y2="{y2:.1f}" '
            f'class="attr-line hoverable" data-owner="{xml_escape(owner)}" data-parent="{xml_escape(pid)}"/>'
        )
    out.append("</g>")

    # --- Lớp 2: Đường nối mối kết hợp ---
    out.append('<g class="rel-edges">')
    for edge in rel_edges:
        path_d = rounded_polyline_path(edge["pts"], radius=10.0)
        rid = edge["rel_id"]
        ename = edge["entity"]
        grp = edge["group"]
        out.append(
            f'  <g class="hoverable grp-{grp}" data-rel="{xml_escape(rid)}" data-entity="{xml_escape(ename)}">'
        )
        out.append(f'    <path d="{path_d}" class="rel-line"/>')
        out.append("  </g>")
    out.append("</g>")

    # --- Lớp 3: Hình bầu dục thuộc tính ---
    out.append('<g class="attr-layer attr-nodes">')
    for a in attr_nodes:
        pid = a["parent"]
        pkind = a["parent_kind"]
        owner = pid if pkind != "composite" else comp_map[pid]["parent"]
        is_pk = a["pk"]
        is_comp = a["composite"]
        oval_cls = "attr-shape attr-oval-comp" if is_comp else "attr-shape attr-oval"
        txt_cls = "attr-label-pk" if is_pk else ("attr-label-comp" if is_comp else "attr-label")
        out.append(
            f'  <g class="hoverable attr-node grp-{a["group"]}" data-id="{xml_escape(a["id"])}" '
            f'data-owner="{xml_escape(owner)}" data-name="{xml_escape(a["name"].lower())}">'
        )
        out.append(f'    <ellipse cx="{a["x"]:.1f}" cy="{a["y"]:.1f}" rx="{a["rx"]:.1f}" ry="{a["ry"]:.1f}" class="{oval_cls}"/>')
        if is_comp:
            out.append(f'    <ellipse cx="{a["x"]:.1f}" cy="{a["y"]:.1f}" rx="{a["rx"] - 3.2:.1f}" ry="{a["ry"] - 3.0:.1f}" fill="none" stroke="#666666" stroke-width="0.7" stroke-dasharray="3 2"/>')
        out.append(f'    <text x="{a["x"]:.1f}" y="{a["y"]:.1f}" class="{txt_cls}">{xml_escape(a["name"])}</text>')
        if is_pk:
            tw, _ = measure_text(a["name"], 12.4, bold=True)
            ux1, ux2 = a["x"] - tw / 2.0, a["x"] + tw / 2.0
            uy = a["y"] + 8.0
            out.append(f'    <line x1="{ux1:.1f}" y1="{uy:.1f}" x2="{ux2:.1f}" y2="{uy:.1f}" stroke="#000000" stroke-width="1.4"/>')
        out.append("  </g>")
    out.append("</g>")

    # --- Lớp 4: Hình thoi mối kết hợp ---
    out.append('<g class="rel-nodes">')
    for rid, rn in rel_nodes.items():
        d_path = rounded_diamond_path(rn["x"], rn["y"], rn["w"], rn["h"], corner=7.0)
        is_assoc = rn["assoc"]
        cls = "node-shape rel-shape-assoc" if is_assoc else "node-shape rel-shape"
        tcls = "rel-label-assoc" if is_assoc else "rel-label"
        out.append(
            f'  <g class="hoverable rel-node grp-{rn["group"]}" data-rel="{xml_escape(rid)}" '
            f'data-a="{xml_escape(rn["a"])}" data-b="{xml_escape(rn["b"])}" '
            f'data-name="{xml_escape(rn["label"].lower())}">'
        )
        out.append(f'    <title>{xml_escape(rn["label"])} [{xml_escape(rn["fk"])}]</title>')
        out.append(f'    <path d="{d_path}" class="{cls}"/>')
        if is_assoc:
            inner = rounded_diamond_path(rn["x"], rn["y"], rn["w"] - 10.0, rn["h"] - 8.0, corner=5.0)
            out.append(f'    <path d="{inner}" fill="none" stroke="#555555" stroke-width="0.9"/>')
        lines = rn["label"].split("\n")
        if len(lines) == 1:
            out.append(f'    <text x="{rn["x"]:.1f}" y="{rn["y"]:.1f}" class="{tcls}">{xml_escape(lines[0])}</text>')
        else:
            lh = 15.0
            start_y = rn["y"] - (len(lines) - 1) * lh / 2.0
            for idx, ln in enumerate(lines):
                out.append(f'    <text x="{rn["x"]:.1f}" y="{start_y + idx * lh:.1f}" class="{tcls}">{xml_escape(ln)}</text>')
        out.append("  </g>")
    out.append("</g>")

    # --- Lớp 5: Hình chữ nhật Thực thể ---
    out.append('<g class="ent-nodes">')
    for ename, en in ent_nodes.items():
        x0, y0 = en["x"] - en["w"] / 2.0, en["y"] - en["h"] / 2.0
        box_cls = "node-shape ent-box-brief" if en["brief"] else ("node-shape ent-box-weak" if en["weak"] else "node-shape ent-box")
        out.append(
            f'  <g class="hoverable ent-node grp-{en["group"]}" data-entity="{xml_escape(ename)}" '
            f'data-name="{xml_escape(ename.lower())} {xml_escape(en["table"].lower())}">'
        )
        out.append(f'    <title>{xml_escape(ename)} (bảng MySQL: {xml_escape(en["table"])})</title>')
        out.append(f'    <rect x="{x0:.1f}" y="{y0:.1f}" width="{en["w"]:.1f}" height="{en["h"]:.1f}" rx="6" ry="6" class="{box_cls}"/>')
        if en["weak"]:
            out.append(
                f'    <rect x="{x0 + 4.5:.1f}" y="{y0 + 4.5:.1f}" width="{en["w"] - 9.0:.1f}" height="{en["h"] - 9.0:.1f}" '
                f'rx="4" ry="4" fill="none" stroke="#000000" stroke-width="1.1"/>'
            )
        if en["brief"]:
            out.append(f'    <text x="{en["x"]:.1f}" y="{en["y"] - 9:.1f}" class="ent-label">{xml_escape(ename)}</text>')
            out.append(f'    <text x="{en["x"]:.1f}" y="{en["y"] + 13:.1f}" class="ent-sub">(tham chiếu — xem đầy đủ ở Full)</text>')
        else:
            out.append(f'    <text x="{en["x"]:.1f}" y="{en["y"]:.1f}" class="ent-label">{xml_escape(ename)}</text>')
        out.append("  </g>")
    out.append("</g>")

    # --- Lớp 5b: Nhãn bản số (min,max) vẽ trên đường nối & bầu dục để luôn đọc rõ 100% ---
    out.append('<g class="card-labels">')
    for edge in rel_edges:
        rid = edge["rel_id"]
        ename = edge["entity"]
        grp = edge["group"]
        cx, cy = edge["card_x"], edge["card_y"]
        cw, ch = edge["card_w"], edge["card_h"]
        out.append(
            f'  <g class="hoverable grp-{grp}" data-rel="{xml_escape(rid)}" data-entity="{xml_escape(ename)}">'
        )
        out.append(f'    <rect x="{cx - cw / 2:.1f}" y="{cy - ch / 2:.1f}" width="{cw:.1f}" height="{ch:.1f}" rx="3" class="card-bg"/>')
        out.append(f'    <text x="{cx:.1f}" y="{cy:.1f}" class="card-txt">{xml_escape(edge["card"])}</text>')
        out.append("  </g>")
    out.append("</g>")

    # --- Lớp 6: Thanh Chú giải ký hiệu (Legend) ở góc dưới ---
    ly = H - 116.0
    lw = min(W - 96.0, 1520.0)
    out.append(f'<g class="legend" transform="translate(48, {ly:.1f})">')
    out.append(f'  <rect x="0" y="0" width="{lw:.0f}" height="82" rx="8" class="legend-box"/>')
    out.append('  <text x="18" y="22" class="legend-title">CHÚ GIẢI KÝ HIỆU (CHUẨN CHEN / MERISE UIT)</text>')
    # Mẫu ký hiệu hàng dưới
    out.append('  <rect x="18" y="38" width="68" height="28" rx="4" fill="#fff" stroke="#000" stroke-width="1.8"/>')
    out.append('  <text x="52" y="52" font-size="10.5" font-weight="700" text-anchor="middle" dominant-baseline="central">THỰC THỂ</text>')
    out.append('  <text x="96" y="56" class="legend-txt">Thực thể mạnh (viền đôi: thực thể yếu 1-1; viền đứt: thực thể tham chiếu)</text>')

    out.append('  <path d="M 520 35 L 552 52 L 520 69 L 488 52 Z" fill="#fff" stroke="#000" stroke-width="1.8"/>')
    out.append('  <text x="520" y="52" font-size="9.5" text-anchor="middle" dominant-baseline="central">QH</text>')
    out.append('  <text x="562" y="56" class="legend-txt">Mối kết hợp (viền đôi: bảng N-N/1-N có thuộc tính)</text>')

    out.append('  <ellipse cx="888" cy="52" rx="34" ry="13" fill="#fff" stroke="#3a414a" stroke-width="1.1"/>')
    out.append('  <text x="888" y="52" font-size="10.5" font-weight="700" text-anchor="middle" dominant-baseline="central">id</text>')
    out.append('  <line x1="881" y1="58" x2="895" y2="58" stroke="#000" stroke-width="1.2"/>')
    out.append('  <text x="932" y="56" class="legend-txt">Khóa chính (gạch chân) · Bầu dục viền kép: thuộc tính phức hợp</text>')

    # Dòng ghi chú Merise & Morph/XOR
    out.append(
        '  <text x="415" y="22" class="legend-txt">'
        'Bản số Merise (min,max) đặt cạnh thực thể tham gia · '
        'XOR: FIELD/VIEW/PAGE thuộc đúng 1 trong USER|PROJECT; COMMENT gắn đúng 1 trong TASK|MESSAGE|PAGE · '
        'Morph (không FK): ATTACHMENT, MENTION_LOG, AUDIT_LOG'
        '</text>'
    )
    out.append("</g>")
    out.append("</svg>")
    return "\n".join(out)


# ======================================================================================
# 4. BỘ XUẤT FILE .DRAWIO (MULTI-PAGE 6 TAB CHỈNH TAY KÉO THẢ)
# ======================================================================================

def build_drawio_xml(scenes: list[dict[str, Any]]) -> str:
    diagrams = []
    for scene in scenes:
        cfg = scene["cfg"]
        W = int(math.ceil(scene["width"]))
        H = int(math.ceil(scene["height"]))
        cells = [
            '        <mxCell id="0"/>',
            '        <mxCell id="1" parent="0"/>',
        ]
        cid_counter = 2
        node_cell_id: dict[str, str] = {}

        def next_id() -> str:
            nonlocal cid_counter
            val = f"c{cid_counter}"
            cid_counter += 1
            return val

        # Tiêu đề trang
        tid = next_id()
        cells.append(
            f'        <mxCell id="{tid}" value="{xml_escape(cfg["title"])}" '
            f'style="text;html=1;align=left;verticalAlign=middle;fontSize=20;fontStyle=1;fontColor=#111111;" '
            f'vertex="1" parent="1"><mxGeometry x="48" y="22" width="{min(W - 96, 1600)}" height="36" as="geometry"/></mxCell>'
        )

        # Thực thể
        for ename, en in scene["entities"].items():
            cid = next_id()
            node_cell_id[f"E:{ename}"] = cid
            x0, y0 = en["x"] - en["w"] / 2.0, en["y"] - en["h"] / 2.0
            extra = "dashed=1;fillColor=#fafafa;strokeColor=#333333;" if en["brief"] else (
                "shape=ext;double=1;fillColor=#ffffff;strokeColor=#000000;" if en["weak"] else "fillColor=#ffffff;strokeColor=#000000;"
            )
            val = f"<b>{xml_escape(ename)}</b>" + ("<br/><font style='font-size:10px' color='#555555'>(tham chiếu)</font>" if en["brief"] else "")
            cells.append(
                f'        <mxCell id="{cid}" value="{xml_escape(val)}" '
                f'style="rounded=1;arcSize=10;whiteSpace=wrap;html=1;{extra}strokeWidth=2;fontSize=15;fontFamily=Arial;" '
                f'vertex="1" parent="1"><mxGeometry x="{x0:.1f}" y="{y0:.1f}" width="{en["w"]:.1f}" height="{en["h"]:.1f}" as="geometry"/></mxCell>'
            )

        # Hình thoi mối kết hợp
        for rid, rn in scene["rels"].items():
            cid = next_id()
            node_cell_id[f"R:{rid}"] = cid
            x0, y0 = rn["x"] - rn["w"] / 2.0, rn["y"] - rn["h"] / 2.0
            lbl = xml_escape(rn["label"]).replace("\n", "<br/>")
            if rn["assoc"]:
                lbl = f"<b>{lbl}</b>"
            style = "rhombus;whiteSpace=wrap;html=1;fillColor=#ffffff;strokeColor=#000000;strokeWidth=2;fontSize=12;fontFamily=Arial;"
            if rn["assoc"]:
                style = "shape=rhombus;double=1;perimeter=rhombusPerimeter;whiteSpace=wrap;html=1;fillColor=#ffffff;strokeColor=#000000;strokeWidth=2;fontSize=12;fontFamily=Arial;"
            cells.append(
                f'        <mxCell id="{cid}" value="{xml_escape(lbl)}" style="{style}" '
                f'vertex="1" parent="1"><mxGeometry x="{x0:.1f}" y="{y0:.1f}" width="{rn["w"]:.1f}" height="{rn["h"]:.1f}" as="geometry"/></mxCell>'
            )

        # Thuộc tính bầu dục
        for a in scene["attrs"]:
            cid = next_id()
            node_cell_id[f"A:{a['id']}"] = cid
            x0, y0 = a["x"] - a["rx"], a["y"] - a["ry"]
            w, h = a["rx"] * 2.0, a["ry"] * 2.0
            if a["pk"]:
                val = f"<u><b>{xml_escape(a['name'])}</b></u>"
                style = "ellipse;whiteSpace=wrap;html=1;fillColor=#ffffff;strokeColor=#3a414a;strokeWidth=1.2;fontSize=12;fontFamily=Arial;"
            elif a["composite"]:
                val = f"<i><b>{xml_escape(a['name'])}</b></i>"
                style = "ellipse;double=1;whiteSpace=wrap;html=1;fillColor=#f8f9fa;strokeColor=#111111;strokeWidth=1.4;fontSize=12;fontFamily=Arial;"
            else:
                val = xml_escape(a["name"])
                style = "ellipse;whiteSpace=wrap;html=1;fillColor=#ffffff;strokeColor=#3a414a;strokeWidth=1.1;fontSize=12;fontFamily=Arial;"
            cells.append(
                f'        <mxCell id="{cid}" value="{xml_escape(val)}" style="{style}" '
                f'vertex="1" parent="1"><mxGeometry x="{x0:.1f}" y="{y0:.1f}" width="{w:.1f}" height="{h:.1f}" as="geometry"/></mxCell>'
            )

        # Đường nối thuộc tính
        for a in scene["attrs"]:
            eid = next_id()
            pkind = a["parent_kind"]
            if pkind == "entity":
                src = node_cell_id[f"E:{a['parent']}"]
            elif pkind == "rel":
                src = node_cell_id[f"R:{a['parent']}"]
            else:
                src = node_cell_id[f"A:{a['parent']}"]
            tgt = node_cell_id[f"A:{a['id']}"]
            cells.append(
                f'        <mxCell id="{eid}" value="" '
                f'style="endArrow=none;html=1;strokeColor=#3a414a;strokeWidth=1;" '
                f'edge="1" parent="1" source="{src}" target="{tgt}"><mxGeometry relative="1" as="geometry"/></mxCell>'
            )

        # Đường nối quan hệ + nhãn bản số (min,max)
        for edge in scene["rel_edges"]:
            eid = next_id()
            src = node_cell_id[f"E:{edge['entity']}"]
            tgt = node_cell_id[f"R:{edge['rel_id']}"]
            mid_pts = edge["pts"][1:-1]
            pts_xml = ""
            if mid_pts:
                pt_tags = "".join(f'<mxPoint x="{px:.1f}" y="{py:.1f}"/>' for px, py in mid_pts)
                pts_xml = f'<Array as="points">{pt_tags}</Array>'
            cells.append(
                f'        <mxCell id="{eid}" value="{xml_escape(edge["card"])}" '
                f'style="endArrow=none;html=1;rounded=1;strokeColor=#3a414a;strokeWidth=1.3;fontSize=11;fontStyle=1;labelBackgroundColor=#ffffff;" '
                f'edge="1" parent="1" source="{src}" target="{tgt}">'
                f'<mxGeometry x="-0.55" relative="1" as="geometry">{pts_xml}<mxPoint as="offset"/></mxGeometry></mxCell>'
            )

        diag_id = xml_escape(cfg["key"])
        diag_name = xml_escape(cfg["tab"])
        diagrams.append(
            f'  <diagram id="{diag_id}" name="{diag_name}">\n'
            f'    <mxGraphModel dx="1422" dy="762" grid="1" gridSize="10" guides="1" tooltips="1" connect="1" arrows="1" '
            f'fold="1" page="1" pageScale="1" pageWidth="{W}" pageHeight="{H}" math="0" shadow="0" background="#ffffff">\n'
            f'      <root>\n'
            + "\n".join(cells)
            + "\n      </root>\n    </mxGraphModel>\n  </diagram>"
        )

    return (
        '<?xml version="1.0" encoding="UTF-8"?>\n'
        '<mxfile host="app.diagrams.net" modified="2026-12-03T00:50:00.000Z" agent="Kairo ERD Generator" version="24.7.0">\n'
        + "\n".join(diagrams)
        + "\n</mxfile>\n"
    )


# ======================================================================================
# 5. BỘ XUẤT TRANG HTML TƯƠNG TÁC (ZOOM/PAN, TÌM KIẾM, HOVER HIGHLIGHT, TÔ MÀU, EXPORT)
# ======================================================================================

def build_interactive_html(scenes: list[dict[str, Any]], svgs: dict[str, str]) -> str:
    tabs_html = []
    panels_html = []
    meta_list = []
    for idx, scene in enumerate(scenes):
        cfg = scene["cfg"]
        key = cfg["key"]
        active = " active" if idx == 0 else ""
        tabs_html.append(
            f'<button class="tab-btn{active}" data-tab="{html.escape(key)}">{html.escape(cfg["tab"])}</button>'
        )
        panels_html.append(
            f'<div class="svg-panel{active}" id="panel-{html.escape(key)}" data-key="{html.escape(key)}">'
            f'{svgs[key]}'
            f'</div>'
        )
        meta_list.append({
            "key": key,
            "filename": cfg["filename"],
            "width": round(scene["width"]),
            "height": round(scene["height"]),
            "entities": len(scene["entities"]),
            "rels": len(scene["rels"]),
            "attrs": len(scene["attrs"]),
        })

    legend_dots = "".join(
        f'<span class="grp-chip"><i style="background:{g["color"]}"></i>{html.escape(g["label"])}</span>'
        for g in GROUPS.values()
    )

    return f"""<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>ERD Hệ thống Kairo — Chuẩn Chen / Merise (UIT)</title>
<style>
  * {{ box-sizing: border-box; margin: 0; padding: 0; }}
  body {{ font-family: 'Segoe UI', system-ui, -apple-system, sans-serif; background: #f1f5f9; color: #0f172a; overflow: hidden; height: 100vh; display: flex; flex-direction: column; }}
  .topbar {{ background: #ffffff; border-bottom: 1px solid #e2e8f0; padding: 8px 14px; display: flex; flex-wrap: wrap; align-items: center; gap: 10px; z-index: 20; box-shadow: 0 1px 3px rgba(0,0,0,.04); }}
  .brand {{ font-weight: 700; font-size: 14px; color: #0f172a; white-space: nowrap; padding-right: 6px; border-right: 1px solid #e2e8f0; }}
  .tabs {{ display: flex; gap: 4px; flex-wrap: wrap; }}
  .tab-btn {{ border: 1px solid #cbd5e1; background: #fff; color: #334155; padding: 5px 10px; border-radius: 6px; font-size: 12.5px; cursor: pointer; font-weight: 500; transition: all .15s; }}
  .tab-btn:hover {{ background: #f8fafc; border-color: #94a3b8; }}
  .tab-btn.active {{ background: #0f172a; color: #fff; border-color: #0f172a; }}
  .spacer {{ flex: 1; }}
  .tools {{ display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }}
  .search-box {{ border: 1px solid #cbd5e1; border-radius: 6px; padding: 5px 9px; font-size: 12.5px; width: 185px; outline: none; }}
  .search-box:focus {{ border-color: #2563eb; box-shadow: 0 0 0 2px rgba(37,99,235,.15); }}
  .tool-btn {{ border: 1px solid #cbd5e1; background: #fff; color: #1e293b; padding: 5px 9px; border-radius: 6px; font-size: 12px; cursor: pointer; font-weight: 500; }}
  .tool-btn:hover {{ background: #f8fafc; }}
  .tool-btn.on {{ background: #eff6ff; color: #1d4ed8; border-color: #60a5fa; }}
  .tool-btn.primary {{ background: #2563eb; color: #fff; border-color: #2563eb; }}
  .tool-btn.primary:hover {{ background: #1d4ed8; }}
  .subbar {{ background: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 5px 14px; font-size: 12px; color: #475569; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }}
  .grp-legend {{ display: none; gap: 10px; flex-wrap: wrap; align-items: center; }}
  .grp-legend.show {{ display: flex; }}
  .grp-chip {{ display: inline-flex; align-items: center; gap: 5px; font-size: 11.5px; }}
  .grp-chip i {{ display: inline-block; width: 10px; height: 10px; border-radius: 2px; }}
  .viewport {{ flex: 1; position: relative; overflow: hidden; cursor: grab; background: #e2e8f0; background-image: radial-gradient(#cbd5e1 1px, transparent 1px); background-size: 20px 20px; }}
  .viewport.grabbing {{ cursor: grabbing; }}
  .stage {{ position: absolute; top: 0; left: 0; transform-origin: 0 0; }}
  .svg-panel {{ display: none; box-shadow: 0 10px 30px rgba(15,23,42,.12); background: #fff; }}
  .svg-panel.active {{ display: block; }}
  .zoom-hud {{ position: fixed; right: 16px; bottom: 16px; background: rgba(15,23,42,.88); color: #fff; padding: 6px 10px; border-radius: 8px; font-size: 12px; display: flex; align-items: center; gap: 8px; z-index: 30; }}
  .zoom-hud button {{ background: transparent; border: 1px solid rgba(255,255,255,.25); color: #fff; border-radius: 4px; padding: 2px 7px; cursor: pointer; font-size: 12px; }}
  .zoom-hud button:hover {{ background: rgba(255,255,255,.15); }}
  .search-hit .node-shape, .search-hit .attr-shape {{ stroke: #dc2626 !important; stroke-width: 3.5 !important; fill: #fef2f2 !important; }}
</style>
</head>
<body>
  <div class="topbar">
    <div class="brand">Kairo ERD · Chen/Merise</div>
    <div class="tabs">{"".join(tabs_html)}</div>
    <div class="spacer"></div>
    <div class="tools">
      <input id="searchInput" class="search-box" type="search" placeholder="Tìm thực thể / thuộc tính..." />
      <button id="btnColor" class="tool-btn" title="Bật/tắt màu theo 7 phân hệ">Tô màu phân hệ</button>
      <button id="btnAttrs" class="tool-btn on" title="Ẩn/hiện hình bầu dục thuộc tính">Hiện thuộc tính</button>
      <button id="btnFit" class="tool-btn">Vừa màn hình</button>
      <button id="btnExportSvg" class="tool-btn">Tải SVG</button>
      <button id="btnExportPng" class="tool-btn primary">Tải PNG (2x)</button>
    </div>
  </div>
  <div class="subbar">
    <div id="statusInfo">Mẹo: Lăn chuột để thu phóng · Kéo chuột để di chuyển · Di chuột vào Thực thể / Hình thoi để làm nổi bật quan hệ</div>
    <div id="grpLegend" class="grp-legend">{legend_dots}</div>
  </div>
  <div class="viewport" id="viewport">
    <div class="stage" id="stage">{"".join(panels_html)}</div>
  </div>
  <div class="zoom-hud">
    <button id="zOut">−</button>
    <span id="zPct">100%</span>
    <button id="zIn">+</button>
    <button id="zReset">100%</button>
  </div>

<script>
const META = {json.dumps(meta_list, ensure_ascii=False)};
const viewport = document.getElementById('viewport');
const stage = document.getElementById('stage');
const zPct = document.getElementById('zPct');
const statusInfo = document.getElementById('statusInfo');
const searchInput = document.getElementById('searchInput');
const btnColor = document.getElementById('btnColor');
const btnAttrs = document.getElementById('btnAttrs');
const grpLegend = document.getElementById('grpLegend');

let activeKey = META[0].key;
let scale = 1, tx = 0, ty = 0;
let isPanning = false, sx = 0, sy = 0;
let colored = false, showAttrs = true;

function getActiveSvg() {{
  return document.querySelector(`#panel-${{activeKey}} svg`);
}}

function applyTransform() {{
  stage.style.transform = `translate(${{tx}}px, ${{ty}}px) scale(${{scale}})`;
  zPct.textContent = Math.round(scale * 100) + '%';
}}

function fitToScreen() {{
  const m = META.find(x => x.key === activeKey);
  if (!m) return;
  const vw = viewport.clientWidth - 40;
  const vh = viewport.clientHeight - 40;
  scale = Math.min(vw / m.width, vh / m.height, 1.0);
  tx = (viewport.clientWidth - m.width * scale) / 2;
  ty = (viewport.clientHeight - m.height * scale) / 2;
  applyTransform();
  statusInfo.textContent = `Đang xem: ${{m.entities}} thực thể · ${{m.rels}} mối kết hợp · ${{m.attrs}} hình bầu dục thuộc tính · Kích thước ${{m.width}}×${{m.height}}px`;
}}

function applyModes() {{
  document.querySelectorAll('.erd-svg').forEach(svg => {{
    svg.classList.toggle('colored', colored);
    svg.classList.toggle('hide-attrs', !showAttrs);
  }});
  btnColor.classList.toggle('on', colored);
  btnAttrs.classList.toggle('on', showAttrs);
  grpLegend.classList.toggle('show', colored);
}}

document.querySelectorAll('.tab-btn').forEach(btn => {{
  btn.addEventListener('click', () => {{
    activeKey = btn.dataset.tab;
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.toggle('active', b === btn));
    document.querySelectorAll('.svg-panel').forEach(p => p.classList.toggle('active', p.dataset.key === activeKey));
    clearHighlight();
    fitToScreen();
  }});
}});

btnColor.addEventListener('click', () => {{ colored = !colored; applyModes(); }});
btnAttrs.addEventListener('click', () => {{ showAttrs = !showAttrs; applyModes(); }});
document.getElementById('btnFit').addEventListener('click', fitToScreen);
document.getElementById('zIn').addEventListener('click', () => zoomAt(viewport.clientWidth/2, viewport.clientHeight/2, 1.25));
document.getElementById('zOut').addEventListener('click', () => zoomAt(viewport.clientWidth/2, viewport.clientHeight/2, 0.8));
document.getElementById('zReset').addEventListener('click', () => {{ scale = 1; tx = 20; ty = 20; applyTransform(); }});

function zoomAt(cx, cy, factor) {{
  const ns = Math.max(0.12, Math.min(3.5, scale * factor));
  const r = ns / scale;
  tx = cx - (cx - tx) * r;
  ty = cy - (cy - ty) * r;
  scale = ns;
  applyTransform();
}}

viewport.addEventListener('wheel', e => {{
  e.preventDefault();
  const rect = viewport.getBoundingClientRect();
  zoomAt(e.clientX - rect.left, e.clientY - rect.top, e.deltaY < 0 ? 1.14 : 0.88);
}}, {{ passive: false }});

viewport.addEventListener('mousedown', e => {{
  if (e.button !== 0) return;
  isPanning = true; sx = e.clientX - tx; sy = e.clientY - ty;
  viewport.classList.add('grabbing');
}});
window.addEventListener('mousemove', e => {{
  if (!isPanning) return;
  tx = e.clientX - sx; ty = e.clientY - sy;
  applyTransform();
}});
window.addEventListener('mouseup', () => {{ isPanning = false; viewport.classList.remove('grabbing'); }});

// Hover Highlight cho Thực thể và Hình thoi
function clearHighlight() {{
  document.querySelectorAll('.hoverable').forEach(el => {{
    el.classList.remove('dimmed', 'highlighted');
  }});
}}

function highlightEntity(svg, ename) {{
  const relIds = new Set();
  const neighborEnts = new Set([ename]);
  svg.querySelectorAll(`.rel-node[data-a="${{ename}}"], .rel-node[data-b="${{ename}}"]`).forEach(rn => {{
    relIds.add(rn.dataset.rel);
    neighborEnts.add(rn.dataset.a);
    neighborEnts.add(rn.dataset.b);
  }});
  svg.querySelectorAll('.hoverable').forEach(el => {{
    const isHit =
      (el.classList.contains('ent-node') && neighborEnts.has(el.dataset.entity)) ||
      (el.classList.contains('rel-node') && relIds.has(el.dataset.rel)) ||
      (el.dataset.rel && relIds.has(el.dataset.rel)) ||
      (el.dataset.owner && (el.dataset.owner === ename || relIds.has(el.dataset.owner)));
    el.classList.toggle('highlighted', !!isHit);
    el.classList.toggle('dimmed', !isHit);
  }});
}}

function highlightRel(svg, rid) {{
  const rn = svg.querySelector(`.rel-node[data-rel="${{rid}}"]`);
  if (!rn) return;
  const ents = new Set([rn.dataset.a, rn.dataset.b]);
  svg.querySelectorAll('.hoverable').forEach(el => {{
    const isHit =
      (el.dataset.rel === rid) ||
      (el.classList.contains('ent-node') && ents.has(el.dataset.entity)) ||
      (el.dataset.owner === rid);
    el.classList.toggle('highlighted', !!isHit);
    el.classList.toggle('dimmed', !isHit);
  }});
}}

document.querySelectorAll('.erd-svg').forEach(svg => {{
  svg.querySelectorAll('.ent-node').forEach(en => {{
    en.style.cursor = 'pointer';
    en.addEventListener('mouseenter', () => highlightEntity(svg, en.dataset.entity));
    en.addEventListener('mouseleave', clearHighlight);
  }});
  svg.querySelectorAll('.rel-node').forEach(rn => {{
    rn.style.cursor = 'pointer';
    rn.addEventListener('mouseenter', () => highlightRel(svg, rn.dataset.rel));
    rn.addEventListener('mouseleave', clearHighlight);
  }});
}});

// Tìm kiếm nhanh & nhảy camera tới nút khớp đầu tiên
searchInput.addEventListener('input', () => {{
  const q = searchInput.value.trim().toLowerCase();
  const svg = getActiveSvg();
  svg.querySelectorAll('.search-hit').forEach(el => el.classList.remove('search-hit'));
  if (!q) return;
  const hits = [...svg.querySelectorAll('[data-name]')].filter(el => el.dataset.name.includes(q));
  hits.forEach(el => el.classList.add('search-hit'));
  if (hits.length > 0) {{
    const bb = hits[0].getBBox();
    const cx = bb.x + bb.width / 2, cy = bb.y + bb.height / 2;
    scale = Math.max(scale, 0.85);
    tx = viewport.clientWidth / 2 - cx * scale;
    ty = viewport.clientHeight / 2 - cy * scale;
    applyTransform();
  }}
}});

// Xuất SVG / PNG trực tiếp từ trình duyệt
document.getElementById('btnExportSvg').addEventListener('click', () => {{
  const svg = getActiveSvg();
  const m = META.find(x => x.key === activeKey);
  const blob = new Blob([svg.outerHTML], {{ type: 'image/svg+xml;charset=utf-8' }});
  const a = document.createElement('a');
  a.href = URL.createObjectURL(blob);
  a.download = `${{m.filename}}.svg`;
  a.click();
}});

document.getElementById('btnExportPng').addEventListener('click', () => {{
  const svg = getActiveSvg();
  const m = META.find(x => x.key === activeKey);
  const s = m.width > 5000 ? 1.5 : 2.0;
  const url = URL.createObjectURL(new Blob([svg.outerHTML], {{ type: 'image/svg+xml;charset=utf-8' }}));
  const img = new Image();
  img.onload = () => {{
    const cv = document.createElement('canvas');
    cv.width = Math.round(m.width * s);
    cv.height = Math.round(m.height * s);
    const ctx = cv.getContext('2d');
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, cv.width, cv.height);
    ctx.scale(s, s);
    ctx.drawImage(img, 0, 0);
    URL.revokeObjectURL(url);
    const a = document.createElement('a');
    a.href = cv.toDataURL('image/png');
    a.download = `${{m.filename}}.png`;
    a.click();
  }};
  img.src = url;
}});

window.addEventListener('resize', fitToScreen);
fitToScreen();
</script>
</body>
</html>
"""


# ======================================================================================
# 6. CHẠY TỔNG HỢP & KIỂM TOÁN TOÀN VẸN
# ======================================================================================

def main() -> None:
    OUT_DIR.mkdir(parents=True, exist_ok=True)

    # Xác minh trang `full` và `overview` chứa ĐỦ 100% 32 thực thể & 70 mối kết hợp
    for check_key in ("full", "overview"):
        pg = next(p for p in PAGES if p["key"] == check_key)
        missing_e = set(ENTITIES.keys()) - set(pg["entities"].keys())
        missing_r = set(REL_BY_ID.keys()) - set(pg["rels"].keys())
        assert not missing_e, f"Trang {check_key} thiếu thực thể: {missing_e}"
        assert not missing_r, f"Trang {check_key} thiếu mối kết hợp: {missing_r}"

    # Sắp xếp thứ tự tab hiển thị: Full -> Overview -> 4 phân hệ
    ordered_keys = ["full", "overview", "01-tai-khoan", "02-du-an-tai-lieu", "03-cong-viec-chi-phi", "04-tich-hop-thong-bao"]
    ordered_pages = [next(p for p in PAGES if p["key"] == k) for k in ordered_keys]

    scenes = []
    svgs = {}

    print("=" * 84)
    print("KAIRO ERD GENERATOR — KIỂM TOÁN BỐ CỤC & VA CHẠM")
    print("=" * 84)
    for pg in ordered_pages:
        scene = build_page_scene(pg)
        scenes.append(scene)
        svg_str = render_svg(scene, embed_id=f"svg-{pg['key']}")
        svgs[pg["key"]] = svg_str
        svg_path = OUT_DIR / f"{pg['filename']}.svg"
        svg_path.write_text(svg_str, encoding="utf-8")

        ov = scene["overlaps"]
        print(
            f"[{pg['key']:22s}] {scene['width']:5.0f}x{scene['height']:4.0f}px | "
            f"E:{len(scene['entities']):2d} R:{len(scene['rels']):2d} A:{len(scene['attrs']):3d} | "
            f"Overlap box:{ov['box_box']} attr:{ov['attr_attr']} attr-box:{ov['attr_box']} card:{ov['card_card']}"
        )
        for d in ov["details"][:8]:
            print(f"    ! {d}")

    drawio_path = OUT_DIR / "kairo-erd.drawio"
    drawio_path.write_text(build_drawio_xml(scenes), encoding="utf-8")

    html_path = OUT_DIR / "kairo-erd.html"
    html_path.write_text(build_interactive_html(scenes, svgs), encoding="utf-8")

    print("-" * 84)
    print(f"Đã xuất 6 SVG, 1 .drawio (6 tab) và 1 .html tương tác tại: {OUT_DIR}")


if __name__ == "__main__":
    main()
