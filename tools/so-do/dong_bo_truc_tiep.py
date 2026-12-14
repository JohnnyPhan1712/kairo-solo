# -*- coding: utf-8 -*-
"""B1 (Ch. 3): Sơ đồ cơ chế Đồng bộ trực tiếp 3 tầng (Zero-Config Live Sync). Ra chuong-3/dong-bo-truc-tiep-3-tang."""
from c4 import c4, cluster, edge
from chung import graph, render


def dong_bo_truc_tiep():
    t1 = c4("ACT", "component", "Thao tác trên giao diện", "Alpine.js, fetch()", "Sửa việc, Share, Settings, đổi tên dự án", 30)
    t1 += c4("STO", "component", "Cập nhật Store tức thì", "Tầng 1 · Trong cùng tab", "Cập nhật trạng thái cục bộ, không F5", 30)
    t2 = c4("BC", "component", "BroadcastChannel('kairo-sync')", "Tầng 2 · Cùng trình duyệt", "Phát sự kiện đồng bộ tức thì sang các tab khác và iframe Today's schedule", 34)
    t2 += c4("TAB", "component", "Tab khác & Ngăn Schedule", "Trình duyệt người dùng", "Nhận thông điệp và làm mới vùng bị ảnh hưởng", 30)
    t3 = c4("SRV", "container", "SyncService (Laravel)", "Tầng 3 · Đa thiết bị", "Gom 1 UPSERT cuối request/job/cron, gắn header X-Sync-Stamps tránh tự tải lại", 34)
    t3 += c4("DB", "db", "sync_stamps", "MySQL 8", "scope (PK), version, updated_at", 26)
    t3 += c4("PLS", "component", "GET /sync/pulse", "Nền 5s/15s + khi mở lại tab", "Kiểm quyền Policy, bỏ qua đếm Inbox khi chưa đổi, dừng khi ẩn tab", 34)
    t3 += c4("OTH", "person", "Thiết bị / Thành viên khác", "Trình duyệt", "Tự làm mới an toàn, không ghi đè ô đang nhập hay kéo thả", 32)

    s = cluster("L1", "Tầng 1 — Cùng tab", t1)
    s += cluster("L2", "Tầng 2 — Đa tab & iframe", t2)
    s += cluster("L3", "Tầng 3 — Đa thiết bị (Zero-Config)", t3)
    s += edge("ACT", "STO", "Phản hồi ngay")
    s += edge("ACT", "BC", "Phát tín hiệu") + edge("BC", "TAB", "Đồng bộ tức thì")
    s += edge("ACT", "SRV", "HTTP JSON + X-Sync-Stamps")
    s += edge("SRV", "DB", "UPSERT mốc version")
    s += edge("OTH", "PLS", "Hỏi mốc định kỳ") + edge("PLS", "DB", "So sánh version")
    s += edge("PLS", "OTH", "Trả phạm vi đã đổi", dashed=True)
    render(graph(s, rankdir="LR", extra="newrank=true; nodesep=0.4; ranksep=0.65;"), "kien-truc/dong-bo-truc-tiep-3-tang")


if __name__ == "__main__":
    dong_bo_truc_tiep()
