# -*- coding: utf-8 -*-
"""A5 (Ch. 4): Sơ đồ quy trình kiểm thử và CI/CD. Ra chuong-4/quy-trinh-kiem-thu-cicd."""
from c4 import c4, cluster, edge
from chung import FONT, graph, render


def kiem_thu_cicd():
    s = c4("PR", "component", "Push / Pull Request", "GitHub", "Nhánh feat/*, fix/*, docs/*", 24)
    ci = c4("ST", "component", "Kiểm tra tĩnh & Bảo mật", "Pint, Larastan Lv5", "Kiểm định đặc tả, composer audit", 28)
    ci += c4("UT", "component", "Kiểm thử tự động Backend", "PHPUnit + MySQL", "889 test (7.122 assertions) + JsChecks", 28)
    ci += c4("E2", "component", "Kiểm thử trình duyệt & A11y", "Playwright + axe", "Vite build, 49 E2E (Desktop/Mobile, 0 lỗi WCAG A/AA)", 30)
    s += cluster("CI", "GitHub Actions CI (.github/workflows/ci.yml)", ci)
    s += f'  OK [label=<<B>Đạt hết?</B>>, shape=diamond, color="#000000", fontsize=11, fontname="{FONT}", penwidth=1.3, margin="0.10,0.06"];\n'
    s += c4("MG", "component", "Gộp nhánh main", "Git", "Mã nguồn sẵn sàng triển khai", 24)
    s += c4("DP", "container", "Triển khai tự động", "deploy/deploy.sh", "Bảo trì 503 → git pull → build → migrate → queue:restart → mở lại", 30)
    s += c4("UP", "ext", "Giám sát hoạt động", "kairo-mail.tech/up", "Xác nhận HTTP 200 & log", 24)

    for j in ("ST", "UT", "E2"):
        s += edge("PR", j) + edge(j, "OK")
    s += edge("OK", "PR", "[Lỗi → sửa lại]", dashed=True, extra="constraint=false")
    s += edge("OK", "MG", "[Đạt]") + edge("MG", "DP") + edge("DP", "UP")
    render(graph(s, rankdir="LR", extra="newrank=true; nodesep=0.38; ranksep=0.55;"), "van-hanh/quy-trinh-kiem-thu-cicd")


if __name__ == "__main__":
    kiem_thu_cicd()
