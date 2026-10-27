// Entry of the real app: pages built on <x-app-shell> load this file, the mockup keeps loading app.js, and the two
// never run on the same page. Shared file (owner: Phát).
import Alpine from 'alpinejs';
import common from './common/ui.js';

window.Alpine = Alpine;
common(Alpine);

// Each module registers its own components in resources/js/modules/<module>.js; a new file there is picked up
// without editing this one.
for (const module of Object.values(import.meta.glob('./modules/*.js', { eager: true }))) {
    module.default(Alpine);
}

Alpine.start();
