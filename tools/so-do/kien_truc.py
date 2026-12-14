# -*- coding: utf-8 -*-
"""Hình 2.3, kiến trúc tổng thể: C4 mức Container. Ra chuong-2/kien-truc-tong-the."""
from c4 import c4, cluster, edge
from chung import graph, render


def kien_truc():
    """Hình 2.3, C4 mức 2 (Container)."""
    b = c4("B", "person", "Người dùng", "", "Sinh viên, nhóm đồ án")
    b += c4("MCPC", "ext", "Ứng dụng MCP", "Claude, trợ lý AI", "")
    b += c4("ICS", "ext", "Máy chủ nguồn .ics", "Moodle, lịch trường", "")
    b += c4("GGL", "ext", "Google APIs", "Calendar, Meet, Drive Picker", "")
    b += c4("GEM", "ext", "Gemini AI API", "", "Biên bản họp và gợi ý việc")
    b += c4("MG", "ext", "Mailgun", "", "Nhận thư vào, gửi thư ra")
    b += c4("CAL", "ext", "Ứng dụng lịch ngoài", "", "Đăng ký link iCal kế hoạch")
    dev = c4("SPA", "container", "Giao diện web", "Blade, Tailwind CSS 4, Alpine.js", "FullCalendar, Tiptap, KaTeX", 34)
    sv = c4("W", "container", "Máy chủ web", "Nginx, PHP-FPM 8.4", "HTTPS Let's Encrypt", 30)
    sv += c4("L", "container", "Ứng dụng Laravel 13", "PHP", "Route, Middleware, Controller hoặc MCP, Policy, Service, Model", 34)
    sv += c4("D", "db", "MySQL 8.0", "Cơ sở dữ liệu", "39 bảng nghiệp vụ, jobs, OAuth Passport", 26)
    sv += c4("F", "db", "Kho tệp đính kèm", "Ổ đĩa local riêng tư", "", 26)
    sv += c4("Q", "container", "Queue worker", "kairo-queue.service", "Xử lý job nền", 26)
    sv += c4("S", "container", "Scheduler", "cron, schedule:run, mysqldump", "Chạy định kỳ", 26)
    s = b + cluster("DEV", "Trình duyệt của người dùng", dev, "Desktop, Mobile") + cluster("SV", "Máy chủ ứng dụng", sv, "Ubuntu 24.04, Azure VM")
    s += edge("B", "SPA", "Dùng") + edge("SPA", "W", "Gửi request", "HTTPS") + edge("MCPC", "W", "Gọi 47 tool", "OAuth 2.0, JSON-RPC")
    s += edge("W", "L", "Chuyển request", "FastCGI")
    s += edge("L", "D", "Đọc, ghi", "SQL") + edge("L", "F", "Đọc, ghi tệp")
    s += edge("Q", "L", "Chạy job") + edge("S", "L", "Gọi lệnh định kỳ")
    s += edge("L", "ICS", "Nạp lịch, chống SSRF", "HTTP GET")
    s += edge("L", "GGL", "Đồng bộ hai chiều", "REST, OAuth 2.0", both=True)
    s += edge("L", "GEM", "Tạo biên bản", "HTTPS API")
    s += edge("MG", "W", "Thư tới, tự kiểm DKIM", "POST webhook MIME")
    s += edge("L", "MG", "Gửi thư qua hàng đợi", "SMTP")
    s += edge("CAL", "W", "Lấy lịch kế hoạch", "GET /calendar/{token}.ics")
    render(graph(s, extra="newrank=true;"), "kien-truc/kien-truc-tong-the")


if __name__ == "__main__":
    kien_truc()
