# -*- coding: utf-8 -*-
"""A6 (Ch. 5): Sơ đồ quy trình Git và nhánh phát triển (Hình 5.1). Ra chuong-5/quy-trinh-git."""
from c4 import c4, edge
from chung import FONT, graph, render


def quy_trinh_git():
    s = c4("MN", "component", "Nhánh main", "Luôn ổn định", "Sẵn sàng triển khai", 22)
    s += c4("BR", "component", "Tách nhánh riêng", "feat/* · fix/* · docs/*", "Mỗi chức năng / lỗi một nhánh", 24)
    s += c4("DV", "component", "Phát triển & Đồng bộ tài liệu", "Commit rõ ngữ cảnh", "Cập nhật đặc tả, ERD, không commit .env", 26)
    s += c4("LC", "component", "Kiểm định cục bộ", "Pint · Larastan · Test", "Kiểm đặc tả, PHPUnit, Playwright E2E", 26)
    s += c4("PR", "component", "Pull Request & Review", "GitHub + CI", "Thành viên duyệt & GitHub Actions đạt", 26)
    s += f'  OK [label=<<B>Đạt?</B>>, shape=diamond, color="#000000", fontsize=11, fontname="{FONT}", penwidth=1.3, margin="0.10,0.06"];\n'
    s += c4("MR", "component", "Gộp vào main", "Xóa nhánh cũ", "Cập nhật tiến độ & triển khai", 24)

    s += edge("MN", "BR", "git checkout -b") + edge("BR", "DV") + edge("DV", "LC") + edge("LC", "PR") + edge("PR", "OK")
    s += edge("OK", "DV", "[Cần sửa]", dashed=True, extra="constraint=false")
    s += edge("OK", "MR", "[Duyệt]") + edge("MR", "MN", "vòng tiếp theo", dashed=True, extra="constraint=false")
    render(graph(s, rankdir="LR", extra="newrank=true; nodesep=0.4; ranksep=0.5;"), "van-hanh/quy-trinh-git")


if __name__ == "__main__":
    quy_trinh_git()
