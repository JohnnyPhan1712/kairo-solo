# -*- coding: utf-8 -*-
"""A4 (Ch. 4): Sơ đồ kiến trúc bảo mật và xác thực đa kênh. Ra chuong-4/kien-truc-bao-mat."""
from c4 import c4, cluster, edge
from chung import graph, render


def bao_mat():
    ch = c4("C1", "person", "Trình duyệt Web", "Người dùng, Quản trị", "")
    ch += c4("C2", "ext", "Ứng dụng MCP", "Trợ lý AI", "")
    ch += c4("C3", "ext", "Mailgun Webhook", "Email gửi tới", "")
    ch += c4("C4", "ext", "Ứng dụng lịch & Upload", "iCal, tệp tạm", "")

    gate = c4("G1", "component", "Cổng Web", "Session + CSRF + RateLimit", "Băm bcrypt, EnsureAccountActive, NoStoreHtml", 30)
    gate += c4("G2", "component", "Cổng MCP", "OAuth 2.0 Passport", "Scope mcp:use, 120 lượt/phút, Confirm Token 2 bước", 30)
    gate += c4("G3", "component", "Cổng Email-to-Task", "HMAC-SHA256 + DKIM DNS", "Chống phát lại ≤300s, tự kiểm RSA-SHA256, idempotent", 30)
    gate += c4("G4", "component", "Cổng Token & URL ngoài", "hash_equals + Chống SSRF", "Token 40 hex iCal, Signed URL 1 lần, chặn IP nội bộ", 30)

    core = c4("POL", "component", "Phân quyền máy chủ", "13 lớp Policy + Middleware", "Kiểm vai trò Owner, Editor, Commenter, Viewer, Admin", 30)
    core += c4("VAL", "component", "Kiểm đầu vào & Chống tiêm", "FormRequest, Eloquent, Blade", "Parameter binding (SQLi), escape & Html::clean (XSS)", 30)
    core += c4("AUD", "component", "Lưu vết & Bảo vệ bí mật", "AuditService + Mã hóa", "audit_logs chỉ thêm, mã hóa token Google/.ics, ẩn stack trace", 30)

    db = c4("DB", "db", "MySQL 8 & Kho tệp", "nosniff, CSP sandbox", "")

    s = ch + cluster("GATES", "Lớp xác thực theo kênh vào", gate) + cluster("CORE", "Lớp bảo vệ nghiệp vụ dùng chung", core) + db
    s += edge("C1", "G1") + edge("C2", "G2") + edge("C3", "G3") + edge("C4", "G4")
    for g in ("G1", "G2", "G3", "G4"):
        s += edge(g, "POL")
    s += edge("POL", "VAL") + edge("VAL", "AUD") + edge("AUD", "DB")
    render(graph(s, rankdir="LR", extra="newrank=true; nodesep=0.35; ranksep=0.55;"), "van-hanh/kien-truc-bao-mat")


if __name__ == "__main__":
    bao_mat()
