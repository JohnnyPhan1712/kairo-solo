# -*- coding: utf-8 -*-
"""
Engine vẽ Sơ đồ Hoạt động (UML 2.5 Activity Diagram) chuẩn phong cách StarUML.
Xuất SVG sắc nét, tự kiểm tra hình học & chuẩn UML (validate), sau đó render PNG 2x bằng Playwright.

Thành phần StarUML hỗ trợ:
- Swimlane (Partition) nền trắng, viền đen sắc nét, hở đáy
- Initial Node (●), Activity Final Node (◉), Flow Final Node (⊗)
- Action Node (hình chữ nhật bo góc, đổ bóng nhẹ)
- Object Node (hình chữ nhật góc vuông, đổ bóng nhẹ)
- Datastore Node («datastore» + tên bảng CSDL thật từ erd.dbml)
- Decision / Merge Node (hình thoi ◇)
- Fork / Join Node (thanh ngang đen đặc, hỗ trợ neo ':auto' thẳng đứng tuyệt đối)
- Accept Time Event (đồng hồ cát ⌛), Send Signal / Accept Signal
- Control Flow / Object Flow: trực giao bo góc mượt, mũi tên mở (>), Guard [...]
"""

from __future__ import annotations

import html
import math
from dataclasses import dataclass
from pathlib import Path


FONT_FAMILY = "Arial, Helvetica, 'Segoe UI', sans-serif"


@dataclass
class Node:
    id: str
    kind: str  # initial, final, flow_final, action, object, datastore, decision, merge, fork, join, time_event, send_signal, accept_signal
    lane: float  # int (0, 1, 2...) hoặc float (0.5, 1.5...) nếu đặt vắt ranh giới
    y: float  # tọa độ tâm theo trục dọc (tính từ dưới header swimlane)
    label: str = ""
    w: float | None = None
    h: float | None = None
    x_ratio: float = 0.5  # vị trí tương đối trong lane (0..1)
    x_offset: float = 0.0  # tinh chỉnh ngang (px)
    label_pos: str = "bottom"  # dùng cho time_event: bottom, left, right


@dataclass
class Edge:
    src: str
    dst: str
    guard: str = ""
    src_port: str = "bottom"  # top, bottom, left, right, hoặc bottom:auto / bottom:0.25
    dst_port: str = "top"
    waypoints: list[tuple[float, float]] | None = None
    via_x: float | None = None
    via_y: float | None = None
    bend: str = "vh"  # vh, hv
    guard_dx: float = 0.0
    guard_dy: float = 0.0
    guard_anchor: str = "auto"  # start, middle, end, auto
    guard_seg: int = 0
    guard_t: float = 0.5
    dashed: bool = False


class ActivityDiagram:
    def __init__(
        self,
        lanes: list[tuple[str, float]],
        margin: float = 18.0,
        header_h: float = 36.0,
        corner_r: float = 9.0,
    ) -> None:
        self.lanes = lanes
        self.margin = margin
        self.header_h = header_h
        self.corner_r = corner_r
        self.nodes: dict[str, Node] = {}
        self.edges: list[Edge] = []

        self.lane_x: list[float] = []
        cx = margin
        for _, w in lanes:
            self.lane_x.append(cx)
            cx += w
        self.total_w = cx + margin
        self.content_top = margin + header_h

    def lane_center(self, lane_idx: int, ratio: float = 0.5) -> float:
        return self.lane_x[lane_idx] + self.lanes[lane_idx][1] * ratio

    def lane_boundary(self, left_lane_idx: int) -> float:
        return self.lane_x[left_lane_idx] + self.lanes[left_lane_idx][1]

    def add_node(self, node: Node) -> Node:
        self.nodes[node.id] = node
        return node

    def add_edge(self, edge: Edge) -> Edge:
        self.edges.append(edge)
        return edge

    def n(
        self,
        id: str,
        kind: str,
        lane: float,
        y: float,
        label: str = "",
        w: float | None = None,
        h: float | None = None,
        x: float = 0.5,
        dx: float = 0.0,
        lpos: str = "bottom",
    ) -> Node:
        return self.add_node(Node(id=id, kind=kind, lane=lane, y=y, label=label, w=w, h=h, x_ratio=x, x_offset=dx, label_pos=lpos))

    def e(
        self,
        src: str,
        dst: str,
        guard: str = "",
        sp: str = "bottom",
        dp: str = "top",
        waypoints: list[tuple[float, float]] | None = None,
        via_x: float | None = None,
        via_y: float | None = None,
        bend: str = "vh",
        gdx: float = 0.0,
        gdy: float = 0.0,
        ga: str = "auto",
        gseg: int = 0,
        gt: float = 0.5,
        dashed: bool = False,
    ) -> Edge:
        return self.add_edge(
            Edge(
                src=src,
                dst=dst,
                guard=guard,
                src_port=sp,
                dst_port=dp,
                waypoints=waypoints,
                via_x=via_x,
                via_y=via_y,
                bend=bend,
                guard_dx=gdx,
                guard_dy=gdy,
                guard_anchor=ga,
                guard_seg=gseg,
                guard_t=gt,
                dashed=dashed,
            )
        )

    def _node_box(self, n: Node) -> tuple[float, float, float, float]:
        """Trả về (cx, cy, w, h) theo tọa độ tuyệt đối của SVG."""
        if abs(n.lane - round(n.lane)) > 1e-6:
            idx = int(math.floor(n.lane))
            cx = self.lane_boundary(idx) + n.x_offset
        else:
            idx = int(round(n.lane))
            cx = self.lane_x[idx] + self.lanes[idx][1] * n.x_ratio + n.x_offset
        cy = self.content_top + n.y

        lines = n.label.split("\n") if n.label else []
        max_chars = max((len(line) for line in lines), default=0)

        if n.kind == "initial":
            w, h = n.w or 20, n.h or 20
        elif n.kind == "final":
            w, h = n.w or 24, n.h or 24
        elif n.kind == "flow_final":
            w, h = n.w or 22, n.h or 22
        elif n.kind in ("decision", "merge"):
            w, h = n.w or 28, n.h or 22
        elif n.kind in ("fork", "join"):
            w, h = n.w or 160, n.h or 6
        elif n.kind == "time_event":
            w, h = n.w or 20, n.h or 24
        elif n.kind == "datastore":
            w = n.w or max(116, min(238, max(max_chars, 11) * 7.3 + 24))
            h = n.h or max(40, (len(lines) + 1) * 15 + 12)
        elif n.kind == "object":
            w = n.w or max(100, min(220, max_chars * 7.5 + 24))
            h = n.h or max(32, len(lines) * 17 + 14)
        elif n.kind in ("send_signal", "accept_signal"):
            w = n.w or max(120, min(220, max_chars * 7.5 + 32))
            h = n.h or max(38, len(lines) * 17 + 16)
        else:  # action
            w = n.w or max(120, min(235, max_chars * 7.4 + 28))
            h = n.h or max(42, len(lines) * 16.5 + 18)

        return cx, cy, w, h

    def _port_point(self, node_id: str, port: str, peer_id: str | None = None) -> tuple[float, float, str]:
        """Trả về (x, y, direction) của điểm neo trên node. Hỗ trợ ':auto' cho fork/join/action."""
        n = self.nodes[node_id]
        cx, cy, w, h = self._node_box(n)
        ratio = 0.5
        base = port
        if ":" in port:
            base, r_str = port.split(":", 1)
            if r_str == "auto" and peer_id is not None:
                pcx, pcy, _, _ = self._node_box(self.nodes[peer_id])
                if base in ("top", "bottom"):
                    ratio = max(0.05, min(0.95, (pcx - (cx - w / 2)) / w))
                else:
                    ratio = max(0.05, min(0.95, (pcy - (cy - h / 2)) / h))
            else:
                ratio = float(r_str)

        if base == "top":
            return (cx - w / 2 + w * ratio, cy - h / 2, "top")
        if base == "bottom":
            return (cx - w / 2 + w * ratio, cy + h / 2, "bottom")
        if base == "left":
            return (cx - w / 2, cy - h / 2 + h * ratio, "left")
        if base == "right":
            return (cx + w / 2, cy - h / 2 + h * ratio, "right")
        return (cx, cy, "bottom")

    def _route_edge(self, e: Edge) -> list[tuple[float, float]]:
        sx, sy, sdir = self._port_point(e.src, e.src_port, peer_id=e.dst)
        dx, dy, ddir = self._port_point(e.dst, e.dst_port, peer_id=e.src)

        if e.waypoints is not None:
            pts = [(sx, sy)] + list(e.waypoints) + [(dx, dy)]
            return self._simplify_orthogonal(pts)

        if e.via_x is not None:
            pts = [(sx, sy)]
            if sdir in ("top", "bottom"):
                step_y = sy + (14 if sdir == "bottom" else -14)
                pts.append((sx, step_y))
                pts.append((e.via_x, step_y))
            else:
                pts.append((e.via_x, sy))

            if ddir in ("top", "bottom"):
                step_dy = dy + (-14 if ddir == "top" else 14)
                pts.append((e.via_x, step_dy))
                pts.append((dx, step_dy))
            else:
                pts.append((e.via_x, dy))
            pts.append((dx, dy))
            return self._simplify_orthogonal(pts)

        if e.via_y is not None:
            pts = [(sx, sy)]
            if sdir in ("left", "right"):
                step_x = sx + (14 if sdir == "right" else -14)
                pts.append((step_x, sy))
                pts.append((step_x, e.via_y))
            else:
                pts.append((sx, e.via_y))

            if ddir in ("left", "right"):
                step_dx = dx + (-14 if ddir == "left" else 14)
                pts.append((step_dx, e.via_y))
                pts.append((step_dx, dy))
            else:
                pts.append((dx, e.via_y))
            pts.append((dx, dy))
            return self._simplify_orthogonal(pts)

        if abs(sx - dx) < 1.5 and sdir == "bottom" and ddir == "top" and dy > sy:
            return [(sx, sy), (dx, dy)]
        if abs(sy - dy) < 1.5 and ((sdir == "right" and ddir == "left" and dx > sx) or (sdir == "left" and ddir == "right" and dx < sx)):
            return [(sx, sy), (dx, dy)]

        if sdir == "bottom" and ddir in ("left", "right"):
            return self._simplify_orthogonal([(sx, sy), (sx, dy), (dx, dy)])
        if sdir in ("left", "right") and ddir == "top":
            return self._simplify_orthogonal([(sx, sy), (dx, sy), (dx, dy)])
        if sdir == "bottom" and ddir == "top":
            mid_y = (sy + dy) / 2
            return self._simplify_orthogonal([(sx, sy), (sx, mid_y), (dx, mid_y), (dx, dy)])
        if sdir in ("left", "right") and ddir in ("left", "right"):
            if sdir == ddir:
                out_x = max(sx, dx) + 28 if sdir == "right" else min(sx, dx) - 28
                return self._simplify_orthogonal([(sx, sy), (out_x, sy), (out_x, dy), (dx, dy)])
            mid_x = (sx + dx) / 2
            return self._simplify_orthogonal([(sx, sy), (mid_x, sy), (mid_x, dy), (dx, dy)])

        if e.bend == "hv":
            return self._simplify_orthogonal([(sx, sy), (dx, sy), (dx, dy)])
        return self._simplify_orthogonal([(sx, sy), (sx, dy), (dx, dy)])

    def _guard_layout(self, e: Edge, pts: list[tuple[float, float]]) -> tuple[float, float, str, float, float, float, float] | None:
        """Trả về (gx, gy, anchor, x1, y1, x2, y2) của nhãn Guard."""
        if not e.guard or len(pts) < 2:
            return None
        seg_idx = max(0, min(e.guard_seg, len(pts) - 2))
        p0, p1 = pts[seg_idx], pts[seg_idx + 1]
        gx = p0[0] + (p1[0] - p0[0]) * e.guard_t + e.guard_dx
        gy = p0[1] + (p1[1] - p0[1]) * e.guard_t + e.guard_dy
        if e.guard_anchor == "auto":
            if abs(p1[1] - p0[1]) < 1.0:
                anchor = "middle"
                if e.guard_dy == 0.0:
                    gy -= 11.0
            else:
                anchor = "start"
                if e.guard_dx == 0.0:
                    gx += 8.0
        else:
            anchor = e.guard_anchor

        lines = e.guard.split("\n")
        est_w = max(len(l) for l in lines) * 6.3
        est_h = len(lines) * 13.5
        if anchor == "middle":
            x1, x2 = gx - est_w / 2, gx + est_w / 2
        elif anchor == "end":
            x1, x2 = gx - est_w, gx
        else:
            x1, x2 = gx, gx + est_w
        y1, y2 = gy - est_h / 2, gy + est_h / 2
        return (gx, gy, anchor, x1, y1, x2, y2)

    @staticmethod
    def _simplify_orthogonal(pts: list[tuple[float, float]]) -> list[tuple[float, float]]:
        cleaned: list[tuple[float, float]] = []
        for p in pts:
            if not cleaned or (abs(p[0] - cleaned[-1][0]) > 0.5 or abs(p[1] - cleaned[-1][1]) > 0.5):
                cleaned.append(p)
        if len(cleaned) <= 2:
            return cleaned
        res = [cleaned[0]]
        for i in range(1, len(cleaned) - 1):
            p0, p1, p2 = res[-1], cleaned[i], cleaned[i + 1]
            same_x = abs(p0[0] - p1[0]) < 0.5 and abs(p1[0] - p2[0]) < 0.5
            same_y = abs(p0[1] - p1[1]) < 0.5 and abs(p1[1] - p2[1]) < 0.5
            if not (same_x or same_y):
                res.append(p1)
        res.append(cleaned[-1])
        return res

    def _rounded_path(self, pts: list[tuple[float, float]]) -> str:
        if len(pts) < 2:
            return ""
        if len(pts) == 2:
            return f"M {pts[0][0]:.1f} {pts[0][1]:.1f} L {pts[1][0]:.1f} {pts[1][1]:.1f}"

        d = [f"M {pts[0][0]:.1f} {pts[0][1]:.1f}"]
        for i in range(1, len(pts) - 1):
            p0, p1, p2 = pts[i - 1], pts[i], pts[i + 1]
            v1x, v1y = p1[0] - p0[0], p1[1] - p0[1]
            v2x, v2y = p2[0] - p1[0], p2[1] - p1[1]
            l1 = math.hypot(v1x, v1y)
            l2 = math.hypot(v2x, v2y)
            if l1 < 1e-3 or l2 < 1e-3:
                d.append(f"L {p1[0]:.1f} {p1[1]:.1f}")
                continue
            r = min(self.corner_r, l1 / 2.2, l2 / 2.2)
            ax = p1[0] - (v1x / l1) * r
            ay = p1[1] - (v1y / l1) * r
            bx = p1[0] + (v2x / l2) * r
            by = p1[1] + (v2y / l2) * r
            d.append(f"L {ax:.1f} {ay:.1f}")
            d.append(f"Q {p1[0]:.1f} {p1[1]:.1f} {bx:.1f} {by:.1f}")
        d.append(f"L {pts[-1][0]:.1f} {pts[-1][1]:.1f}")
        return " ".join(d)

    @staticmethod
    def _render_multiline_text(
        cx: float,
        cy: float,
        text: str,
        font_size: float = 12.2,
        font_weight: str = "700",
        fill: str = "#111111",
        line_h: float = 16.0,
        anchor: str = "middle",
        halo: bool = False,
    ) -> str:
        lines = text.split("\n")
        start_y = cy - ((len(lines) - 1) * line_h) / 2
        halo_style = ' paint-order="stroke" stroke="#ffffff" stroke-width="4.5" stroke-linejoin="round"' if halo else ""
        parts = [
            f'<text x="{cx:.1f}" y="{start_y:.1f}" text-anchor="{anchor}" dominant-baseline="central" '
            f'font-family="{FONT_FAMILY}" font-size="{font_size}" font-weight="{font_weight}" fill="{fill}"{halo_style}>'
        ]
        for idx, line in enumerate(lines):
            dy = 0 if idx == 0 else line_h
            parts.append(f'<tspan x="{cx:.1f}" dy="{dy:.1f}">{html.escape(line)}</tspan>')
        parts.append("</text>")
        return "".join(parts)

    def render_svg(self, bottom_pad: float = 34.0) -> str:
        max_y = self.content_top + 100.0
        for n in self.nodes.values():
            _, cy, _, h = self._node_box(n)
            extra = 22.0 if n.kind == "time_event" and n.label_pos == "bottom" else 0.0
            max_y = max(max_y, cy + h / 2 + extra)
        lane_bottom = max_y + bottom_pad
        total_h = lane_bottom + self.margin

        svg: list[str] = [
            f'<svg xmlns="http://www.w3.org/2000/svg" width="{self.total_w:.0f}" height="{total_h:.0f}" '
            f'viewBox="0 0 {self.total_w:.0f} {total_h:.0f}">',
            "<defs>",
            '  <filter id="uml-shadow" x="-15%" y="-15%" width="140%" height="145%">',
            '    <feDropShadow dx="2.5" dy="3" stdDeviation="1.3" flood-color="#000000" flood-opacity="0.12"/>',
            "  </filter>",
            '  <marker id="uml-arrow" viewBox="0 0 12 12" refX="10.5" refY="6" '
            'markerWidth="9.5" markerHeight="9.5" orient="auto-start-reverse">',
            '    <path d="M 1.5 1.8 L 10.5 6 L 1.5 10.2" fill="none" stroke="#333333" '
            'stroke-width="1.35" stroke-linecap="round" stroke-linejoin="round"/>',
            "  </marker>",
            "</defs>",
            f'<rect x="0" y="0" width="{self.total_w:.0f}" height="{total_h:.0f}" fill="#ffffff"/>',
        ]

        # 1. Swimlanes
        left_x = self.margin
        right_x = self.total_w - self.margin
        top_y = self.margin
        hdr_bottom_y = self.content_top

        svg.append(
            f'<line x1="{left_x:.1f}" y1="{top_y:.1f}" x2="{right_x:.1f}" y2="{top_y:.1f}" '
            f'stroke="#111111" stroke-width="1.6"/>'
        )
        svg.append(
            f'<line x1="{left_x:.1f}" y1="{hdr_bottom_y:.1f}" x2="{right_x:.1f}" y2="{hdr_bottom_y:.1f}" '
            f'stroke="#111111" stroke-width="1.6"/>'
        )
        for i, (title, w) in enumerate(self.lanes):
            lx = self.lane_x[i]
            svg.append(
                f'<line x1="{lx:.1f}" y1="{top_y:.1f}" x2="{lx:.1f}" y2="{lane_bottom:.1f}" '
                f'stroke="#111111" stroke-width="1.6"/>'
            )
            svg.append(
                self._render_multiline_text(
                    lx + w / 2, top_y + self.header_h / 2, title,
                    font_size=14.0, font_weight="600", fill="#111111",
                )
            )
        svg.append(
            f'<line x1="{right_x:.1f}" y1="{top_y:.1f}" x2="{right_x:.1f}" y2="{lane_bottom:.1f}" '
            f'stroke="#111111" stroke-width="1.6"/>'
        )

        # 2. Edges
        edge_labels: list[str] = []
        for e in self.edges:
            pts = self._route_edge(e)
            path_d = self._rounded_path(pts)
            dash = ' stroke-dasharray="5,4"' if e.dashed else ""
            svg.append(
                f'<path d="{path_d}" fill="none" stroke="#333333" stroke-width="1.25"{dash} '
                f'marker-end="url(#uml-arrow)"/>'
            )
            gl = self._guard_layout(e, pts)
            if gl is not None:
                gx, gy, anchor, *_ = gl
                edge_labels.append(
                    self._render_multiline_text(
                        gx, gy, e.guard,
                        font_size=11.3, font_weight="400", fill="#111111",
                        line_h=13.5, anchor=anchor, halo=True,
                    )
                )

        # 3. Nodes
        for n in self.nodes.values():
            cx, cy, w, h = self._node_box(n)
            x, y = cx - w / 2, cy - h / 2

            if n.kind == "initial":
                svg.append(f'<circle cx="{cx:.1f}" cy="{cy:.1f}" r="{w / 2:.1f}" fill="#111111"/>')

            elif n.kind == "final":
                r_out = w / 2
                r_in = r_out * 0.62
                svg.append(
                    f'<circle cx="{cx:.1f}" cy="{cy:.1f}" r="{r_out:.1f}" fill="#ffffff" '
                    f'stroke="#111111" stroke-width="1.6"/>'
                )
                svg.append(f'<circle cx="{cx:.1f}" cy="{cy:.1f}" r="{r_in:.1f}" fill="#111111"/>')

            elif n.kind == "flow_final":
                r = w / 2
                d = r * 0.707
                svg.append(
                    f'<circle cx="{cx:.1f}" cy="{cy:.1f}" r="{r:.1f}" fill="#ffffff" '
                    f'stroke="#111111" stroke-width="1.5"/>'
                )
                svg.append(
                    f'<line x1="{cx - d:.1f}" y1="{cy - d:.1f}" x2="{cx + d:.1f}" y2="{cy + d:.1f}" '
                    f'stroke="#111111" stroke-width="1.4"/>'
                )
                svg.append(
                    f'<line x1="{cx + d:.1f}" y1="{cy - d:.1f}" x2="{cx - d:.1f}" y2="{cy + d:.1f}" '
                    f'stroke="#111111" stroke-width="1.4"/>'
                )

            elif n.kind in ("decision", "merge"):
                pts_str = f"{cx:.1f},{y:.1f} {x + w:.1f},{cy:.1f} {cx:.1f},{y + h:.1f} {x:.1f},{cy:.1f}"
                svg.append(
                    f'<polygon points="{pts_str}" fill="#ffffff" stroke="#222222" '
                    f'stroke-width="1.3" filter="url(#uml-shadow)"/>'
                )

            elif n.kind in ("fork", "join"):
                svg.append(
                    f'<rect x="{x:.1f}" y="{y:.1f}" width="{w:.1f}" height="{h:.1f}" '
                    f'rx="1.5" ry="1.5" fill="#111111"/>'
                )

            elif n.kind == "time_event":
                pts_str = f"{x:.1f},{y:.1f} {x + w:.1f},{y:.1f} {x:.1f},{y + h:.1f} {x + w:.1f},{y + h:.1f}"
                svg.append(
                    f'<polygon points="{pts_str}" fill="#ffffff" stroke="#222222" '
                    f'stroke-width="1.3" stroke-linejoin="round" filter="url(#uml-shadow)"/>'
                )
                if n.label:
                    if n.label_pos == "left":
                        lx, ly, anc = x - 8, cy, "end"
                    elif n.label_pos == "right":
                        lx, ly, anc = x + w + 8, cy, "start"
                    else:
                        lx, ly, anc = cx, y + h + 13, "middle"
                    svg.append(
                        self._render_multiline_text(
                            lx, ly, n.label, font_size=11.5, font_weight="600", anchor=anc, halo=True
                        )
                    )

            elif n.kind == "datastore":
                svg.append(
                    f'<rect x="{x:.1f}" y="{y:.1f}" width="{w:.1f}" height="{h:.1f}" '
                    f'fill="#ffffff" stroke="#222222" stroke-width="1.3" filter="url(#uml-shadow)"/>'
                )
                lines = n.label.split("\n") if n.label else []
                total_lines = len(lines) + 1
                line_h = 14.5
                top_ty = cy - ((total_lines - 1) * line_h) / 2
                svg.append(
                    f'<text x="{cx:.1f}" y="{top_ty:.1f}" text-anchor="middle" dominant-baseline="central" '
                    f'font-family="{FONT_FAMILY}" font-size="10.5" font-weight="400" fill="#444444">«datastore»</text>'
                )
                for idx, line in enumerate(lines):
                    ly = top_ty + (idx + 1) * line_h
                    svg.append(
                        f'<text x="{cx:.1f}" y="{ly:.1f}" text-anchor="middle" dominant-baseline="central" '
                        f'font-family="{FONT_FAMILY}" font-size="11.5" font-weight="700" fill="#111111">'
                        f'{html.escape(line)}</text>'
                    )

            elif n.kind == "object":
                svg.append(
                    f'<rect x="{x:.1f}" y="{y:.1f}" width="{w:.1f}" height="{h:.1f}" '
                    f'fill="#ffffff" stroke="#222222" stroke-width="1.3" filter="url(#uml-shadow)"/>'
                )
                if n.label:
                    svg.append(self._render_multiline_text(cx, cy, n.label, font_size=11.8, font_weight="700"))

            elif n.kind == "send_signal":
                notch = 14.0
                pts_str = (
                    f"{x:.1f},{y:.1f} {x + w - notch:.1f},{y:.1f} {x + w:.1f},{cy:.1f} "
                    f"{x + w - notch:.1f},{y + h:.1f} {x:.1f},{y + h:.1f}"
                )
                svg.append(
                    f'<polygon points="{pts_str}" fill="#ffffff" stroke="#222222" '
                    f'stroke-width="1.3" filter="url(#uml-shadow)"/>'
                )
                if n.label:
                    svg.append(self._render_multiline_text(cx - 4, cy, n.label, font_size=11.8, font_weight="700"))

            elif n.kind == "accept_signal":
                notch = 14.0
                pts_str = (
                    f"{x:.1f},{y:.1f} {x + w:.1f},{y:.1f} {x + w:.1f},{y + h:.1f} "
                    f"{x:.1f},{y + h:.1f} {x + notch:.1f},{cy:.1f}"
                )
                svg.append(
                    f'<polygon points="{pts_str}" fill="#ffffff" stroke="#222222" '
                    f'stroke-width="1.3" filter="url(#uml-shadow)"/>'
                )
                if n.label:
                    svg.append(self._render_multiline_text(cx + 5, cy, n.label, font_size=11.8, font_weight="700"))

            else:  # action
                svg.append(
                    f'<rect x="{x:.1f}" y="{y:.1f}" width="{w:.1f}" height="{h:.1f}" '
                    f'rx="11" ry="11" fill="#ffffff" stroke="#222222" stroke-width="1.3" '
                    f'filter="url(#uml-shadow)"/>'
                )
                if n.label:
                    svg.append(self._render_multiline_text(cx, cy, n.label, font_size=12.0, font_weight="700"))

        svg.extend(edge_labels)
        svg.append("</svg>")
        return "\n".join(svg)

    def validate(self) -> list[str]:
        """Kiểm tra chặt chẽ hình học & chuẩn UML trước khi xuất ảnh."""
        issues: list[str] = []
        kinds = [n.kind for n in self.nodes.values()]
        if "initial" not in kinds:
            issues.append("Thiếu nút Initial (●).")
        if "final" not in kinds and "flow_final" not in kinds:
            issues.append("Thiếu nút Final (◉ hoặc ⊗).")

        boxes: dict[str, tuple[float, float, float, float]] = {}
        for nid, n in self.nodes.items():
            cx, cy, w, h = self._node_box(n)
            x1, y1, x2, y2 = cx - w / 2, cy - h / 2, cx + w / 2, cy + h / 2
            boxes[nid] = (x1, y1, x2, y2)

            if abs(n.lane - round(n.lane)) <= 1e-6:
                idx = int(round(n.lane))
                lx1 = self.lane_x[idx] + 4
                lx2 = self.lane_x[idx] + self.lanes[idx][1] - 4
                if x1 < lx1 or x2 > lx2:
                    issues.append(f"Node '{nid}' ({n.label!r}) chạm/tràn biên swimlane {idx}.")

            # Kiểm chữ không tràn ngang khỏi hộp (đã hiệu chuẩn theo Arial Bold 12px tiếng Việt)
            if n.label and n.kind in ("action", "object", "datastore", "send_signal", "accept_signal"):
                lines = n.label.split("\n")
                max_len = max(len(line) for line in lines)
                char_w = 5.7 if n.kind == "datastore" else 5.95
                pad = 22 if n.kind in ("send_signal", "accept_signal") else 10
                if max_len * char_w + pad > w:
                    issues.append(
                        f"Node '{nid}' ({n.label!r}) chữ quá dài ({max_len} ký tự) so với w={w:.0f}px; cần rút gọn hoặc mở rộng w."
                    )

        # 1. Node không chồng đè nhau
        nids = list(boxes.keys())
        for i in range(len(nids)):
            a, b_box = nids[i], boxes[nids[i]]
            for j in range(i + 1, len(nids)):
                b, c_box = nids[j], boxes[nids[j]]
                if b_box[0] < c_box[2] - 1 and b_box[2] > c_box[0] + 1 and b_box[1] < c_box[3] - 1 and b_box[3] > c_box[1] + 1:
                    issues.append(f"Node '{a}' và '{b}' bị chồng đè tọa độ.")

        # 2. Kiểm tra port trùng hướng (vào và ra cùng 1 cổng) & nhiều cạnh vào cùng 1 cổng
        in_ports: dict[tuple[str, str], list[str]] = {}
        out_ports: dict[tuple[str, str], list[str]] = {}
        guard_boxes: list[tuple[str, float, float, float, float]] = []
        for idx, e in enumerate(self.edges):
            if e.src not in self.nodes:
                issues.append(f"Edge #{idx}: thiếu node nguồn '{e.src}'.")
                continue
            if e.dst not in self.nodes:
                issues.append(f"Edge #{idx}: thiếu node đích '{e.dst}'.")
                continue

            sp = e.src_port.split(":")[0]
            dp = e.dst_port.split(":")[0]
            out_ports.setdefault((e.src, sp), []).append(f"{e.src}->{e.dst}")
            in_ports.setdefault((e.dst, dp), []).append(f"{e.src}->{e.dst}")

            pts = self._route_edge(e)

            # 3. Chặn đường nối S-squiggle nhỏ khi 2 node gần thẳng hàng (bottom -> top)
            if sp == "bottom" and dp == "top" and e.waypoints is None and e.via_x is None and e.via_y is None:
                sx, sy = pts[0]
                dx, dy = pts[-1]
                if 1.5 < abs(sx - dx) < 36 and self.nodes[e.src].kind not in ("fork",) and self.nodes[e.dst].kind not in ("join",):
                    issues.append(
                        f"Edge '{e.src}->{e.dst}' bị lệch nhẹ {abs(sx - dx):.1f}px tạo đường gấp S-curve; hãy căn thẳng tâm."
                    )

            # 3b. Chặn đầu mũi tên bị che hoặc đi ngược hướng cổng (src rời đúng chiều, dst đâm đúng từ ngoài vào)
            if len(pts) >= 2:
                p0, p1 = pts[0], pts[1]
                if (
                    (sp == "bottom" and p1[1] <= p0[1] + 1.5)
                    or (sp == "top" and p1[1] >= p0[1] - 1.5)
                    or (sp == "right" and p1[0] <= p0[0] + 1.5)
                    or (sp == "left" and p1[0] >= p0[0] - 1.5)
                ):
                    issues.append(f"Edge '{e.src}->{e.dst}' rời cổng '{sp}' sai chiều hoặc bị che bởi node nguồn.")
                q0, q1 = pts[-2], pts[-1]
                if (
                    (dp == "top" and q0[1] >= q1[1] - 1.5)
                    or (dp == "bottom" and q0[1] <= q1[1] + 1.5)
                    or (dp == "left" and q0[0] >= q1[0] - 1.5)
                    or (dp == "right" and q0[0] <= q1[0] + 1.5)
                ):
                    issues.append(f"Edge '{e.src}->{e.dst}' đâm vào cổng '{dp}' sai chiều hoặc bị che mất đầu mũi tên.")

            # 4. Chặn đoạn cạnh cắt xuyên hoặc sượt quá sát (<4px) bất kỳ node nào khác (trừ src/dst)
            for k in range(len(pts) - 1):
                p0, p1 = pts[k], pts[k + 1]
                sx1, sx2 = min(p0[0], p1[0]), max(p0[0], p1[0])
                sy1, sy2 = min(p0[1], p1[1]), max(p0[1], p1[1])
                for nid, (nx1, ny1, nx2, ny2) in boxes.items():
                    if nid in (e.src, e.dst):
                        continue
                    if sx1 < nx2 + 4 and sx2 > nx1 - 4 and sy1 < ny2 + 4 and sy2 > ny1 - 4:
                        issues.append(f"Edge '{e.src}->{e.dst}' cắt xuyên hoặc sượt quá sát node '{nid}'.")

            # 5. Chặn nhãn Guard đè lên bất kỳ node nào (kể cả src/dst) và lưu để kiểm Guard-vs-Guard
            gl = self._guard_layout(e, pts)
            if gl is not None:
                _, _, _, gx1, gy1, gx2, gy2 = gl
                if gx1 < self.margin + 2 or gx2 > self.total_w - self.margin - 2:
                    issues.append(f"Guard {e.guard!r} ({e.src}->{e.dst}) tràn ra ngoài khung sơ đồ.")
                for nid, (nx1, ny1, nx2, ny2) in boxes.items():
                    if gx1 < nx2 + 2 and gx2 > nx1 - 2 and gy1 < ny2 + 2 and gy2 > ny1 - 2:
                        issues.append(f"Guard {e.guard!r} ({e.src}->{e.dst}) đè lên node '{nid}'.")
                guard_boxes.append((f"{e.src}->{e.dst} {e.guard!r}", gx1, gy1, gx2, gy2))

        for i in range(len(guard_boxes)):
            lbl1, ax1, ay1, ax2, ay2 = guard_boxes[i]
            for j in range(i + 1, len(guard_boxes)):
                lbl2, bx1, by1, bx2, by2 = guard_boxes[j]
                if ax1 < bx2 and ax2 > bx1 and ay1 < by2 and ay2 > by1:
                    issues.append(f"Hai nhãn Guard đè lên nhau: {lbl1} và {lbl2}.")

        for key, outs in out_ports.items():
            if key in in_ports:
                issues.append(f"Xung đột cổng tại node '{key[0]}' phía '{key[1]}': vừa có cạnh vào {in_ports[key]} vừa có cạnh ra {outs}.")
        for (nid, dp), ins in in_ports.items():
            if len(ins) > 1 and self.nodes[nid].kind not in ("join",):
                issues.append(f"Node '{nid}' phía '{dp}' có {len(ins)} cạnh cùng đâm vào ({ins}); cần tách cổng hoặc qua nút Merge.")

        return issues

    def save_svg(self, path: str | Path, bottom_pad: float = 34.0, strict: bool = True) -> Path:
        issues = self.validate()
        if strict and issues:
            raise ValueError("Lỗi bố cục sơ đồ:\n- " + "\n- ".join(issues))
        p = Path(path)
        p.parent.mkdir(parents=True, exist_ok=True)
        p.write_text(self.render_svg(bottom_pad=bottom_pad), encoding="utf-8")
        return p
