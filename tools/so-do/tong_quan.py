# -*- coding: utf-8 -*-
"""Hình 1.1, tổng quan hệ thống: C4 mức Context kèm các phân hệ chính. Ra chuong-1/tong-quan-he-thong."""
from c4 import c4, cluster, edge
from chung import graph, render


def tong_quan():
    """Hình 1.1, C4 mức 1 (System Context) kèm các phân hệ chính của Kairo."""
    b = c4("U", "person", "Sinh viên, nhóm đồ án", "Người dùng", "Quản lý việc, lên kế hoạch ngày, theo dõi giờ và chi phí")
    b += c4("AI", "ext", "Trợ lý AI", "Claude, MCP client", "Đọc và ghi dữ liệu thay người dùng")
    b += c4("ICS", "ext", "Nguồn lịch .ics", "Moodle, Coursera...", "Hạn nộp bài, lịch học")
    b += c4("MAIL", "ext", "Email chuyển tiếp", "Mailgun, DKIM", "Thư gửi tới địa chỉ riêng của người dùng")
    b += c4("GIN", "ext", "Google Calendar và Meet", "Google APIs", "Lịch bận, bản chép lời cuộc họp")
    b += c4("GOUT", "ext", "Ứng dụng lịch ngoài", "Google Calendar, Apple, Outlook", "Nhận kế hoạch qua link iCal")
    b += c4("GEM", "ext", "Gemini AI", "Gemini API", "Tạo biên bản họp và gợi ý việc")
    body = ""
    body += c4("MT", "container", "My tasks và Dự án", "", "List, Board, Gantt, Calendar, Workload, Documents, Meetings; việc được giao và Import CSV")
    body += c4("IN", "container", "Inbox", "", "Activity, @Mention, Bookmarks")
    body += c4("PL", "container", "Planner", "", "Kế hoạch theo ngày")
    body += c4("SC", "container", "Schedule 24 giờ", "", "Khối giờ, tránh giờ bận")
    body += c4("TS", "container", "Thực hiện và Chi phí", "", "Timer, Time tracking, Budget, Timesheets")
    body += c4("DN", "container", "Hoàn thành", "", "Dashboard, Audit, Contribution")
    body += edge("MT", "PL") + edge("PL", "SC") + edge("SC", "TS") + edge("TS", "DN") + edge("MT", "IN", dashed=True)
    s = b + cluster("K", "Hệ thống Kairo", body, "Software System")
    s += edge("U", "MT", "Dùng qua trình duyệt", "HTTPS")
    s += edge("AI", "MT", "Đọc, ghi việc", "MCP, OAuth 2.0")
    s += edge("ICS", "MT", "Nạp việc theo lịch", "HTTP GET")
    s += edge("MAIL", "MT", "Biến thư thành việc", "Webhook MIME")
    s += edge("GIN", "MT", "Nạp bản chép lời", "REST, OAuth 2.0")
    s += edge("GIN", "SC", "Giờ bận", "REST, OAuth 2.0")
    s += edge("SC", "GOUT", "Đồng bộ kế hoạch", "iCal, REST")
    s += edge("MT", "GEM", "Biên bản và gợi ý việc", "HTTPS")
    s += "  {rank=same; U; AI; ICS; MAIL; GIN;}\n  {rank=same; MT; IN;}\n  {rank=same; PL; GEM;}\n  {rank=same; SC; GOUT;}\n"
    render(graph(s, rankdir="TB", extra="newrank=true; nodesep=0.5; ranksep=0.7;"), "kien-truc/tong-quan-he-thong")


if __name__ == "__main__":
    tong_quan()
