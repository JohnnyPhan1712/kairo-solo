@php
    // Import CSV (UC38, FR38, BR33): GET /projects/{project}/import shows step 1, POST .../import returns the preview
    // (nothing written yet), POST .../import/confirm writes the valid rows as one batch. The mock parses the CSV in the
    // browser so every check can be tried; the app does the same checks again on the server.
    use App\Support\MockData;
    $members = collect(MockData::members())->pluck('email')->all();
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
<x-shell title="Import CSV" active="projects">
    <div class="mx-auto w-full max-w-[1080px] px-6 pt-5 pb-24" x-data="{
            step: 1, text: '', fileName: '', err: '', head: [], rows: [], map: [], busy: false, failed: false, done: null,
            members: @js($members), targets: @js($targets), sample: @js($sample),
            get role() { return this.$store.mockup.role },
            get sections() { return ((this.$store.tasks.sectionField('WDG') || {}).options || []).map((o) => o.name.toLowerCase()) },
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
            // A column name in the first row picks its target (UC38 2)
            guess(h) {
                h = h.trim().toLowerCase();
                const by = [['title', /^(title|task|name|tên|việc)/], ['assignee', /(assignee|owner|email|người)/], ['due', /(due|deadline|hạn)/], ['section', /(section|stage|status|nhóm)/], ['description', /(desc|note|mô tả)/], ['points', /(point|sp$|điểm)/]];
                const hit = by.find(([, re]) => re.test(h));
                return hit ? hit[0] : '';
            },
            read() {
                this.err = '';
                if (document.getElementById('fileMock').value === 'big') return (this.err = 'The file is larger than 1 MB. Split it and import the parts one by one.');
                if (document.getElementById('fileMock').value === 'bad') return (this.err = 'Kairo could not read this file. Save it from Google Sheets as File › Download › Comma-separated values (.csv).');
                const all = this.parse(this.text);
                if (!all.length) return (this.err = 'There is nothing to import. Paste the rows or choose a file.');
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
                this.fileName = f.name;
                if (!/\.csv$/i.test(f.name)) return (this.err = 'Choose a .csv file. Excel files (.xlsx) need to be saved as CSV first.');
                if (f.size > 1048576) return (this.err = 'The file is larger than 1 MB. Split it and import the parts one by one.');
                f.text().then((t) => { this.text = t; this.read(); });
            },
            cell(r, key) { const i = this.map.indexOf(key); return i < 0 ? '' : (r[i] || '').trim() },
            // UC38 3a: what is wrong with a row, or '' when it can be imported
            problem(r) {
                const t = this.cell(r, 'title'), a = this.cell(r, 'assignee'), d = this.cell(r, 'due'), p = this.cell(r, 'points');
                if (!t) return 'Title is empty';
                if (t.length > 255) return 'Title is longer than 255 characters';
                if (a && !this.members.includes(a.toLowerCase())) return a + ' is not a member of this project';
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
            get good() { return this.rows.filter((r) => !this.problem(r)) },
            get bad() { return this.rows.length - this.good.length },
            get newSections() { return [...new Set(this.good.map((r) => this.cell(r, 'section')).filter((s) => s && !this.sections.includes(s.toLowerCase())))] },
            setMap(i, v) { this.map = this.map.map((m, k) => (k === i ? v : m === v && v ? '' : m)) },
            doImport() {
                if (!this.good.length || !this.map.includes('title')) return;
                this.busy = true; this.failed = false;
                setTimeout(() => {
                    this.busy = false;
                    if (this.$store.mockup.save === 'fail') return (this.failed = true);
                    this.done = { n: this.good.length, skipped: this.bad, undone: false };
                    this.step = 3;
                    this.$dispatch('app-toast', { text: this.done.n + ' tasks imported', undo: () => (this.done.undone = true), done: 'Import undone. The ' + this.done.n + ' tasks are in Trash' });
                }, 800);
            },
            restart() { Object.assign(this, { step: 1, text: '', fileName: '', err: '', head: [], rows: [], map: [], done: null, failed: false }); if (this.$refs.file) this.$refs.file.value = '' } }">

        <p class="text-[12px] text-fg-3"><a href="{{ url('/mockup/projects') }}" class="hover:text-fg-2 hover:underline underline-offset-2">Projects</a> / <a href="{{ url('/mockup/project') }}" class="hover:text-fg-2 hover:underline underline-offset-2">Web Dev Group Project</a> / Import</p>
        <h1 class="mt-1 text-xl font-semibold tracking-tight">Import tasks from CSV</h1>

        {{-- UC38: owners and editors only; a viewer who opens the address gets 403 --}}
        <template x-if="role === 'viewer'">
            <div class="mt-6 flex items-start gap-3 rounded-lg border border-line-strong bg-raised p-4 text-[13px]" role="alert">
                <x-icon name="circle-minus" :size="18" class="mt-0.5 text-fg-3" />
                <div><p class="font-semibold">You can't import into this project</p><p class="mt-0.5 text-fg-3">Viewers can only read. Ask Minh Tran, the owner, to make you an editor.</p>
                    <a href="{{ url('/mockup/project') }}" class="btn btn-sm mt-3">Back to the project</a></div>
            </div>
        </template>

        <div x-show="role !== 'viewer'">
            {{-- Steps --}}
            <ol class="mt-4 flex items-center gap-2 text-[13px]" aria-label="Steps">
                @foreach (['Add the rows', 'Check and match columns', 'Done'] as $i => $label)
                    <li class="flex items-center gap-2" :aria-current="step === {{ $i + 1 }} ? 'step' : null">
                        <span class="grid size-6 place-items-center rounded-full text-[12px] font-semibold num" :class="step > {{ $i + 1 }} ? 'bg-ok/20 text-ok' : step === {{ $i + 1 }} ? 'bg-accent text-on-accent' : 'bg-raised text-fg-3'">{{ $i + 1 }}</span>
                        <span :class="step === {{ $i + 1 }} ? 'font-semibold text-fg' : 'text-fg-3'">{{ $label }}</span>
                        @if ($i < 2)<x-icon name="chevron-right" :size="14" class="text-fg-3" />@endif
                    </li>
                @endforeach
            </ol>

            {{-- 1. File or pasted rows --}}
            <section x-show="step === 1" x-transition:enter.duration.150ms class="mt-5 grid gap-4 md:grid-cols-[1fr_1.4fr]">
                <label class="flex min-h-48 cursor-pointer flex-col items-center justify-center gap-2 rounded-lg border border-dashed border-line-strong bg-panel p-6 text-center text-[13px] hover:border-fg-3"
                       @dragover.prevent @drop.prevent="$refs.file.files = $event.dataTransfer.files; pickFile({ target: $refs.file })">
                    <x-icon name="upload" :size="22" class="text-fg-3" />
                    <span class="font-semibold">Choose a .csv file or drop it here</span>
                    <span class="text-[12px] text-fg-3" x-text="fileName || 'Up to 1 MB and 500 rows, UTF-8'"></span>
                    <input type="file" x-ref="file" accept=".csv,text/csv" class="sr-only" @change="pickFile($event)">
                </label>
                <div class="flex flex-col gap-2">
                    <label for="csv-text" class="flex items-center text-[13px] font-semibold text-fg-2">Or paste the rows
                        <button type="button" class="btn btn-quiet btn-sm ml-auto" @click="text = sample; fileName = ''">Paste an example</button></label>
                    <textarea id="csv-text" x-model="text" rows="8" class="input num h-auto min-h-40 py-2 font-mono text-[12px]" placeholder="Title,Assignee,Due date,Section&#10;Write chapter 3,lan.pham@example.edu,2026-11-10,Writing" :aria-invalid="err ? 'true' : null" aria-describedby="csv-err"></textarea>
                    <p class="text-[12px] text-fg-3">From Google Sheets: select the cells, copy, paste here. The first row names the columns: Title (needed), Assignee (a member's email), Due date, Section, Description, Story points.</p>
                </div>
                <div id="csv-err" class="md:col-span-2" aria-live="polite">
                    <p x-show="err" x-cloak class="flex items-center gap-1.5 text-[13px] text-danger"><x-icon name="circle-alert" :size="15" /><span x-text="err"></span></p>
                </div>
                <div class="flex justify-end gap-2 md:col-span-2">
                    <a href="{{ url('/mockup/project') }}" class="btn btn-quiet">Cancel</a>
                    <button type="button" class="btn btn-primary" :disabled="!text.trim()" @click="read()">Check rows</button>
                </div>
            </section>

            {{-- 2. Preview: match the columns, see each row's problem, the sections that will be created --}}
            <section x-show="step === 2" x-cloak x-transition:enter.duration.150ms class="mt-5">
                <div class="flex flex-wrap items-center gap-2 text-[13px]">
                    <span class="badge badge-ok num" x-text="good.length + ' ready'"></span>
                    <span class="badge badge-danger num" x-show="bad" x-text="bad + ' with problems, skipped'"></span>
                    <span class="text-fg-3">Nothing is saved until you import. Change a column's match and the rows are checked again.</span>
                </div>
                <div x-show="newSections.length" class="mt-3 flex items-center gap-2 text-[13px]"><x-icon name="info" :size="15" class="text-fg-3" />New sections will be created:
                    <template x-for="s in newSections" :key="s"><span class="badge" x-text="s"></span></template></div>

                <div class="mt-3 max-h-[52vh] overflow-auto rounded-lg border border-line">
                    <table class="tbl text-[13px]">
                        <thead class="sticky top-0 z-10 bg-panel">
                            <tr><th class="w-10">Row</th><th class="w-64 align-top">Check</th>
                                <template x-for="(h, i) in head" :key="i">
                                    <th class="min-w-40 align-top">
                                        <span class="block truncate text-fg-3" x-text="h || 'Column ' + (i + 1)"></span>
                                        <select class="input mt-1 h-7 w-full py-0 text-[12px]" :aria-label="'Import column ' + (h || i + 1) + ' as'" @change="setMap(i, $event.target.value)">
                                            <template x-for="(label, k) in targets" :key="k"><option :value="k" x-text="label" :selected="map[i] === k"></option></template>
                                        </select>
                                    </th>
                                </template>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="(r, n) in rows" :key="n">
                                <tr :class="problem(r) && 'bg-[color-mix(in_oklch,var(--danger)_7%,transparent)]'">
                                    <td class="num text-fg-3" x-text="n + 2"></td>
                                    <td class="w-64 text-[12px]"><span x-show="problem(r)" class="flex items-start gap-1.5 text-danger"><x-icon name="circle-alert" :size="14" class="mt-0.5 shrink-0" /><span x-text="problem(r)"></span></span>
                                        <span x-show="!problem(r)" class="flex items-center gap-1.5 text-fg-3"><x-icon name="check" :size="14" />Ready</span></td>
                                    <template x-for="(h, i) in head" :key="i"><td class="max-w-56 truncate" :class="!map[i] && 'text-fg-3 line-through'" x-text="r[i] || ''"></td></template>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
                <p x-show="!map.includes('title')" x-cloak class="mt-2 flex items-center gap-1.5 text-[13px] text-danger"><x-icon name="circle-alert" :size="15" />Match one column to Title.</p>
                <div x-show="failed" x-cloak role="alert" class="mt-3 flex items-start gap-2 rounded-md border border-[color-mix(in_oklch,var(--warn)_40%,var(--line))] bg-[color-mix(in_oklch,var(--warn)_8%,var(--panel))] p-3 text-[13px]">
                    <x-icon name="triangle-alert" :size="15" class="mt-0.5 text-warn" /><span>Nothing was imported: the server could not save the rows. Try again.</span>
                </div>
                <div class="mt-4 flex items-center justify-end gap-2">
                    <button type="button" class="btn btn-quiet mr-auto" @click="step = 1"><x-icon name="chevron-left" :size="15" />Back</button>
                    <a href="{{ url('/mockup/project') }}" class="btn btn-quiet">Cancel</a>
                    <button type="button" class="btn btn-primary" :disabled="busy || !good.length || !map.includes('title')" @click="doImport()"
                            x-text="busy ? 'Importing…' : failed ? 'Try again' : 'Import ' + good.length + ' task' + (good.length === 1 ? '' : 's')"></button>
                </div>
            </section>

            {{-- 3. Done: the app opens the project's List here; the mock stays to show the Undo --}}
            <section x-show="step === 3" x-cloak x-transition:enter.duration.150ms class="mt-6">
                <template x-if="done">
                    <div class="flex items-start gap-3 rounded-lg border border-line bg-panel p-4 text-[13px]">
                        <x-icon name="circle-check" :size="18" class="mt-0.5" x-bind:class="done.undone ? 'text-fg-3' : 'text-ok'" />
                        <div>
                            <p class="font-semibold" x-text="done.undone ? 'Import undone' : done.n + ' tasks imported into Web Dev Group Project'"></p>
                            <p class="mt-0.5 text-fg-3" x-text="done.undone ? 'The ' + done.n + ' tasks went to Trash with the batch. Restore them from there within 30 days.' : (done.skipped ? done.skipped + ' rows with problems were skipped. ' : '') + 'They start in To do with the assignee from the file, without the Pending step. The import is one entry in Activity, where it can be undone later.'"></p>
                            <div class="mt-3 flex gap-2"><a href="{{ url('/mockup/project') }}" class="btn btn-sm btn-primary">Open the List</a><button type="button" class="btn btn-sm" @click="restart()">Import another file</button></div>
                        </div>
                    </div>
                </template>
            </section>
        </div>
    </div>

    {{-- Mockup only, not part of the design: the role, a file the checks refuse, the import failing. --}}
    <script>
        document.addEventListener('alpine:init', () => Alpine.store('mockup', { role: 'owner', save: 'ok' }));
    </script>
    <div class="fixed bottom-5 left-5 z-[55] flex items-center gap-2 rounded-lg border border-dashed border-line-strong bg-raised/95 px-3 py-2 text-[12px] text-fg-3" aria-label="Mockup controls" x-data>
        <span class="font-semibold uppercase tracking-wide">Mockup</span>
        <label class="flex items-center gap-1.5">Role
            <select class="input h-7 w-24 py-0 text-[12px]" x-model="$store.mockup.role"><option value="owner">Owner</option><option value="editor">Editor</option><option value="viewer">Viewer</option></select></label>
        <label class="flex items-center gap-1.5">File
            <select id="fileMock" class="input h-7 w-32 py-0 text-[12px]"><option value="ok">Readable</option><option value="big">Over 1 MB</option><option value="bad">Not readable</option></select></label>
        <label class="flex items-center gap-1.5">Import
            <select class="input h-7 w-24 py-0 text-[12px]" x-model="$store.mockup.save"><option value="ok">Works</option><option value="fail">Fails</option></select></label>
    </div>
</x-shell>
