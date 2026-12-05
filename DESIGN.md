---
name: Kairo
description: Task manager with time-blocking for student groups; Asana's frame, Kairo's quiet neutral palette.
colors:
  bg: "oklch(0.213 0 0)"
  rail: "oklch(0.244 0 0)"
  panel: "oklch(0.252 0 0)"
  raised: "oklch(0.272 0 0)"
  hover: "oklch(0.304 0 0)"
  line: "oklch(0.328 0 0)"
  line-strong: "oklch(0.438 0 0)"
  fg: "oklch(0.924 0.001 106)"
  fg-2: "oklch(0.783 0.002 106)"
  fg-3: "oklch(0.698 0.002 106)"
  accent: "oklch(0.74 0.12 248)"
  on-accent: "oklch(0.2 0.02 250)"
  accent-soft: "oklch(0.31 0.06 248)"
  accent-text: "oklch(0.83 0.09 248)"
  ok: "oklch(0.78 0.15 150)"
  warn: "oklch(0.83 0.15 80)"
  danger: "oklch(0.72 0.17 22)"
  now: "oklch(0.66 0.21 2)"
  light-bg: "oklch(0.99 0.002 225)"
  light-rail: "oklch(0.965 0.004 225)"
  light-panel: "oklch(1 0 0)"
  light-hover: "oklch(0.948 0.006 225)"
  light-line: "oklch(0.905 0.006 225)"
  light-line-strong: "oklch(0.8 0.009 225)"
  light-fg: "oklch(0.24 0.012 225)"
  light-fg-2: "oklch(0.42 0.012 225)"
  light-fg-3: "oklch(0.52 0.012 225)"
  light-accent: "oklch(0.55 0.16 254)"
  light-accent-soft: "oklch(0.935 0.035 248)"
  light-ok: "oklch(0.5 0.13 150)"
  light-warn: "oklch(0.5 0.12 62)"
  light-danger: "oklch(0.5 0.19 25)"
  ink-1: "oklch(0.76 0.14 52)"
  ink-2: "oklch(0.8 0.15 112)"
  ink-3: "oklch(0.78 0.15 150)"
  ink-4: "oklch(0.78 0.11 190)"
  ink-5: "oklch(0.74 0.13 305)"
  ink-6: "oklch(0.76 0.14 345)"
  ink-7: "oklch(0.87 0.004 225)"
  ink-8: "oklch(0.72 0.13 32)"
  ink-9: "oklch(0.81 0.13 78)"
  ink-10: "oklch(0.87 0.16 98)"
  ink-11: "oklch(0.81 0.1 172)"
  ink-12: "oklch(0.78 0.1 262)"
  ink-13: "oklch(0.75 0.12 288)"
  ink-14: "oklch(0.86 0.09 322)"
  ink-15: "oklch(0.86 0.05 35)"
  ink-16: "oklch(0.7 0.008 225)"
typography:
  headline:
    fontFamily: "Atkinson Hyperlegible Next Variable, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.5rem"
    fontWeight: 700
    lineHeight: 1.25
  title:
    fontFamily: "Atkinson Hyperlegible Next Variable, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.0625rem"
    fontWeight: 600
    lineHeight: 1.35
  body:
    fontFamily: "Atkinson Hyperlegible Next Variable, ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.875rem"
    fontWeight: 400
    lineHeight: 1.45
  row:
    fontFamily: "Atkinson Hyperlegible Next Variable, ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.8125rem"
    fontWeight: 400
    lineHeight: 1.45
  label:
    fontFamily: "Atkinson Hyperlegible Next Variable, ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.75rem"
    fontWeight: 600
    lineHeight: 1.3
rounded:
  xs: "4px"
  sm: "6px"
  md: "8px"
  lg: "12px"
spacing:
  xs: "4px"
  sm: "8px"
  md: "12px"
  lg: "16px"
  xl: "24px"
components:
  button:
    backgroundColor: "{colors.raised}"
    textColor: "{colors.fg}"
    rounded: "{rounded.sm}"
    height: "28px"
    padding: "0 10px"
    typography: "{typography.label}"
  button-hover:
    backgroundColor: "{colors.hover}"
  button-primary:
    backgroundColor: "{colors.accent}"
    textColor: "{colors.on-accent}"
    rounded: "{rounded.sm}"
    height: "28px"
  button-quiet:
    textColor: "{colors.fg-2}"
    rounded: "{rounded.sm}"
    height: "28px"
  button-icon:
    rounded: "{rounded.sm}"
    size: "28px"
  input:
    backgroundColor: "{colors.bg}"
    textColor: "{colors.fg}"
    rounded: "{rounded.sm}"
    height: "32px"
    padding: "0 10px"
    typography: "{typography.row}"
  nav-item:
    textColor: "{colors.fg-2}"
    rounded: "{rounded.sm}"
    height: "32px"
    padding: "0 10px"
  nav-item-active:
    backgroundColor: "{colors.accent-soft}"
    textColor: "{colors.fg}"
  list-row:
    height: "36px"
    typography: "{typography.row}"
  dialog:
    backgroundColor: "{colors.panel}"
    rounded: "{rounded.lg}"
---

# Design System: Kairo

## Overview

**Creative North Star: "The Quiet Workbench"**

Kairo is a bench a student comes back to several times a day: it should feel calm, dense and dependable, never decorated. The neutral grey surface steps back; the only saturated colour on a screen belongs to the user's own work (a project's ink, a calendar source, an option of a field) or to the one blue accent that marks the primary action, the selection and the current place. Layout, density and navigation follow Asana closely (sidebar, page header, view tabs, toolbars, task panel, floating bulk bar, dock of running items), so people who know Asana feel at home; colour, type and tokens are Kairo's own.

Density is the point: 28px controls with 12px labels, 36px list rows, 32px sidebar items, 80px page headers on desktop. Phones keep the same vocabulary but trade density for reach: 16px inputs, 44px touch targets, sheets that take the whole screen.

Light, Dark and System are equal citizens. Dark is a neutral Notion-like grey with no blue cast and a sidebar a step lighter than the page; Light is near-white with a faint cool tint.

**Key Characteristics:**
- One accent (blue, hue 248–254), green only for "done", red only for danger and overdue.
- 16 project inks, light enough to sit under dark text in both themes.
- Tonal layering for depth (`bg` → `rail` → `panel` → `raised` → `hover`), shadows only on floating layers.
- Atkinson Hyperlegible Next everywhere, tabular numerals for times, durations and money; 24-hour time.

## Colors

A neutral grey workbench with one cool accent and a palette of inks reserved for the user's own things.

### Primary
- **Workbench Blue** (`oklch(0.74 0.12 248)` dark, `oklch(0.55 0.16 254)` light): primary buttons, the current view tab underline, selected rows (`accent-soft`), the active sidebar item, focus rings, links and set toolbar filters. Never a large fill.

### Neutral
- **Bench Grey** (`bg`), **Rail** (`rail`, the sidebar), **Panel** (task panel, dialogs, cards), **Raised** (buttons, menus), **Hover**: five tonal steps carry all depth in Dark; Light mirrors them from `oklch(0.99)` down.
- **Line** / **Line Strong**: dividers and control borders; table rows separate with `line`, inputs and buttons with `line-strong`.
- **Ink text** `fg` / `fg-2` / `fg-3`: primary text, secondary labels, metadata and placeholders (all ≥ 4.5:1 on `bg` in both themes).

### Status
- **Done Green** (`ok`): completed check circles (solid fill), the Completed button (`.btn-done`, tinted fill + green text), "on track".
- **Warn Amber** (`warn`): at risk, running out of time in the dock.
- **Danger Red** (`danger`): overdue dates, destructive buttons, errors.
- **Now Pink** (`now`): the Schedule's now line only.

### Project inks
- `--r1..--r16` in Asana's order (orange, lime, green, teal, violet, pink, light grey, coral, amber, yellow, mint, blue, indigo, lilac, peach, grey). Used for project dots, `.opt` field options, avatar fills (by name), calendar sources and Calendar cards. Always paired with text (name, code) so colour is never the only signal.

### Named Rules
**The One Voice Rule.** Blue is for action, selection and place. Anything that is merely "about" a project uses that project's ink, never the accent.

**The Green Means Done Rule.** Green appears only for completion and positive status; a primary action is never green.

## Typography

**Body Font:** Atkinson Hyperlegible Next (variable), with `ui-sans-serif, system-ui` fallback. One family for everything; hierarchy comes from size and weight, not from a second face.

**Character:** a highly legible humanist sans chosen for students reading dense lists on small screens; its width is close to Asana's Segoe UI so Asana's measurements carry over.

### Hierarchy
- **Headline** (700, 24px, 1.25): page titles in the 80px header (My tasks, project name, Planner).
- **Title** (600, 17px): dialog and panel titles, task name in the panel (larger, 20–22px).
- **Body** (400, 14px, 1.45): paragraphs, page content, comments. Page editor text is larger (16px) for reading.
- **Row** (400, 13px): task names in List and Timesheets, table cells, inputs on desktop.
- **Label** (600, 12px): buttons, toolbar items, column heads, chips; metadata 12px at `fg-3`. Nothing below 11px.

### Named Rules
**The Tabular Time Rule.** Every time, duration, count and amount uses `.num` (tabular numerals) and 24-hour format.

## Layout

- **Desktop (≥ 1024px), the reference:** sidebar 232px (collapsible to a 56px icon rail with `[data-mini]`), 48px top bar (Create, Search, Trash, History, Schedule toggle), 80px page header with title and view tabs, a toolbar row (28px controls), then the view. The task panel opens on the right (resizable, or split, or full page). Settings and other dialogs float centred. Nothing here changes when smaller layouts are adjusted.
- **Tablet (768–1023px):** same desktop layout with the sidebar collapsed to the 56px icon rail by default; tables scroll horizontally with a minimum width instead of wrapping words.
- **Phone (< 768px, reference 375×812):** the sidebar becomes a drawer opened by ☰; view tabs scroll in one row; the task panel, Today panel and dialogs take the whole screen with a sticky header (✕) and, for forms, a sticky footer holding the primary action; the floating bulk bar, toasts and the dock respect `env(safe-area-inset-bottom)`; Schedule opens in Day; Planner shows one column at a time; heights use `dvh`.
- **Spacing rhythm:** 4px base; 8/12 inside controls, 16/24 between groups; page padding 24px desktop, 16px phone.
- **Breakpoints:** Tailwind `md` 768px and `lg` 1024px only. Phone rules use `max-md:` or `@media (max-width: 767px)`, tablet rules `md:max-lg:`, touch rules `pointer-coarse:` / `(pointer: coarse)`.

## Elevation & Depth

Flat by default with tonal layering: a surface is one step lighter (Dark) or whiter (Light) than what it sits on. Shadows appear only on layers that float above the page.

### Shadow Vocabulary
- **Menu / popover** (`0 18px 40px -10px var(--shade)`): menus, popovers, the bulk bar.
- **Dialog** (`0 24px 60px -12px var(--shade)`): dialogs and full-height sheets.
- **Panel** (`-18px 0 40px -20px var(--shade)`): the task panel over the page.
- **Toast** (`0 10px 28px -8px var(--shade)`).
- `--shade` is `oklch(0 0 0 / 0.8)` in Dark and `oklch(0.25 0.02 225 / 0.2)` in Light.

### Named Rules
**The Float-Only Shadow Rule.** If it scrolls with the page, it has no shadow; borders and tone separate it.

## Shapes

Small, consistent radii: 4px for chips, options and inline tags; 6px for buttons, inputs, nav items and menu items; 8px for cards, board cards and calendar blocks; 12px for dialogs and the bulk bar; full circles for avatars and the completion check. Borders are 1px; the only thick line is the 2px underline of the current view tab. No one-sided accent stripes on boxes (the page editor's quote bar is the single exception).

## Components

### Buttons
- **Shape:** 6px radius, 28px tall, 12px semibold label, 6px gap to a 15–16px icon.
- **Default:** `raised` fill, `line-strong` border; hover `hover`, active `line`.
- **Primary:** accent fill, `on-accent` text; hover mixes 10% white, active 8% black.
- **Quiet:** transparent, `fg-2` text, hover fill; used for toolbar and icon buttons (`.btn-icon` 28×28).
- **Danger:** transparent, red text and tinted border. **Done:** `.btn-done` green tint.
- **Touch:** on coarse pointers the hit area grows to 44px without changing the drawn size.

### Chips and options
- **Options (`.opt`):** 22px rounded rectangle filled with the option's ink, dark text, 12px medium. **Route chips (`.chip-route`):** 20px, uppercase 11px code on a 20% ink tint.

### Lists and tables
- **List rows:** 36px (30px in Compact mode), 13px names, check circle 17px, hover reveals the grip and "Open details" (always visible on touch). Selected rows use `accent-soft`.
- **Tables (`.tbl`):** 12px semibold heads in `fg-3`, 13px cells, `line` dividers; on small screens they keep a minimum width and scroll horizontally.

### Inputs / Fields
- **Style:** 32px, 6px radius, `bg` fill, `line-strong` border, 13px text (16px on phones).
- **Focus:** accent border plus 1px accent ring. **Error:** danger border with `aria-invalid`. **Disabled:** `panel` fill, `fg-3` text.
- **Dates and times:** Kairo's own picker (`x-date-field`) and a 24-hour list; never the browser's native date input.

### Navigation
- **Sidebar:** `rail` background, 32px items (44px in the phone drawer), `fg-2` text, hover fill, current item `accent-soft` with an accent icon; starred projects show their ink dot.
- **View tabs:** 13px semibold with icon, current tab has a 2px accent underline; they scroll horizontally with faded ends when they do not fit.

### Floating layers
- **Bulk bar:** dark pill (`oklch(0.2 0 0)`, white text) centred near the bottom, 12px radius, actions as icon buttons.
- **Dock:** cards in the bottom-right corner for running and next tasks and message drafts.
- **Dialogs:** `panel` fill, 12px radius, dialog shadow, a black scrim at 55–60% opacity; full screen on phones.

## Do's and Don'ts

### Do:
- **Do** take layout, sizes and interaction patterns from Asana, and colours and tokens from this file.
- **Do** use the CSS variables (`var(--accent)`, Tailwind `bg-panel`, `text-fg-3`…) instead of literal colours, so Light and Dark both follow.
- **Do** keep controls 28px and rows 36px on desktop; enlarge only the touch hit area on coarse pointers.
- **Do** give every dialog overlay `grid-cols-1` (or `minmax(0,1fr)`) so `max-w-*` can shrink it on small screens.
- **Do** write phone and tablet changes behind `max-md:`, `md:max-lg:` or `pointer-coarse:`; desktop (≥ 1024px) stays pixel-identical.

### Don't:
- **Don't** add a second accent colour or use the accent to mean "project".
- **Don't** use a blue-tinted dark background; Dark stays neutral grey.
- **Don't** use AM/PM, the browser's date picker, or text below 11px.
- **Don't** use `100vh` for anything pinned to the bottom of a phone screen; use `dvh` with a `%` or `vh` fallback.
- **Don't** put shadows on content that scrolls with the page, or a coloured stripe down one side of a card.
