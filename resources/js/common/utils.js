// Small pure helpers every module may import (shared file, owner: Phát). Copied from tasks.js,
// which stays untouched; `now` is a parameter here because the real app has no fixed "now".
export const pad = (n) => String(n).padStart(2, '0');
// The color of a person's avatar (0-13, .avatar[data-av]), from their name like the PHP side (components/avatar.blade.php):
// everyone sees the same person in the same color without storing it.
export const avIndex = (name) => {
    let h = 0;
    for (const ch of String(name || '')) h = (h * 31 + ch.codePointAt(0)) % 9973;
    return h % 14;
};
export const iso = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
export const stamp = (d) => `${iso(d)}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
export const MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
export const WEEKDAYS = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
export const DAY = 864e5;
// Gộp object mà không gọi getter: spread {...p} sẽ chép giá trị getter thay vì chính getter.
export const mix = (o, ...more) => {
    for (const p of more) Object.defineProperties(o, Object.getOwnPropertyDescriptors(p));
    return o;
};
// 'YYYY-MM-DD' <-> a whole day number (UTC, so the gap between two dates is always a whole number of days).
export const dayNum = (s) => Date.UTC(+s.slice(0, 4), +s.slice(5, 7) - 1, +s.slice(8, 10)) / DAY;
export const dayIso = (n) => new Date(n * DAY).toISOString().slice(0, 10);
// Đợt 25, Settings › Display: tuần bắt đầu thứ Hai (1, mặc định) hoặc Chủ nhật (0). mondayOf trả ngày đầu tuần đó.
export const weekStart = () => (globalThis.kairoPrefs?.weekStart === 0 ? 0 : 1);
export const mondayOf = (d) => {
    const m = new Date(d.getFullYear(), d.getMonth(), d.getDate());
    m.setDate(m.getDate() - ((m.getDay() - weekStart() + 7) % 7));
    return m;
};
// "Oct 24, 17:00" (the year only when it is not this year), the style of the Due date column.
export const fmtDue = (due, now = new Date()) => {
    if (!due) return '';
    const [d, time] = due.split('T');
    const [y, m, day] = d.split('-').map(Number);
    return `${MONTHS[m - 1].slice(0, 3)} ${day}${y === now.getFullYear() ? '' : ' ' + y}${time ? ', ' + time : ''}`;
};

// A web address someone typed, as an absolute http(s) URL, or '' when it is not one. Links are only ever made from this,
// so an href can never run javascript:.
export const webUrl = (s) => {
    s = (s || '').trim();
    try {
        const u = new URL(/^[a-z][a-z\d+.-]*:\/\//i.test(s) ? s : 'https://' + s);
        return s && /^https?:$/.test(u.protocol) && u.hostname.includes('.') ? u.href : '';
    } catch {
        return '';
    }
};
// What an attachment is, for its icon and the Documents filters: image, pdf, file (any other file) or link.
export const fileKind = (a) => (a.kind === 'link' ? 'link' : /\.(png|jpe?g|gif|webp|avif|svg)$/i.test(a.name) ? 'image' : /\.pdf$/i.test(a.name) ? 'pdf' : 'file');
export const fmtSize = (n) => (n < 1024 ? n + ' B' : n < 1048576 ? Math.round(n / 1024) + ' KB' : (n / 1048576).toFixed(1) + ' MB');

// Where an open task stands in the plan, from its time blocks ({ start, end } as Dates). Schedule, My tasks and the
// Dashboard share this one rule (BR06.07): `ahead` is the next block that has not ended yet (it may be under way); a task
// is `missed` when every block has ended, and the miss is the last one.
export const planOf = (blocks, now) => {
    const ahead = blocks.filter((b) => b.end > now).sort((a, b) => a.start - b.start)[0] || null;
    const ended = blocks.filter((b) => b.end <= now).sort((a, b) => b.end - a.end)[0] || null;
    return { ahead, missed: ahead ? null : ended };
};

// fetch() to a route of the app: JSON in and out, CSRF token from the page; a failed request throws with the
// server's message (a 422 names what is wrong, a 403 why it is not allowed) so callers can show it in a toast.
// Rà soát L3: request gửi trong keepAlive(fn) (lúc pagehide) dùng keepalive để trình duyệt gửi nốt khi trang đóng.
// ponytail: chỉ các request fn gọi ngay (trước await đầu tiên) được keepalive; trang đã đóng thì phần sau không chạy nữa.
let keep = false;
export const keepAlive = (fn) => {
    keep = true;
    try {
        return fn();
    } finally {
        keep = false;
    }
};

export async function api(method, url, body) {
    const form = body instanceof FormData;
    const res = await fetch(url, {
        method,
        cache: 'no-store',
        keepalive: keep && !form,
        headers: { ...(form ? {} : { 'Content-Type': 'application/json' }), Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content },
        body: body === undefined ? undefined : form ? body : JSON.stringify(body),
    });
    const data = await res.json().catch(() => ({}));
    // errors: lỗi theo từng ô của ValidationException (422), để form hiện lỗi tại ô
    if (!res.ok) throw Object.assign(new Error(data.message || 'Something went wrong. Check your connection and try again.'), { errors: data.errors, status: res.status, data });
    if (method && method.toUpperCase() !== 'GET') {
        window.kairoSync?.ackResponse?.(res);
        window.kairoSync?.notifyWrite(method.toUpperCase(), url, data);
    }
    return data;
}
