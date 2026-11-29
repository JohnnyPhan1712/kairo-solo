// 2026-11-29: gắn tệp Google Drive bằng Google Picker (như "Upload from Google Drive" của Asana). Chỉ nạp thư viện của Google
// khi bấm lần đầu; chưa cho quyền Drive thì máy chủ trả 409 kèm URL xin quyền, quay về `back` (trang và việc đang mở).
let ready = null;

const script = (src) =>
    new Promise((ok, no) => {
        const s = document.createElement('script');
        s.src = src;
        s.onload = ok;
        s.onerror = () => no(new Error('Could not load Google Drive. Check your connection and try again.'));
        document.head.append(s);
    });

const loadPicker = () =>
    (ready ??= script('https://apis.google.com/js/api.js')
        .then(() => new Promise((ok, no) => window.gapi.load('picker', { callback: ok, onerror: () => no(new Error('Could not load Google Drive. Try again.')) })))
        .catch((e) => {
            ready = null;
            throw e;
        }));

/** Mở Picker, trả về [{ name, url }] (rỗng khi Hủy hoặc đang chuyển sang Google xin quyền). */
export async function pickDrive(back) {
    const res = await fetch('/google/drive-token?return=' + encodeURIComponent(back), { headers: { Accept: 'application/json' } });
    const body = await res.json().catch(() => ({}));
    if (res.status === 409 && body.connect) {
        location.href = body.connect;
        return [];
    }
    if (res.status === 401 || res.status === 419) throw new Error('Your session ended. Reload the page and try again.');
    if (!res.ok || !body.token) throw new Error(body.message || 'Could not open Google Drive. Try again.');
    await loadPicker();
    const g = window.google.picker;
    return new Promise((ok) => {
        new g.PickerBuilder()
            .addView(new g.DocsView(g.ViewId.DOCS).setIncludeFolders(true))
            .enableFeature(g.Feature.MULTISELECT_ENABLED)
            .setOAuthToken(body.token)
            .setDeveloperKey(body.apiKey)
            .setAppId(body.appId)
            .setCallback((d) => {
                if (d.action === g.Action.PICKED) ok(d.docs.map((x) => ({ name: x.name, url: x.url })));
                else if (d.action === g.Action.CANCEL) ok([]);
            })
            .build()
            .setVisible(true);
    });
}
