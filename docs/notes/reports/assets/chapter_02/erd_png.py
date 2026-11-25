# Xuất erd.png từ docs/erd.dbml (nguồn duy nhất của ERD): dbml -> PlantUML (giữ kiểu ảnh cũ: nhóm tô màu, <<PK>>/<<FK>>,
# * là NOT NULL) -> tools/plantuml.jar. Chạy ở gốc dự án: python docs/notes/reports/assets/chapter_02/erd_png.py [đường dẫn java]
import re
import subprocess
import sys
import tempfile
from pathlib import Path

HERE = Path(__file__).parent
ROOT = HERE.parents[4]  # gốc dự án (assets/chapter_02 nằm trong docs/notes/reports)
JAVA = sys.argv[1] if len(sys.argv) > 1 else r'C:\Program Files\Eclipse Adoptium\jdk-21.0.12.101-hotspot\bin\java.exe'
NAMES = {'tai_khoan': 'Tài khoản', 'du_an': 'Dự án', 'viec': 'Việc', 'to_chuc_viec': 'Tổ chức việc và mẫu',
         'tai_lieu': 'Tài liệu', 'lich_va_email': 'Lịch và email', 'lich_su': 'Nhật ký'}

src = re.sub(r"note:\s*'(?:[^'\\]|\\.)*'", '', (ROOT / 'docs' / 'erd.dbml').read_text(encoding='utf-8'))  # note có thể chứa [ ] ,
tables = {m[1]: m[2] for m in re.finditer(r'^Table (\w+) \{\n(.*?)^\}', src, re.M | re.S)}
groups = [(m[1], m[2], m[3].split()) for m in re.finditer(r'^TableGroup (\w+) \[color: (#\w+)\] \{(.*?)\}', src, re.M | re.S)]
refs = re.findall(r'^Ref: (\w+)\.(\w+) ([<>-]) (\w+)\.(\w+)', src, re.M)
fks = {(a, c) for a, c, *_ in refs}
missing = set(tables) - {t for _, _, ts in groups for t in ts}
assert not missing, f'bảng chưa thuộc TableGroup nào: {missing}'


def entity(name):
    keys, rows = [], []
    for line in tables[name].splitlines():
        m = re.match(r'\s+(\w+) ([\w()]+)(?: \[(.*)\])?\s*$', line)
        if not m or m[1] in ('Note', 'created_at', 'updated_at'):  # chú thích Hình 2.2: sơ đồ bỏ cột thời điểm tạo, sửa
            continue
        col, typ, opts = m[1], m[2], m[3] or ''
        pk = re.search(r'\bpk\b', opts)
        tag = ' <<PK>>' if pk else ' <<FK>>' if (name, col) in fks else ''
        (keys if pk else rows).append(f"    {'*' if pk or 'not null' in opts else ''}{col} : {typ}{tag}")
    return f'  entity {name} {{\n' + '\n'.join(keys + ['    --'] + rows) + '\n  }'


out = ['@startuml erd', '!pragma layout smetana', 'skinparam linetype ortho', 'skinparam dpi 110',
       'skinparam defaultFontSize 12', 'skinparam shadowing false', 'skinparam nodesep 40', 'skinparam ranksep 60',
       'hide circle', 'skinparam packageStyle rectangle', 'skinparam entity {', '  BackgroundColor White', '}', '']
for key, color, ts in groups:
    out += [f'package "{NAMES[key]}" {color} {{'] + [entity(t) for t in ts] + ['}']
for a, _, kind, b, _ in refs:
    out.append(f'{a} |o--o| {b}' if kind == '-' else f'{a} }}o--|| {b}' if kind == '>' else f'{b} }}o--|| {a}')
out.append('@enduml')

with tempfile.TemporaryDirectory() as tmp:
    puml = Path(tmp) / 'erd.puml'
    puml.write_text('\n'.join(out), encoding='utf-8')
    subprocess.run([JAVA, '-DPLANTUML_LIMIT_SIZE=16384', '-jar', str(ROOT / 'tools/plantuml.jar'), '-charset', 'UTF-8', '-tpng', '-o', str(HERE.resolve()), str(puml)], check=True)
print(f'{len(tables)} bảng, {len(refs)} quan hệ -> {HERE / "erd.png"}')
