// Run: node resources/js/modules/search.check.mjs
// Ô tìm kiếm thanh trên: dòng dự án, người phải có tên (API trả `name`, giao diện in `title`); Đợt 26: nhóm People,
// "Show more" sau 5 dòng, Recents khi chưa gõ, tô đậm phần khớp.
import assert from 'node:assert/strict';
import register from './search.js';

let make;
register({ data: (name, fn) => (make = fn) });
const box = make();
box.q = 'erd';
box.res = {
    tasks: [{ id: 3, title: 'Draw the ERD', place: 'IS207' }],
    projects: [{ id: 1, name: 'IS207 Course project', url: '/projects/1' }],
    people: [{ id: 7, name: 'Lan', email: 'lan@kairo.test' }],
};

const [tasks, projects, people] = box.groups;
assert.deepEqual([tasks.label, projects.label, people.label], ['Tasks', 'Projects', 'People']);
assert.equal(tasks.rows[0].title, 'Draw the ERD');
assert.equal(projects.rows[0].title, 'IS207 Course project');
assert.equal(box.sub(projects.rows[0]), 'Project');
assert.equal(people.rows[0].place, 'lan@kairo.test');
assert.deepEqual(box.flat.map((r) => r.i), [0, 1, 2]);
assert.deepEqual(box.parts('Draw the ERD'), [{ t: 'Draw the ', b: false }, { t: 'ERD', b: true }]);

box.res.tasks = Array.from({ length: 6 }, (_, i) => ({ id: i + 10, title: 'Task ' + i }));
assert.equal(box.groups[0].rows.length, 5);
assert.equal(box.groups[0].more, 'Show more tasks');

box.q = '';
box.recents = [{ type: 'project', id: 1, title: 'IS207 Course project', sub: 'Project', url: '/projects/1' }];
assert.deepEqual(box.groups.map((g) => g.label), ['Recents']);

// Chip chưa gõ chữ: không hiện Recents mà hiện danh sách của loại đó (máy chủ trả), việc là "My open tasks"
box.chip = 'projects';
assert.equal(box.searching, true);
box.res = { tasks: [], projects: [], people: [] };
assert.deepEqual(box.groups, []);
assert.equal(box.msg, 'No projects yet');
box.chip = 'tasks';
box.res.tasks = [{ id: 3, title: 'Draw the ERD', place: 'IS207' }];
assert.deepEqual(box.groups.map((g) => g.label), ['My open tasks']);
// Gõ 1 ký tự đã là tìm
box.chip = '';
box.q = 'e';
assert.equal(box.searching, true);
console.log('search.check: ok');
