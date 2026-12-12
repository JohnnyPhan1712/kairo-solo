# -*- coding: utf-8 -*-
"""
Vẽ lại 5 sơ đồ kiến trúc, điều hướng, trạng thái của báo cáo (thay cho Mermaid cũ).

  python tools/so-do/ve_tat_ca.py            # vẽ cả 5
  python tools/so-do/ve_tat_ca.py kien       # chỉ sơ đồ có tên chứa chuỗi này
  python tools/so-do/kien_truc.py            # hoặc chạy thẳng từng script

Cần Graphviz `dot` (winget install Graphviz.Graphviz) và `npm ci` (site map ra PNG qua Playwright).
Đầu ra: docs/bao-cao/tai-nguyen/chuong-N/<ten>.svg và .png. Kiểu: đơn sắc trắng đen, phông Arial.
"""
import sys

from cac_lop import cac_lop
from dieu_huong import dieu_huong
from kien_truc import kien_truc
from tong_quan import tong_quan
from trang_thai import trang_thai

JOBS = {"tong_quan": tong_quan, "kien_truc": kien_truc, "cac_lop": cac_lop, "dieu_huong": dieu_huong, "trang_thai": trang_thai}

if __name__ == "__main__":
    pick = sys.argv[1] if len(sys.argv) > 1 else ""
    for k, f in JOBS.items():
        if pick in k:
            f()
