// Shared task state and the components that edit it. The "tasks" store is filled from MyTasksService::state()
// (window.taskState, written by the page), so the detail panel, My tasks and the project views all read
// the same tasks and an edit made in one place shows up in the others.
// Đợt 20: mã nằm trong resources/js/tasks/ (store, Planner, thành phần nhỏ, taskView và các tab của nó); file này chỉ đăng ký.
import registerStore from './tasks/store.js';
import registerPlanner from './tasks/planner-store.js';
import registerWidgets from './tasks/widgets.js';
import registerTime from './tasks/time-entries.js';
import registerBudget from './tasks/view-budget.js';
import registerDashTime from './tasks/view-time.js';
import registerView from './tasks/view.js';

export default function register(Alpine) {
    const cfg = window.taskState || { me: '', now: new Date().toISOString(), tasks: [], blocks: [], projects: [], fields: [], library: [], pages: [], myFiles: [] };
    registerStore(Alpine, cfg);
    registerPlanner(Alpine);
    registerWidgets(Alpine);
    registerTime(Alpine);
    registerDashTime(Alpine);
    registerBudget(Alpine);
    registerView(Alpine, cfg);
}
