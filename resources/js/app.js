import Alpine from 'alpinejs';
import editor from './editor.js';
import tasks from './tasks.js';
import { avIndex } from './common/utils.js';

window.Alpine = Alpine;
window.avIndex = avIndex; // read by <x-avatar-js>

tasks(Alpine);
editor(Alpine);

// Starred projects show in the sidebar. Kept in localStorage so the star survives page loads (the mockup has no backend).
const KEY = 'kairo.starred';
const OPEN = 'kairo.starredOpen';
const load = () => {
    try {
        return JSON.parse(localStorage.getItem(KEY)) || ['WDG'];
    } catch {
        return ['WDG'];
    }
};
Alpine.store('stars', {
    codes: load(),
    open: (() => {
        try {
            return localStorage.getItem(OPEN) !== '0';
        } catch {
            return true;
        }
    })(),
    toggleOpen() {
        this.open = !this.open;
        try {
            localStorage.setItem(OPEN, this.open ? '1' : '0');
        } catch {}
    },
    has(code) {
        return this.codes.includes(code);
    },
    toggle(code) {
        this.codes = this.has(code) ? this.codes.filter((c) => c !== code) : [...this.codes, code];
        try {
            localStorage.setItem(KEY, JSON.stringify(this.codes));
        } catch {}
    },
});

Alpine.start();

// The planner (time grid) only loads on pages that declare it.
const planner = document.querySelector('[data-planner]');
if (planner && planner.querySelector('[data-grid]')) {
    import('./planner.js').then((m) => m.default(planner));
}
