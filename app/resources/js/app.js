import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';
import { installCspEvaluator } from './alpine-csp';
import { registerComponents } from './components';
import { initDialogs } from './ui/dialogs';
import { initTabs } from './ui/tabs';
import { initAnnouncer } from './ui/announcer';
import { initSessionTimeout } from './ui/session-timeout';
import { initMobileMenu } from './ui/mobile-menu';

// ADR-04: no 'unsafe-eval' — replace Alpine's evaluator before Livewire starts Alpine.
installCspEvaluator(Alpine);
registerComponents(Alpine);

initDialogs();
initTabs();
initAnnouncer();
initMobileMenu();

Livewire.start();

initSessionTimeout(Livewire);
