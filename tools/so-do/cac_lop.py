# -*- coding: utf-8 -*-
"""Hình 2.4, các lớp MVC trong ứng dụng Laravel: C4 mức Component. Ra chuong-2/cac-lop-mvc."""
from c4 import c4, cluster, edge
from chung import graph, render


def cac_lop():
    """Hình 2.4, C4 mức 3 (Component) của ứng dụng Laravel."""
    b = c4("B", "person", "Trình duyệt", "Blade, Alpine.js", "")
    b += c4("DB", "db", "MySQL 8", "", "37 bảng nghiệp vụ", 24)
    app = c4("R", "component", "Route", "routes/modules/*.php", "15 tệp", 26)
    app += c4("MW", "component", "Middleware", "", "auth, EnsureAccountActive, EnsurePasswordChanged, EnsureUserIsAdmin, NoStoreHtml", 30)
    app += c4("C", "component", "Controller", "46 lớp", "TaskController, TimeBlockController, MeetingController, TimesheetController...", 32)
    app += c4("V1", "component", "Kiểm tra đầu vào", "FormRequest, validate", "", 26)
    app += c4("P", "component", "Policy", "13 lớp", "TaskPolicy, ProjectPolicy, PagePolicy...", 28)
    app += c4("S", "component", "Service", "44 lớp", "TaskService, PlannerService, MeetingService, TimesheetService, AuditService...", 32)
    app += c4("M", "component", "Model", "34 lớp Eloquent", "trait Auditable", 24)
    app += c4("VW", "component", "View", "Blade", "shared/*, components/*", 24)
    app += c4("MCP", "component", "MCP Server", "app/Mcp/", "OAuth2 Passport, 42 Tool, 4 Prompt", 28)
    app += c4("J", "component", "Scheduler và Queue Jobs", "app/Jobs/", "Mailgun MIME webhook, Link iCal", 28)
    s = b + cluster("APP", "Ứng dụng Laravel 13", app, "Container")
    s += edge("B", "R", "Gửi request", "HTTP, CSRF") + edge("R", "MW") + edge("MW", "C")
    s += edge("C", "V1", "Kiểm tra") + edge("C", "P", "Phân quyền")
    s += edge("C", "S", "Gọi nghiệp vụ") + edge("S", "M") + edge("M", "DB", "Đọc, ghi", "SQL")
    s += edge("C", "VW", "Chọn view")
    s += edge("C", "B", "Trả HTML (qua View) hoặc JSON", dashed=True, extra="constraint=false")
    s += edge("MCP", "S") + edge("J", "S")
    s += "  {rank=same; C; P; V1; VW;}\n  {rank=same; S; MCP; J;}\n"
    render(graph(s, rankdir="TB", extra="newrank=true; nodesep=0.4; ranksep=0.8;"), "chuong-2/cac-lop-mvc")


if __name__ == "__main__":
    cac_lop()
