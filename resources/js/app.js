import './bootstrap';
import './pwa';
import './interaction';
import './validation';
import './filters';
import './portions';

if (document.querySelector('[data-trend]')) {
    import('./charts');
}
