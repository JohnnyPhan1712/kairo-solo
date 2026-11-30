@php
    // 2026-11-19: Inbox kiểu Asana (Activity, Bookmarks, Archive, @Mentioned). $rows dựng sẵn ở InboxService::feed; tab, lọc, xếp,
    // đánh dấu chạy trên trình duyệt (modules/tasks.js, component inbox).
    $pop = 'panel-slide absolute z-40 left-0 top-full mt-1.5 rounded-lg border border-line-strong bg-raised shadow-[0_18px_40px_-10px_var(--shade)]';
    $chip = 'inline-flex items-center gap-1.5 h-8 px-3 rounded-full border border-line-strong text-[13px] text-fg-2 hover:bg-hover aria-pressed:bg-accent-soft aria-pressed:!border-accent aria-pressed:!text-fg';
    $item = 'flex w-full items-center gap-2 h-8 px-2 rounded-md text-[13px] text-left hover:bg-hover';
    $icons = ['email_task' => 'mail', 'email_project' => 'mail', 'email_issue' => 'triangle-alert', 'assigned' => 'user-plus', 'calendar_batch' => 'calendar-days', 'calendar' => 'calendar-days',
        'comment' => 'message-circle', 'mention' => 'at-sign', 'message' => 'message-square', 'status' => 'info', 'status_reminder' => 'info', 'unblocked' => 'circle-check', 'added' => 'folder-input', 'meeting' => 'video', 'budget' => 'wallet', 'timesheet' => 'clock', 'timesheet_status' => 'clock', 'timer' => 'clock', 'collaborator' => 'users', 'completed' => 'circle-check', 'attachment' => 'paperclip'];
@endphp
<x-app-shell title="Inbox" active="inbox">
    <div class="w-full pb-24" x-data="inbox(@js($rows))">
        <x-page-head title="Inbox" class="!pb-0">
            <x-slot:actions>
                <x-btn @click="$dispatch('open-settings', 'notifications')">Manage notifications</x-btn>
            </x-slot:actions>
        </x-page-head>
        <div role="tablist" aria-label="Inbox tabs" class="flex gap-1 border-b border-line px-6 pt-1" @keydown.right.prevent="flip(1)" @keydown.left.prevent="flip(-1)">
            <template x-for="(label, k) in tabs" :key="k">
                <button type="button" role="tab" :aria-selected="tab === k" :tabindex="tab === k ? 0 : -1" @click="go(k)" x-text="label"
                        class="-mb-px flex h-9 items-center border-b-2 border-transparent px-2.5 text-[13px] font-semibold text-fg-3 transition-colors duration-150 hover:text-fg-2 aria-selected:border-accent aria-selected:text-fg"></button>
            </template>
        </div>

        <div class="flex items-center gap-1 border-b border-line px-6 py-2.5 max-md:flex-wrap max-md:px-4" role="toolbar" aria-label="Filter, sort and density">
            <div class="relative" @keydown.escape.stop="menu = null" @click.outside="menu === 'filter' && (menu = null)">
                <button type="button" class="qa-btn" :data-set="sel.length ? '' : null" :aria-expanded="menu === 'filter'" aria-haspopup="dialog" @click="menu = menu === 'filter' ? null : 'filter'">
                    <x-icon name="filter" :size="16" />Filter<span x-show="sel.length" x-cloak class="badge badge-accent" x-text="sel.length"></span>
                </button>
                <div x-cloak x-show="menu === 'filter'" role="dialog" aria-label="Filters" class="{{ $pop }} w-[440px] max-w-[calc(100vw-2rem)] p-4">
                    <div class="flex items-center">
                        <h2 class="text-[15px] font-semibold">Filters</h2>
                        <button type="button" class="btn btn-quiet btn-sm ml-auto" :disabled="!sel.length" @click="sel = []">Clear</button>
                    </div>
                    <p class="mt-3 mb-2 text-[12px] font-semibold text-fg-3">Status</p>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="{{ $chip }}" :aria-pressed="sel.includes('unread')" @click="toggle('unread')"><x-icon name="circle-dot" :size="15" />Unread<span class="num text-[12px] text-fg-3" x-text="n('unread')"></span></button>
                    </div>
                    <p class="mt-4 mb-2 text-[12px] font-semibold text-fg-3">Type</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach (['email' => ['Email', 'mail'], 'assigned' => ['Assigned to me', 'user-plus'], 'calendar' => ['Calendar', 'calendar-days'], 'comment' => ['Comments', 'message-circle'], 'mention' => ['Mentions', 'at-sign'], 'message' => ['Messages', 'message-square'], 'unblocked' => ['Unblocked', 'circle-check'], 'added' => ['Added to projects', 'folder-input'], 'meeting' => ['Meetings', 'video']] as $k => [$text, $icon])
                            <button type="button" class="{{ $chip }}" :aria-pressed="sel.includes('{{ $k }}')" @click="toggle('{{ $k }}')"><x-icon :name="$icon" :size="15" />{{ $text }}<span class="num text-[12px] text-fg-3" x-text="n('{{ $k }}')"></span></button>
                        @endforeach
                    </div>
                </div>
            </div>
            @foreach (['sort' => ['arrow-up-down', 'Sort', 'sorts'], 'density' => ['rows-3', 'Density', 'densities']] as $key => [$icon, $label, $list])
                <div class="relative" @keydown.escape.stop="menu = null" @click.outside="menu === '{{ $key }}' && (menu = null)">
                    <button type="button" class="qa-btn" :aria-expanded="menu === '{{ $key }}'" aria-haspopup="listbox" @click="menu = menu === '{{ $key }}' ? null : '{{ $key }}'">
                        <x-icon :name="$icon" :size="16" />{{ $label }}: <span x-text="{{ $list }}[{{ $key }}]"></span>
                    </button>
                    <ul x-cloak x-show="menu === '{{ $key }}'" role="listbox" aria-label="{{ $label }}" class="{{ $pop }} min-w-40 p-1">
                        <template x-for="(text, k) in {{ $list }}" :key="k">
                            <li><button type="button" role="option" :aria-selected="{{ $key }} === k" class="{{ $item }}" :class="{{ $key }} === k && 'font-semibold'" @click="set('{{ $key }}', k)"><span x-text="text"></span><span class="ml-auto text-accent" x-show="{{ $key }} === k"><x-icon name="check" :size="14" /></span></button></li>
                        </template>
                    </ul>
                </div>
            @endforeach
            <div class="relative ml-auto" @keydown.escape.stop="menu = null" @click.outside="menu === 'more' && (menu = null)">
                <button type="button" class="btn btn-quiet btn-icon btn-sm" :aria-expanded="menu === 'more'" aria-haspopup="menu" aria-label="More actions" @click="menu = menu === 'more' ? null : 'more'"><x-icon name="ellipsis" :size="16" /></button>
                <ul x-cloak x-show="menu === 'more'" role="menu" class="{{ $pop }} !left-auto right-0 min-w-52 p-1">
                    <li><button type="button" role="menuitem" class="{{ $item }}" @click="menu = null; markAll('read')"><x-icon name="check-check" :size="15" class="text-fg-3" />Mark all as read</button></li>
                    <li><button type="button" role="menuitem" class="{{ $item }}" @click="menu = null; markAll('archive')"><x-icon name="archive" :size="15" class="text-fg-3" />Archive all notifications</button></li>
                </ul>
            </div>
        </div>

        {{-- Mỗi dòng: biểu tượng + tiêu đề; dòng phụ (việc gì, ai, lúc nào); đoạn trích khi Density: Detailed. Chấm xanh = chưa đọc. --}}
        <div role="list" aria-label="Notifications">
            <template x-for="grp in groups()" :key="grp.g">
                <div>
                    <div class="px-6"><p class="mx-auto max-w-[800px] border-b border-line pt-4 pb-2 text-[13px] font-medium text-fg-2" x-text="grp.label"></p></div>
                    <template x-for="r in grp.rows" :key="r.id">
                        <div role="listitem" class="group relative px-6" :data-id="r.id"
                             :class="[r.url && 'cursor-pointer hover:bg-hover', curRow() === r && 'row-cursor']" :aria-current="curRow() === r ? 'true' : null"
                             @click="$event.target.closest('button, a, input') || String(window.getSelection()) || openRow(r)">
                            <div class="mx-auto flex max-w-[800px] items-start gap-3 border-b border-line" :class="density === 'compact' ? 'py-2' : 'py-3'">
                                <span class="mt-0.5 shrink-0 text-fg-3">
                                    @foreach ($icons as $type => $icon)
                                        <template x-if="r.type === '{{ $type }}'"><x-icon :name="$icon" :size="17" ::class="r.type === 'email_issue' && 'text-warn'" /></template>
                                    @endforeach
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-[15px] text-fg" :class="r.read ? 'font-medium' : 'font-semibold'" :title="r.title" x-text="r.title"></p>
                                    <p class="text-[12px] text-fg-3" :class="density === 'compact' && 'truncate'"><span x-text="r.text"></span> · <span class="num" x-text="r.ago"></span></p>
                                    <p x-show="density === 'detailed' && r.excerpt" class="mt-1 text-[13px] text-fg-2 break-words line-clamp-3" x-text="r.excerpt"></p>
                                    <ul x-show="density === 'detailed' && r.items?.length" class="mt-1 list-disc space-y-0.5 pl-5 text-[13px] text-fg-2 break-words marker:text-fg-3">
                                        <template x-for="(it, n) in r.items" :key="n"><li x-text="it"></li></template>
                                        <li x-show="r.more" class="list-none -ml-5 text-[12px] text-fg-3" x-text="'and ' + r.more + ' more'"></li>
                                    </ul>
                                </div>
                                {{-- Như Asana: ⋯, Bookmark, Archive hiện khi rê chuột hoặc focus; màn hình cảm ứng luôn hiện --}}
                                <div class="flex shrink-0 items-center gap-1">
                                    <div class="flex items-center rounded-md border border-line bg-raised opacity-0 group-hover:opacity-100 group-focus-within:opacity-100 [@media(hover:none)]:opacity-100" :class="r.menu && '!opacity-100'">
                                        <div class="relative" @keydown.escape.stop="r.menu = false" @click.outside="r.menu = false">
                                            <button type="button" class="btn btn-quiet btn-icon btn-sm" :aria-expanded="!!r.menu" aria-haspopup="menu" aria-label="More" @click="r.menu = !r.menu"><x-icon name="ellipsis" :size="16" /></button>
                                            <ul x-cloak x-show="r.menu" role="menu" class="{{ $pop }} !left-auto right-0 min-w-44 p-1">
                                                <li><button type="button" role="menuitem" class="{{ $item }}" @click="r.menu = false; mark(r, { read: !r.read })"><x-icon name="circle-dot" :size="15" class="text-fg-3" /><span x-text="r.read ? 'Mark as unread' : 'Mark as read'"></span></button></li>
                                            </ul>
                                        </div>
                                        <button type="button" class="btn btn-quiet btn-icon btn-sm" :class="r.bookmarked && 'text-accent'" :aria-pressed="r.bookmarked" :aria-label="r.bookmarked ? 'Remove bookmark' : 'Bookmark'" :title="r.bookmarked ? 'Remove bookmark' : 'Bookmark'" @click="mark(r, { bookmarked: !r.bookmarked })"><x-icon name="bookmark" :size="16" /></button>
                                        <button type="button" class="btn btn-quiet btn-icon btn-sm" :aria-label="r.archived ? 'Move to Inbox' : 'Archive'" :title="r.archived ? 'Move to Inbox' : 'Archive'" @click="mark(r, { archived: !r.archived })"><x-icon :name="'archive'" :size="16" /></button>
                                    </div>
                                    <span class="grid size-5 place-items-center" :title="r.read ? null : 'Unread'"><span x-show="!r.read" class="size-2.5 rounded-full bg-accent"></span><span x-show="!r.read" class="sr-only">Unread</span></span>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </template>
        </div>
        <div x-show="tab === 'activity' && shown().length" class="px-6 pt-4"><button type="button" class="text-[13px] text-accent-text hover:underline" @click="markAll('archive')">Archive all notifications</button></div>

        <x-empty x-show="!shown().length && sel.length && inTab().length" x-cloak icon="filter" title="No notifications match these filters" text="Clear the filters to see everything in this tab."><x-btn size="sm" @click="sel = []">Clear filters</x-btn></x-empty>
        <template x-if="!inTab().length">
            <div>
                <x-empty x-show="tab === 'activity'" icon="inbox" title="You are all caught up" text="Tasks your forwarded emails add, tasks someone gives you, new tasks from your calendars, comments, messages and mentions show up here.">
                    <x-btn size="sm" icon="mail" @click="$dispatch('open-settings', 'email')">Inbox address</x-btn>
                </x-empty>
                <x-empty x-show="tab === 'bookmarks'" icon="bookmark" title="No bookmarks yet" text="Bookmark a notification to keep it here." />
                <x-empty x-show="tab === 'archive'" icon="archive" title="Nothing archived" text="Notifications you archive move here." />
                <x-empty x-show="tab === 'mentioned'" icon="at-sign" title="No mentions yet" text="When someone @mentions you, it shows up here." />
            </div>
        </template>

    </div>
</x-app-shell>
