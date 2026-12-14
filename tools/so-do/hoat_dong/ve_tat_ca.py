# -*- coding: utf-8 -*-
"""
Sinh và kiểm định trọn bộ 75 Sơ đồ Hoạt động (UML 2.5 StarUML) cho Kairo.
Đầu ra: docs/bao-cao/tai-nguyen/hoat-dong/<UCmm.nn_...>.svg và .png (2x qua Playwright).

Cách chạy:
  python tools/so-do/hoat_dong/ve_tat_ca.py              # Vẽ toàn bộ nhóm đã có
  python tools/so-do/hoat_dong/ve_tat_ca.py nhom_ab      # Vẽ riêng 1 nhóm (nhom_ab, nhom_c, nhom_d, nhom_e)
  python tools/so-do/hoat_dong/ve_tat_ca.py UC01.01      # Vẽ lọc theo mã UC
  python tools/so-do/hoat_dong/ve_tat_ca.py --no-png     # Chỉ sinh + kiểm tra SVG
"""

from __future__ import annotations

import importlib
import subprocess
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parents[3]
ENGINE_DIR = ROOT / "tools" / "so-do"
if str(ENGINE_DIR) not in sys.path:
    sys.path.insert(0, str(ENGINE_DIR))

OUT_DIR = ROOT / "docs" / "bao-cao" / "tai-nguyen" / "hoat-dong"
RENDER_SCRIPT = ROOT / "tools" / "so-do" / "render_png.mjs"
GROUPS = ["nhom_ab", "nhom_c", "nhom_d", "nhom_e"]


def load_builders(filters: list[str]) -> dict[str, callable]:
    builders: dict[str, callable] = {}
    for g in GROUPS:
        if filters and any(f in GROUPS for f in filters) and g not in filters:
            continue
        try:
            mod = importlib.import_module(f"hoat_dong.{g}")
        except ModuleNotFoundError:
            continue
        reg = getattr(mod, "DIAGRAMS", {})
        for key, fn in reg.items():
            name = f"{key[0]}_{key[1]}" if isinstance(key, tuple) else key
            uc_filters = [f for f in filters if f not in GROUPS]
            if uc_filters and not any(f.lower() in name.lower() for f in uc_filters):
                continue
            builders[name] = fn
    return builders


def main() -> int:
    args = [a for a in sys.argv[1:] if not a.startswith("--")]
    no_png = "--no-png" in sys.argv[1:]

    builders = load_builders(args)
    if not builders:
        print("Không tìm thấy sơ đồ khớp bộ lọc.")
        return 1

    OUT_DIR.mkdir(parents=True, exist_ok=True)
    svg_paths: list[Path] = []
    errors: list[tuple[str, list[str]]] = []

    for name, fn in sorted(builders.items()):
        diagram = fn()
        issues = diagram.validate()
        if issues:
            errors.append((name, issues))
            continue
        svg_path = OUT_DIR / f"{name}.svg"
        diagram.save_svg(svg_path, strict=False)
        svg_paths.append(svg_path)

    if errors:
        print(f"PHÁT HIỆN LỖI BỐ CỤC Ở {len(errors)}/{len(builders)} SƠ ĐỒ:")
        for name, iss in errors:
            print(f"\n[{name}]")
            for item in iss:
                print(f"  - {item}")
        return 2

    print(f"OK validate: {len(svg_paths)}/{len(builders)} sơ đồ đạt 0 lỗi hình học/UML.")

    if not no_png and svg_paths:
        # Render theo lô 25 file/lần để giữ lệnh ngắn gọn và nhanh
        batch_size = 25
        for i in range(0, len(svg_paths), batch_size):
            batch = [str(p) for p in svg_paths[i : i + batch_size]]
            proc = subprocess.run(["node", str(RENDER_SCRIPT), *batch], cwd=str(ROOT), check=False)
            if proc.returncode != 0:
                print(f"Lỗi render PNG ở lô {i // batch_size + 1} (exit {proc.returncode}).")
                return proc.returncode
        print(f"OK render PNG 2x: {len(svg_paths)} tệp tại {OUT_DIR}")

    return 0


if __name__ == "__main__":
    raise SystemExit(main())
