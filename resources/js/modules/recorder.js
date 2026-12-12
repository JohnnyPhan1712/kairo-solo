// 2026-11-26, Meeting bước 7: tự ghi âm trong trình duyệt (docs/agent/nghiep-vu/11-cuoc-hop.md, Q12–Q15).
// Âm thanh tab họp (getDisplayMedia) + micro trộn bằng AudioContext, MediaRecorder cắt đoạn 30 giây; mỗi đoạn gửi lên máy chủ
// theo thứ tự (part, seq). Mất mạng thì giữ đoạn trong bộ nhớ và gửi lại; tải lại trang thì "Continue recording" mở phần ghi mới.
import { api } from '../common/utils.js';

const MIME = 'audio/webm;codecs=opus';
const BITRATE = 32000; // giọng nói: 32 kbps ≈ 14 MB/giờ
const RETRY_MS = 5000;
const WARN_BEFORE = 300; // giây: báo trước khi chạm giới hạn 2 giờ
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const toast = (el, detail) => el.dispatchEvent(new CustomEvent('app-toast', { detail, bubbles: true }));

/** Trình duyệt ghi được âm thanh tab (Chrome, Edge trên máy tính). */
export const canRecordHere = () => !!(navigator.mediaDevices?.getDisplayMedia && window.MediaRecorder?.isTypeSupported?.(MIME));

/**
 * "Record now" và nút Record ở tab Upcoming: tạo meeting đang ghi rồi mở trang của nó (hộp xin phép tự mở). projectId: Record now ở
 * view Meetings của dự án; plannedId: Record ở Upcoming của dự án (cuộc họp đã lên lịch, BR11.11).
 */
export async function startMeeting(el, eventId = null, projectId = null, plannedId = null) {
    try {
        const { url } = await api('POST', '/meetings/record', { calendar_event_id: eventId, project_id: projectId ? Number(projectId) : null, project_meeting_id: plannedId });
        location.href = url;
    } catch (e) {
        toast(el, { kind: 'error', text: e.message });
    }
}

export default function register(Alpine) {
    Alpine.data('recordButton', () => ({ supported: canRecordHere(), start(eventId, projectId, plannedId) { return startMeeting(this.$root, eventId, projectId, plannedId); } }));

    // Thanh ghi âm trên trang meeting. m: dạng MeetingService::present (canRecord, recorded, maxSeconds, chunkSeconds)
    Alpine.data('recorder', (m) => {
        // Đối tượng trình duyệt giữ ngoài dữ liệu Alpine (proxy làm hỏng MediaRecorder, AudioContext)
        let rec = null;
        let ctx = null;
        let streams = [];
        let tick = null;
        let root = null; // phần tử của thanh ghi: start() chạy từ hộp xin phép vừa đóng thì $root không còn

        return {
            m,
            supported: canRecordHere(),
            ask: new URLSearchParams(location.search).has('record') && m.canRecord, // hộp xin phép (Q15)
            agreed: false,
            state: 'idle', // idle | recording | paused (chia sẻ bị dừng) | finishing
            elapsed: m.recorded,
            part: m.recorded ? null : 0, // trang mới chưa có đoạn nào: dùng phần 0; còn lại xin phần mới
            seq: 0,
            queue: [], // { part, seq, blob } chưa gửi được
            sending: false,
            offline: false,
            authLost: false,
            warned: false,

            init() {
                root = this.$el;
                addEventListener('beforeunload', (e) => {
                    if (this.state === 'recording' || this.queue.length) e.preventDefault();
                });
            },
            get clock() {
                const s = this.elapsed;
                return [Math.floor(s / 3600), Math.floor((s % 3600) / 60), s % 60].map((n) => String(n).padStart(2, '0')).join(':');
            },
            get pendingMinutes() {
                return Math.ceil((this.queue.length * m.chunkSeconds) / 60);
            },

            // Bấm "Start recording" trong hộp xin phép (cử chỉ người dùng: trình duyệt mới cho chọn tab)
            async start() {
                this.ask = false;
                let display = null;
                let mic = null;
                try {
                    display = await navigator.mediaDevices.getDisplayMedia({ video: true, audio: true, systemAudio: 'include', selfBrowserSurface: 'exclude' });
                } catch {
                    return toast(root, 'Recording did not start: no tab was shared');
                }
                if (!display.getAudioTracks().length && !confirm("You didn't share the tab's audio, so only your microphone is recorded. Continue?")) {
                    display.getTracks().forEach((t) => t.stop());
                    return;
                }
                try {
                    mic = await navigator.mediaDevices.getUserMedia({ audio: { echoCancellation: true, noiseSuppression: true } });
                } catch {
                    toast(root, 'Microphone blocked: only the tab audio is recorded');
                }
                if (!display.getAudioTracks().length && !mic) {
                    display.getTracks().forEach((t) => t.stop());
                    return toast(root, { kind: 'error', text: 'Kairo needs the tab audio or your microphone to record.' });
                }
                try {
                    if (this.part === null) this.part = (await api('POST', `/meetings/${m.id}/parts`)).part;
                } catch (e) {
                    [display, mic].forEach((s) => s?.getTracks().forEach((t) => t.stop()));
                    return toast(root, { kind: 'error', text: e.message });
                }
                this.seq = 0;
                streams = [display, mic].filter(Boolean);
                ctx = new AudioContext();
                const dest = ctx.createMediaStreamDestination();
                streams.forEach((s) => s.getAudioTracks().length && ctx.createMediaStreamSource(s).connect(dest));
                rec = new MediaRecorder(dest.stream, { mimeType: MIME, audioBitsPerSecond: BITRATE });
                const part = this.part; // pause() xóa this.part trước khi đoạn cuối tới
                rec.ondataavailable = (e) => {
                    if (!e.data.size) return;
                    this.queue.push({ part, seq: this.seq++, blob: e.data });
                    this.flush();
                };
                rec.onstop = () => this.release();
                // Dừng chia sẻ ở thanh của Chrome hoặc đóng tab họp: dừng ghi, hỏi Kết thúc hay Ghi tiếp
                display.getTracks().forEach((t) => t.addEventListener('ended', () => this.state === 'recording' && this.pause()));
                rec.start(m.chunkSeconds * 1000);
                this.state = 'recording';
                tick = setInterval(() => this.second(), 1000);
            },
            second() {
                this.elapsed++;
                if (!this.warned && this.elapsed >= m.maxSeconds - WARN_BEFORE) {
                    this.warned = true;
                    toast(root, 'Recording stops in 5 minutes (2-hour limit)');
                }
                if (this.elapsed >= m.maxSeconds) this.finish();
            },
            release() {
                clearInterval(tick);
                streams.forEach((s) => s.getTracks().forEach((t) => t.stop()));
                streams = [];
                ctx?.close();
                ctx = rec = null;
            },
            pause() {
                rec?.state === 'recording' && rec.stop(); // đoạn cuối vẫn được gửi
                this.state = 'paused';
                this.part = null; // ghi tiếp là phần mới (tệp WebM mới)
            },
            resume() {
                this.agreed = false;
                this.ask = true;
            },
            // Kết thúc: dừng ghi, chờ gửi hết đoạn, rồi máy chủ chép lời + viết biên bản
            async finish() {
                if (this.state === 'finishing') return;
                const wasRecording = rec?.state === 'recording';
                this.state = 'finishing';
                if (wasRecording) {
                    await new Promise((r) => {
                        rec.addEventListener('stop', r, { once: true });
                        rec.stop();
                    });
                }
                while (this.queue.length || this.sending) await sleep(500);
                try {
                    location.href = (await api('POST', `/meetings/${m.id}/finish`)).url;
                } catch (e) {
                    if (e.status === 403) return location.reload(); // đã kết thúc (lần trước mất phản hồi, hoặc cron): xem kết quả
                    this.state = 'paused';
                    toast(root, { kind: 'error', text: e.message });
                }
            },

            // Gửi lần lượt; máy chủ trả số đoạn kế tiếp nó chờ (đoạn trùng thì bỏ, Q14)
            async flush() {
                if (this.sending) return;
                this.sending = true;
                while (this.queue.length) {
                    const c = this.queue[0];
                    const fd = new FormData();
                    fd.append('part', c.part);
                    fd.append('seq', c.seq);
                    fd.append('chunk', c.blob, 'chunk.webm');
                    try {
                        const { next } = await api('POST', `/meetings/${m.id}/chunks`, fd);
                        this.offline = this.authLost = false;
                        this.queue = this.queue.filter((q) => q.part !== c.part || q.seq >= next);
                        if (next < c.seq && !this.queue.some((q) => q.part === c.part && q.seq === next)) {
                            // máy chủ chờ một đoạn đã không còn ở đây: không gửi lại được, bỏ phần còn lại của phần ghi này
                            toast(root, { kind: 'error', text: 'Part of the recording was lost. Stop and start a new recording part.' });
                            this.queue = this.queue.filter((q) => q.part !== c.part);
                        }
                    } catch (e) {
                        if (e.status === 422 || e.status === 403) { // hết giới hạn, meeting không còn ghi: dừng hẳn
                            toast(root, { kind: 'error', text: e.message });
                            this.queue = [];
                            rec?.state === 'recording' && rec.stop();
                            this.state = 'paused';
                            break;
                        }
                        this.authLost = e.status === 401 || e.status === 419;
                        this.offline = !this.authLost;
                        await sleep(RETRY_MS);
                    }
                }
                this.sending = false;
            },
        };
    });
}
