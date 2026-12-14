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

from bao_mat import bao_mat
from cac_lop import cac_lop
from dieu_huong import dieu_huong
from dong_bo_truc_tiep import dong_bo_truc_tiep
from kiem_thu_cicd import kiem_thu_cicd
from kien_truc import kien_truc
from luong_chinh import luong_chinh
from phan_ra_module import phan_ra_module
from quy_trinh_git import quy_trinh_git
from tong_quan import tong_quan
from trien_khai import trien_khai

JOBS = {
    "tong_quan": tong_quan,
    "kien_truc": kien_truc,
    "cac_lop": cac_lop,
    "dieu_huong": dieu_huong,
    "luong_chinh": luong_chinh,
    "phan_ra_module": phan_ra_module,
    "dong_bo_truc_tiep": dong_bo_truc_tiep,
    "trien_khai": trien_khai,
    "bao_mat": bao_mat,
    "kiem_thu_cicd": kiem_thu_cicd,
    "quy_trinh_git": quy_trinh_git,
}

if __name__ == "__main__":
    pick = sys.argv[1] if len(sys.argv) > 1 else ""
    for k, f in JOBS.items():
        if pick in k:
            f()
