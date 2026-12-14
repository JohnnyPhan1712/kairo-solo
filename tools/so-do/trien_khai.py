# -*- coding: utf-8 -*-
"""A3 (Ch. 4): Sơ đồ triển khai hệ thống trên Azure VM (kairo-mail.tech). Ra van-hanh/so-do-trien-khai."""
from c4 import c4, cluster, edge
from chung import graph, render


def trien_khai():
    cl = c4("USR", "person", "Trình duyệt người dùng", "Desktop, Mobile", "")
    cl += c4("AI", "ext", "Ứng dụng MCP", "Claude, trợ lý AI", "")
    cl += c4("DNS", "ext", "DNS kairo-mail.tech", "A, MX, SPF, DKIM", "")

    vm = c4("FW", "component", "Tường lửa 2 lớp", "Azure NSG + UFW", "Chỉ mở cổng 22, 80, 443", 26)
    vm += c4("NGX", "container", "Nginx Reverse Proxy", "HTTPS Let's Encrypt", "client_max_body_size 110M, chặn .env/.git", 28)
    vm += c4("PHP", "container", "PHP 8.4-FPM", "Laravel 13", "Xử lý web, API, MCP, Webhook", 26)
    vm += c4("SQL", "db", "MySQL 8.0", "CSDL kairo", "39 bảng nghiệp vụ, jobs, OAuth", 26)
    vm += c4("FS", "db", "Kho tệp riêng tư", "storage/app/private", "Tệp đính kèm, âm thanh tạm", 26)
    vm += c4("Q", "component", "Queue Worker", "systemd: kairo-queue", "ProcessMeeting, PushGoogleCalendar, Mail", 28)
    vm += c4("CR", "component", "Cron định kỳ", "schedule:run & mysqldump", "Sao lưu 03:30 UTC, giữ 7 bản nén", 28)

    ext = c4("ICS", "ext", "Nguồn lịch .ics", "Moodle, lịch ngoài", "")
    ext += c4("GGL", "ext", "Google APIs", "Calendar, Meet, Drive", "")
    ext += c4("GEM", "ext", "Gemini AI API", "Chép lời & biên bản", "")
    ext += c4("MG", "ext", "Mailgun", "SMTP 587 & Inbound MIME", "")

    s = cl + cluster("VM", "Azure VM — Ubuntu 24.04 LTS (2 vCPU · 4 GB RAM · 28 GB SSD)", vm, "kairo-mail.tech").replace('labeljust="r"', 'labeljust="l"') + ext
    s += edge("USR", "FW", "HTTPS 443") + edge("AI", "FW", "OAuth 2.0 / MCP")
    s += edge("DNS", "FW", "Phân giải tên miền", dashed=True)
    s += edge("FW", "NGX") + edge("NGX", "PHP", "Unix socket")
    s += edge("PHP", "SQL", "SQL") + edge("PHP", "FS", "Đọc/ghi tệp")
    s += edge("Q", "PHP", "Xử lý job") + edge("CR", "PHP", "Mỗi phút") + edge("CR", "SQL", "Sao lưu hằng ngày", dashed=True)
    # Đặt 4 dịch vụ ngoài thẳng hàng bên phải, mũi tên không cắt nhau và không đè viền cụm
    s += edge("PHP", "ICS", "HTTP GET")
    s += edge("PHP", "GGL", "REST / OAuth 2.0", both=True)
    s += edge("PHP", "GEM", "HTTPS API")
    s += edge("PHP", "MG", "Gửi email", "SMTP TLS")
    s += edge("MG", "NGX", "POST webhook MIME")
    s += "  {rank=same; SQL; FS; ICS; GGL; GEM; MG;}\n"
    render(graph(s, rankdir="LR", extra="newrank=true; nodesep=0.45; ranksep=0.75;"), "van-hanh/so-do-trien-khai")


if __name__ == "__main__":
    trien_khai()
