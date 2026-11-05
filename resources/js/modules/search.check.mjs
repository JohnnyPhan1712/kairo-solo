// Run: node resources/js/modules/search.check.mjs
// Ô tìm kiếm thanh trên: dòng dự án phải có tên (API trả `name`, giao diện in `title`).
import assert from 'node:assert/strict';
import register from './search.js';

let make;
register({ data: (name, fn) => (make = fn) });
const box = make();
box.tasks = [{ id: 3, title: 'Draw the ERD', place: 'IS207' }];
box.projects = [{ id: 1, name: 'IS207 Course project', url: '/projects/1' }];

const [tasks, projects] = box.groups;
assert.deepEqual([tasks.label, projects.label], ['Tasks', 'Projects']);
assert.equal(tasks.rows[0].title, 'Draw the ERD');
assert.equal(projects.rows[0].title, 'IS207 Course project');
assert.equal(box.sub(projects.rows[0]), 'Project');
assert.deepEqual(box.flat.map((r) => r.i), [0, 1]);
console.log('search.check: ok');
