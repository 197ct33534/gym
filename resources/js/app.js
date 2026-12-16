import './bootstrap';
import './pwa';
import './interaction';
import './validation';
import './filters';

if (document.querySelector('[data-trend]')) {
    import('./charts');
}
