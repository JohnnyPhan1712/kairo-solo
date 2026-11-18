// Đợt 26: Log in và Sign up hai bước như Atlassian (auth/login, auth/register). Bước email hỏi POST /login/check: Log in mà
// chưa có tài khoản thì sang Sign up, Sign up mà có rồi thì sang Log in, email đi theo.
import { api } from '../common/utils.js';

export default function register(Alpine) {
    Alpine.data('authSteps', ({ mode, check = true, step, email }) => ({
        step,
        email,
        busy: false,
        showPass: false,
        init() {
            // Log in?email=… (từ Sign up, link mời): đi tiếp ngay như khi bấm Continue
            if (mode === 'login' && step === 1 && email) this.next();
        },
        async next() {
            if (!this.$refs.email.reportValidity()) return;
            if (!check) return this.password(); // S3: tắt đăng ký thì không hỏi email có tài khoản chưa, đi thẳng bước mật khẩu
            this.busy = true;
            try {
                const { exists } = await api('POST', '/login/check', { email: this.email });
                if (exists !== (mode === 'login')) {
                    location.href = `/${mode === 'login' ? 'register' : 'login'}?` + new URLSearchParams({ email: this.email });
                    return;
                }
            } catch {
                // mạng lỗi hay hỏi quá nhiều lần: vẫn cho làm bước 2, POST /login, /register tự báo lỗi
            } finally {
                this.busy = false;
            }
            this.password();
        },
        password() {
            this.step = 2;
            this.$nextTick(() => this.$refs.next.focus());
        },
        edit() {
            this.step = 1;
            this.$nextTick(() => this.$refs.email.focus());
        },
    }));
}
