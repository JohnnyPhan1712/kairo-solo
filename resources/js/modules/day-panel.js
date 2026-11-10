// Ngăn Schedule ngày trên thanh trên (Đợt 8, như Super Productivity): kéo một việc từ bất kỳ view nào (List, Board,
// Calendar, Timeline, Planner...) thì gắn id việc vào dataTransfer, để lưới trong iframe của ngăn nhận và xếp giờ
// (planner.js, pl.grid.place). Việc lấy từ phạm vi Alpine của phần tử đang kéo (t, it.t hoặc r.t tùy view).
export default function register(Alpine) {
    document.addEventListener('dragstart', (e) => {
        const el = e.target.closest?.('[draggable="true"]');
        if (!el || !document.getElementById('day-panel')) return;
        let d;
        try {
            d = Alpine.$data(el);
        } catch {
            return;
        }
        const t = [d.t, d.it?.t, d.r?.t].find((x) => x && x.id && typeof x.title === 'string');
        if (t) e.dataTransfer.setData('application/x-kairo-task', String(t.id));
    });
}
