{{-- IMPORT CSV (UC21, FR20, BR18): a dialog opened from Options of a project view (decision 2026-10-28), like Notion's:
     the steps on the left, the rows on the right. POST /projects/{project}/import returns the preview (nothing written),
     POST .../import/confirm writes the valid rows as one batch. The mock parses the CSV in the browser so every check can
     be tried; the app (window.taskSync) sends the file or the pasted rows to the server, which reads them and checks every
     row, so the preview shows the server's answer. Sits inside taskView (project). --}}
@php
    use App\Support\MockData;
    $people = collect(MockData::members())->map(fn ($m) => ['name' => $m['name'], 'email' => $m['email'], 'viewer' => $m['role'] === 'viewer'])->values();
    $sample = "Title,Assignee,Due date,Section,Description,Story points\n"
        . "Write test cases for login,huy.le@example.edu,2026-11-02,Testing,,3\n"
        . "Prepare final slides,lan.pham@example.edu,05/11/2026 17:00,Untitled section,\"For the defense, 10 minutes\",2\n"
        . "Database backup script,an.vo@example.edu,2026-11-04,,,1\n"
        . ",minh.tran@example.edu,2026-11-05,,,1\n"
        . "Deploy to hosting,khoa.nguyen@gmail.com,2026-11-06,Testing,,5\n"
        . "Fix navbar on mobile,huy.le@example.edu,31/11/2026,,,2\n"
        . "Code review round 2,lan.pham@example.edu,2026-11-08,Review,,-1\n"
        . "Write the user guide,minh.tran@example.edu,,Docs,Short guide for the TA,3\n";
    $targets = ['' => "Don't import", 'title' => 'Title', 'assignee' => 'Assignee', 'due' => 'Due date', 'section' => 'Section', 'description' => 'Description', 'points' => 'Story points'];
@endphp
<template x-if="imp">
<div class="fixed inset-0 z-50 bg-black/55" @click.self="imp = false" @keydown.escape.window="imp = false" @keydown.tab="$store.tasks.trapTab($event, $el)"
     x-init="defaults(); $nextTick(() => $el.querySelector('section button')?.focus())" x-transition.opacity.duration.150ms
     x-data="{ step: 1, text: '', fileName: '', file: null, srv: null, err: '', head: [], rows: [], map: [], busy: false, failed: false, fileMock: 'ok', saveMock: 'ok',
        people: @js($people), targets: @js($targets), sample: @js($sample),
        // Đợt 25: dòng để trống Section/Assignee thì dùng hai giá trị này, điền sẵn theo bộ lọc của view (lọc đúng một section,
        // đúng một người hoặc Just my tasks), sửa được trước khi nhập
        defSection: '', defAssignee: '',
        defaults() {
            const one = (r) => { const v = Array.isArray(r) ? r : r && (r.op || 'is') === 'is' ? r.v || [] : []; return v.length === 1 ? v[0] : '' };
            const sf = this.st.sectionField(this.code);
            this.defSection = (sf && one(this.cfg.filters[sf.id])) || '';
            this.defAssignee = one(this.cfg.filters.assignee) || ((this.cfg.quick || []).includes('mine') ? this.st.me : '');
            if (!this.st.assignable(this.code).includes(this.defAssignee)) this.defAssignee = '';
        },
        get sections() { return ((this.st.sectionField(this.code) || {}).options || []).map((o) => o.name.toLowerCase()) },
        // RFC 4180-ish: quoted cells, doubled quotes, comma or semicolon (whichever the first row has more of)
        parse(text) {
            text = text.replace(/^﻿/, '');
            const first = text.split(/\r?\n/)[0];
            const sep = (first.match(/;/g) || []).length > (first.match(/,/g) || []).length ? ';' : ',';
            const out = []; let row = [], cell = '', q = false;
            for (let i = 0; i < text.length; i++) {
                const ch = text[i];
                if (q) { if (ch !== '\x22') cell += ch; else if (text[i + 1] === '\x22') (cell += ch), i++; else q = false; }
                else if (ch === '\x22') q = true;
                else if (ch === sep) row.push(cell), (cell = '');
                else if (ch === '\n' || ch === '\r') { if (ch === '\r' && text[i + 1] === '\n') i++; row.push(cell); out.push(row); row = []; cell = ''; }
                else cell += ch;
            }
            if (cell || row.length) row.push(cell), out.push(row);
            return out.filter((r) => r.some((c) => c.trim()));
        },
        // The rows as they are now, for the preview on the right while pasting
        get raw() { return this.parse(this.text) },
        guess(h) {
            h = h.trim().toLowerCase();
            const by = [['title', /^(title|task|name|tên|việc)/], ['assignee', /(assignee|owner|email|người)/], ['due', /(due|deadline|hạn)/], ['section', /(section|stage|status|nhóm)/], ['description', /(desc|note|mô tả)/], ['points', /(point|sp$|điểm)/]];
            const hit = by.find(([, re]) => re.test(h));
            return hit ? hit[0] : '';
        },
        get server() { return !!window.taskSync },
        // The file as it was chosen (the server checks its size and UTF-8 itself), or the pasted rows; map: one target a column
        form(map) {
            const f = new FormData();
            this.file ? f.append('file', this.file) : f.append('text', this.text);
            (map || []).forEach((m) => f.append('map[]', m || ''));
            f.append('name', this.fileName || 'pasted rows');
            if (this.defSection) f.append('default_section', this.defSection);
            if (this.defAssignee) f.append('default_assignee', this.defAssignee);
            return f;
        },
        // The app: the server reads the rows and checks each one (UC21 2–4a); without a map it guesses the columns
        check(map) {
            this.busy = true;
            return window.taskSync.importCsv(this.code, this.form(map)).then((p) => {
                this.srv = p; this.head = p.head; this.rows = p.rows; this.map = p.map.map((m) => m || '');
                return true;
            }, (e) => {
                const msg = (e.errors && Object.values(e.errors)[0][0]) || e.message;
                this.step === 1 ? (this.err = msg) : this.$dispatch('app-toast', { kind: 'error', text: msg });
                return false;
            }).finally(() => (this.busy = false));
        },
        // Map CSV headers (UC21 2, 2a)
        read() {
            this.err = '';
            if (this.server) return this.check(null).then((ok) => ok && ((this.step = 2), (this.failed = false)));
            if (this.fileMock === 'big') return (this.err = 'The file is larger than 1 MB. Split it and import the parts one by one.');
            if (this.fileMock === 'bad') return (this.err = 'Kairo could not read this file. Save it from Google Sheets as File › Download › Comma-separated values (.csv).');
            const all = this.raw;
            if (!all.length) return (this.err = 'There is nothing to import. Choose a file or paste the rows.');
            if (all.length > 501) return (this.err = 'The file has ' + (all.length - 1) + ' rows. Import at most 500 rows at a time.');
            this.head = all[0]; this.rows = all.slice(1);
            this.map = this.head.map((h) => this.guess(h));
            this.map = this.map.map((m, i) => (m && this.map.indexOf(m) !== i ? '' : m)); // a target is used once
            if (!this.map.includes('title')) return (this.err = 'No column is called Title. The first row must name the columns, and one of them must be the task title.');
            this.step = 2; this.failed = false;
        },
        pickFile(e) {
            const f = e.target.files[0];
            if (!f) return;
            this.fileName = f.name; this.file = f; this.err = '';
            if (!/\.csv$/i.test(f.name)) return (this.err = 'Choose a .csv file. Excel files (.xlsx) need to be saved as CSV first.');
            if (f.size > 1048576) return (this.err = 'The file is larger than 1 MB. Split it and import the parts one by one.');
            f.text().then((t) => (this.text = t));
        },
        cell(r, key) { const i = this.map.indexOf(key); return i < 0 ? '' : (r[i] || '').trim() },
        person(email) { return this.people.find((p) => p.email === email.toLowerCase()) },
        // UC21 3a: what is wrong with a row, or '' when it can be imported
        problem(r) {
            if (this.srv) return this.srv.problems[this.rows.indexOf(r)] || '';
            const t = this.cell(r, 'title'), a = this.cell(r, 'assignee'), d = this.cell(r, 'due'), p = this.cell(r, 'points');
            if (!t) return 'Title is empty';
            if (t.length > 255) return 'Title is longer than 255 characters';
            if (a && !this.person(a)) return a + ' is not a member of this project';
            if (a && this.person(a).viewer) return a + ' is a viewer and can’t be given tasks';
            if (d && !this.validDate(d)) return 'Due date ' + d + ' is not a date (use YYYY-MM-DD or DD/MM/YYYY)';
            if (p && !(/^\d+(\.\d+)?$/.test(p))) return 'Story points must be a number, 0 or more';
            return '';
        },
        validDate(d) {
            const m = d.match(/^(\d{4})-(\d{2})-(\d{2})(?: (\d{2}):(\d{2}))?$/) || d.match(/^(\d{2})\/(\d{2})\/(\d{4})(?: (\d{2}):(\d{2}))?$/);
            if (!m) return false;
            const [y, mo, da] = d.includes('/') ? [+m[3], +m[2], +m[1]] : [+m[1], +m[2], +m[3]];
            const x = new Date(y, mo - 1, da);
            return x.getMonth() === mo - 1 && x.getDate() === da && (!m[4] || (+m[4] < 24 && +m[5] < 60));
        },
        isoDate(d) {
            const m = d.match(/^(\d{4})-(\d{2})-(\d{2})(?: (\d{2}:\d{2}))?$/) || d.match(/^(\d{2})\/(\d{2})\/(\d{4})(?: (\d{2}:\d{2}))?$/);
            const ymd = d.includes('/') ? `${m[3]}-${m[2]}-${m[1]}` : `${m[1]}-${m[2]}-${m[3]}`;
            return m[4] ? ymd + 'T' + m[4] : ymd;
        },
        get good() { return this.srv ? this.rows.filter((r, i) => !this.srv.problems[i]) : this.rows.filter((r) => !this.problem(r)) },
        get bad() { return this.rows.length - this.good.length },
        get newSections() { return this.srv ? this.srv.new_sections : [...new Set(this.good.map((r) => this.cell(r, 'section')).filter((s) => s && !this.sections.includes(s.toLowerCase())))] },
        setMap(i, v) {
            this.map = this.map.map((m, k) => (k === i ? v : m === v && v ? '' : m));
            if (this.srv) this.check(this.map); // UC21 4a: the server checks the rows again
        },
        // UC21 5, 6: one batch; the toast's Undo takes the whole batch away again
        doImport() {
            if (!this.good.length || !this.map.includes('title')) return;
            this.busy = true; this.failed = false;
            if (this.server) {
                return window.taskSync.importCsv(this.code, this.form(this.map), true).then((res) => {
                    this.imp = false;
                    const list = this.views.find((v) => v.type === 'list');
                    if (list) this.openView(list.id);
                    this.$dispatch('app-toast', { text: res.count + ' task' + (res.count === 1 ? '' : 's') + ' imported' + (res.skipped ? ', ' + res.skipped + ' rows skipped' : ''),
                        undo: () => window.taskSync.undoBatch(res.batch_id), done: 'Import undone. The ' + res.count + ' tasks are in Trash' });
                }, (e) => {
                    this.failed = true;
                    this.$dispatch('app-toast', { kind: 'error', text: e.message });
                }).finally(() => (this.busy = false));
            }
            setTimeout(() => {
                this.busy = false;
                if (this.saveMock === 'fail') return (this.failed = true);
                const made = this.good.map((r) => {
                    const a = this.cell(r, 'assignee'), d = this.cell(r, 'due');
                    return this.st.create({ title: this.cell(r, 'title'), project: this.code, assignee: a ? this.person(a).name : this.defAssignee, due: d ? this.isoDate(d) : '', description: this.cell(r, 'description') }).id;
                });
                const n = made.length, skipped = this.bad;
                this.imp = false;
                this.$dispatch('app-toast', { text: n + ' tasks imported' + (skipped ? ', ' + skipped + ' rows skipped' : ''), undo: () => (this.st.items = this.st.items.filter((t) => !made.includes(t.id))), done: 'Import undone. The ' + n + ' tasks are in Trash' });
            }, 800);
        } }">
    <section role="dialog" aria-modal="true" aria-labelledby="imp-title" class="panel-slide mx-auto mt-[5vh] grid h-[86vh] w-[1120px] max-w-[calc(100%-2rem)] grid-cols-1 overflow-hidden rounded-lg border border-line-strong bg-panel shadow-[0_24px_60px_-12px_oklch(0_0_0/0.8)] md:grid-cols-[400px_1fr]">
        {{-- Left: the steps --}}
        <div class="flex min-h-0 flex-col overflow-y-auto border-line p-6 md:border-r">
            <button type="button" class="btn btn-quiet btn-icon btn-sm -ml-1.5 self-start" @click="imp = false" aria-label="Close"><x-icon name="x" :size="16" /></button>
            <h2 id="imp-title" class="mt-3 text-[22px] font-semibold tracking-tight">Import CSV</h2>
            <p class="mt-1 text-[13px] text-fg-3">Add tasks from a spreadsheet to <span class="font-semibold text-fg-2" x-text="st.pname(code)"></span>. Nothing is saved until you import.</p>

            <template x-if="step === 1">
                <div class="mt-6 flex flex-col gap-5">
                    <div>
                        <p class="mb-2 text-[13px] font-semibold text-fg-2">Upload CSV</p>
                        <label class="btn w-full cursor-pointer justify-center" @dragover.prevent @drop.prevent="$refs.impFile.files = $event.dataTransfer.files; pickFile({ target: $refs.impFile })">
                            <x-icon name="paperclip" :size="15" /><span x-text="fileName || 'Choose file'"></span>
                            <input type="file" x-ref="impFile" accept=".csv,text/csv" class="sr-only" @change="pickFile($event)">
                        </label>
                        <p class="mt-1.5 text-[12px] text-fg-3">Up to 1 MB and 500 rows, UTF-8. The first row names the columns.</p>
                    </div>
                    <div>
                        <label for="imp-text" class="mb-2 flex items-center text-[13px] font-semibold text-fg-2">Or paste the rows
                            <button type="button" class="btn btn-quiet btn-sm ml-auto" @click="text = sample; fileName = ''; file = null; err = ''">Paste an example</button></label>
                        <textarea id="imp-text" x-model="text" @input="err = ''; file = null" rows="7" class="input h-auto w-full py-2 font-mono text-[12px]" placeholder="Title,Assignee,Due date,Section&#10;Write chapter 3,lan.pham@example.edu,2026-11-10,Writing" :aria-invalid="err ? 'true' : null" aria-describedby="imp-err"></textarea>
                        <p class="mt-1.5 text-[12px] text-fg-3">From Google Sheets: select the cells, copy, paste here.</p>
                    </div>
                    <p id="imp-err" x-show="err" class="flex items-start gap-1.5 text-[13px] text-danger" aria-live="polite"><x-icon name="circle-alert" :size="15" class="mt-0.5 shrink-0" /><span x-text="err"></span></p>
                    <button type="button" class="btn btn-primary w-full justify-center" :disabled="!text.trim() || busy" @click="read()" x-text="busy ? 'Reading…' : 'Map CSV headers'"></button>
                </div>
            </template>

            <template x-if="step === 2">
                <div class="mt-6 flex flex-col gap-4">
                    <div>
                        <p class="mb-2 text-[13px] font-semibold text-fg-2">Match the columns</p>
                        <ul class="flex flex-col gap-1.5">
                            <template x-for="(h, i) in head" :key="i">
                                <li class="flex items-center gap-2 text-[13px]">
                                    <span class="min-w-0 flex-1 truncate" :class="!map[i] && 'text-fg-3 line-through'" x-text="h || 'Column ' + (i + 1)"></span>
                                    <x-icon name="arrow-right" :size="14" class="shrink-0 text-fg-3" />
                                    <select class="input h-8 w-40 py-0 text-[13px]" :aria-label="'Import ' + (h || 'column ' + (i + 1)) + ' as'" @change="setMap(i, $event.target.value)">
                                        <template x-for="(label, k) in targets" :key="k"><option :value="k" x-text="label" :selected="map[i] === k"></option></template>
                                    </select>
                                </li>
                            </template>
                        </ul>
                        <p x-show="!map.includes('title')" class="mt-2 flex items-center gap-1.5 text-[13px] text-danger"><x-icon name="circle-alert" :size="15" />Match one column to Title.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 text-[13px]">
                        <span class="badge badge-ok num" x-text="good.length + ' ready'"></span>
                        <span class="badge badge-danger num" x-show="bad" x-text="bad + ' with problems, skipped'"></span>
                    </div>
                    <p x-show="newSections.length" class="text-[13px] text-fg-2">New sections: <span class="font-semibold" x-text="newSections.join(', ')"></span></p>
                    {{-- Đợt 25: giá trị cho ô để trống, điền sẵn theo bộ lọc của view đang xem --}}
                    <div class="flex flex-col gap-1.5 rounded-md border border-line p-3 text-[13px]">
                        <p class="font-semibold text-fg-2">Rows that leave it empty get</p>
                        <label class="flex items-center gap-2">Section
                            <select class="input ml-auto h-8 w-44 py-0 text-[13px]" x-model="defSection" @change="srv && check(map)">
                                <option value="">The first section</option>
                                <template x-for="o in (st.sectionField(code) || {}).options || []" :key="o.id"><option :value="o.id" x-text="o.name" :selected="defSection === o.id"></option></template>
                            </select></label>
                        <label class="flex items-center gap-2">Assignee
                            <select class="input ml-auto h-8 w-44 py-0 text-[13px]" x-model="defAssignee" @change="srv && check(map)">
                                <option value="">No assignee</option>
                                <template x-for="n in st.assignable(code)" :key="n"><option :value="n" x-text="n" :selected="defAssignee === n"></option></template>
                            </select></label>
                        <p class="text-[12px] text-fg-3">Filled in from the filters of this view.</p>
                    </div>
                    <p class="text-[12px] text-fg-3">Tasks start in To do with the assignee from the file, without the Pending step. The import is one entry in Activity, where it can be undone later.</p>
                    <div x-show="failed" role="alert" class="flex items-start gap-2 rounded-md border border-[color-mix(in_oklch,var(--warn)_40%,var(--line))] bg-[color-mix(in_oklch,var(--warn)_8%,var(--panel))] p-3 text-[13px]">
                        <x-icon name="triangle-alert" :size="15" class="mt-0.5 text-warn" /><span>Nothing was imported: the server could not save the rows. Try again.</span>
                    </div>
                    <div class="flex gap-2">
                        <button type="button" class="btn btn-quiet" @click="step = 1"><x-icon name="chevron-left" :size="15" />Back</button>
                        <button type="button" class="btn btn-primary flex-1 justify-center" :disabled="busy || !good.length || !map.includes('title')" @click="doImport()"
                                x-text="busy ? 'Importing…' : failed ? 'Try again' : 'Import ' + good.length + ' task' + (good.length === 1 ? '' : 's')"></button>
                    </div>
                </div>
            </template>
        </div>

        {{-- Right: what will be imported --}}
        <div class="flex min-h-[320px] flex-col border-t border-line bg-bg p-6 md:min-h-0 md:border-t-0">
            <div class="flex items-center gap-2.5 border-b border-line pb-3">
                <x-icon name="table" :size="20" class="text-fg-3" />
                <p class="text-[17px] font-semibold" x-text="step === 2 ? 'Preview · ' + rows.length + ' rows' : raw.length ? 'Your rows' : 'New tasks'"></p>
            </div>
            {{-- Nothing yet: the shape of a table --}}
            <div x-show="!raw.length" class="mt-5 flex flex-col gap-5" aria-hidden="true">
                @foreach ([0, 1, 2, 3, 4, 5] as $r)
                    <div class="grid grid-cols-[2fr_1fr_1fr] gap-10">@for ($c = 0; $c < 3; $c++)<div class="skeleton h-2.5 {{ $r ? '' : 'w-1/2' }}"></div>@endfor</div>
                @endforeach
            </div>
            <div x-show="raw.length" class="mt-3 min-h-0 flex-1 overflow-auto">
                <table class="tbl text-[13px]">
                    <thead class="sticky top-0 z-10 bg-bg">
                        <tr><th class="w-12">Row</th><th x-show="step === 2" class="w-60">Check</th>
                            <template x-for="(h, i) in (step === 2 ? head : raw[0])" :key="i"><th class="min-w-32"><span x-text="h || 'Column ' + (i + 1)"></span><span x-show="step === 2 && map[i]" class="block text-[11px] font-normal text-accent-text" x-text="'→ ' + targets[map[i]]"></span></th></template>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(r, n) in (step === 2 ? rows : raw.slice(1, 51))" :key="n">
                            <tr :class="step === 2 && problem(r) && 'bg-[color-mix(in_oklch,var(--danger)_7%,transparent)]'">
                                <td class="num text-fg-3" x-text="n + 2"></td>
                                <td x-show="step === 2" class="text-[12px]"><span x-show="problem(r)" class="flex items-start gap-1.5 text-danger"><x-icon name="circle-alert" :size="14" class="mt-0.5 shrink-0" /><span x-text="problem(r)"></span></span>
                                    <span x-show="!problem(r)" class="flex items-center gap-1.5 text-fg-3"><x-icon name="check" :size="14" />Ready</span></td>
                                <template x-for="(h, i) in (step === 2 ? head : raw[0])" :key="i"><td class="max-w-56 truncate" :class="step === 2 && !map[i] && 'text-fg-3 line-through'" x-text="r[i] || ''"></td></template>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- Mockup only, not part of the design: a file the checks refuse, the import failing. --}}
    <div x-show="!server" class="fixed bottom-5 left-5 z-[55] flex items-center gap-2 rounded-lg border border-dashed border-line-strong bg-raised/95 px-3 py-2 text-[12px] text-fg-3" aria-label="Mockup controls">
        <span class="font-semibold uppercase tracking-wide">Mockup</span>
        <label class="flex items-center gap-1.5">File
            <select class="input h-7 w-32 py-0 text-[12px]" x-model="fileMock"><option value="ok">Readable</option><option value="big">Over 1 MB</option><option value="bad">Not readable</option></select></label>
        <label class="flex items-center gap-1.5">Import
            <select class="input h-7 w-24 py-0 text-[12px]" x-model="saveMock"><option value="ok">Works</option><option value="fail">Fails</option></select></label>
    </div>
</div>
</template>

{{-- Đợt 25: dán nhiều dòng vào ô Add task (taskView.pasteTasks) --}}
<template x-if="pasteAsk">
<div class="fixed inset-0 z-50 grid place-items-center bg-black/55 p-4" @click.self="pasteCancel()" @keydown.escape.window="pasteCancel()" x-init="$nextTick(() => $el.querySelector('.btn-primary')?.focus())">
    <section role="alertdialog" aria-modal="true" aria-labelledby="paste-title" class="panel-slide w-[420px] max-w-full rounded-lg border border-line-strong bg-panel p-5 shadow-[0_24px_60px_-12px_oklch(0_0_0/0.8)]">
        <h2 id="paste-title" class="text-[15px] font-semibold" x-text="'Create ' + pasteAsk.lines.length + ' tasks?'"></h2>
        <p class="mt-2 text-[13px] text-fg-2">Each pasted line becomes a task in this group.</p>
        <ul class="mt-3 max-h-40 overflow-y-auto rounded-md border border-line px-3 py-2 text-[13px]">
            <template x-for="(l, i) in pasteAsk.lines" :key="i"><li class="truncate py-0.5" x-text="l"></li></template>
        </ul>
        <div class="mt-5 flex justify-end gap-2">
            <button type="button" class="btn btn-quiet" @click="pasteCancel()">Cancel</button>
            <button type="button" class="btn btn-primary" @click="pasteCreate()" x-text="'Create ' + pasteAsk.lines.length + ' tasks'"></button>
        </div>
    </section>
</div>
</template>

{{-- EXPORT CSV (UC15, FR17): a small dialog, like Notion's export, then the file downloads --}}
<template x-if="exp">
<div class="fixed inset-0 z-50 grid place-items-center bg-black/55 p-4" @click.self="exp = null" @keydown.escape.window="exp = null" @keydown.tab="$store.tasks.trapTab($event, $el)"
     x-init="$nextTick(() => $el.querySelector('select, input, button')?.focus())" x-transition.opacity.duration.150ms>
    <section role="dialog" aria-modal="true" aria-labelledby="exp-title" class="panel-slide w-[440px] max-w-full rounded-lg border border-line-strong bg-panel p-5 shadow-[0_24px_60px_-12px_oklch(0_0_0/0.8)]">
        <h2 id="exp-title" class="text-[15px] font-semibold">Export CSV</h2>
        <div class="mt-4 flex flex-col gap-3 text-[13px]">
            <label class="flex items-center gap-3">Rows
                <select class="input ml-auto h-8 w-52" x-model="exp.rows"><option value="view">Current view (with filters)</option><option value="all">All tasks</option></select></label>
            <label class="flex items-center gap-3">Columns
                <select class="input ml-auto h-8 w-52" x-model="exp.cols"><option value="shown">Shown columns</option><option value="all">All columns</option></select></label>
            <label class="flex h-8 items-center gap-3">Include subtasks
                <input type="checkbox" role="switch" class="switch ml-auto" x-model="exp.subs"></label>
            <p class="text-[12px] text-fg-3">In the order shown now. Opens in Excel and Google Sheets.</p>
        </div>
        <div class="mt-5 flex justify-end gap-2">
            <button type="button" class="btn btn-quiet" @click="exp = null">Cancel</button>
            <button type="button" class="btn btn-primary" @click="exportList(exp); exp = null"><x-icon name="download" :size="15" />Export</button>
        </div>
    </section>
</div>
</template>
