const trigger = document.querySelector('#menu-trigger');
if (trigger) {
    const toggle = open => {
        document.querySelector('.rail').classList.toggle('expanded', open);
        trigger.setAttribute('aria-expanded', String(open));
    };
    trigger.onclick = () => toggle(trigger.getAttribute('aria-expanded') !== 'true');
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape' && trigger.getAttribute('aria-expanded') === 'true') {
            toggle(false);
            trigger.focus();
        }
    });
    document.addEventListener('click', e => { if (!e.target.closest('.rail')) toggle(false); });
}
const dialog = document.querySelector('#confirm-action');
let target;
let confirmed;
document.addEventListener('submit', event => {
    const form = event.target;
    if (form === confirmed || !form.dataset.confirm || event.defaultPrevented) return;
    event.preventDefault();
    target = form;
    dialog.querySelector('p').textContent = form.dataset.confirm;
    dialog.querySelector('[data-accept]').textContent = form.dataset.accept;
    dialog.showModal();
});
dialog.querySelector('[data-dismiss]').onclick = () => dialog.close();
dialog.querySelector('[data-accept]').onclick = () => {
    dialog.close();
    if (!navigator.onLine) return;
    confirmed = target;
    try {
        confirmed.requestSubmit();
    } finally {
        confirmed = null;
    }
};

document.querySelectorAll('[data-question]').forEach(button => {
    button.onclick = () => {
        const field = document.querySelector('textarea[name=question]');
        field.value = button.dataset.question;
        field.dispatchEvent(new Event('input',{bubbles:true}));
        field.focus();
    };
});

const elapsed = document.querySelector('#elapsed');
if (elapsed) {
    const rest = document.querySelector('#rest');
    const stop = document.querySelector('#stop-rest');
    const format = seconds => Math.floor(seconds / 60) + ':' + String(seconds % 60).padStart(2, '0');
    const key = 'rest:' + location.pathname;
    let end = Number(sessionStorage.getItem(key));
    function tick() {
        elapsed.textContent = format(Math.max(0, Math.floor(Date.now()/1000) - Number(elapsed.dataset.start)));
        if (!end) return;
        const left = Math.ceil((end-Date.now())/1000);
        stop.hidden = left <= 0;
        rest.textContent = left > 0 ? 'Nghỉ ' + format(left) : 'Đã hết giờ nghỉ';
        if (left <= 0) {
            sessionStorage.removeItem(key);
            end = 0;
        }
    }
    document.querySelectorAll('[data-rest]').forEach(button => button.onclick = () => {
        end = Date.now() + 1000 * Number(button.dataset.rest);
        sessionStorage.setItem(key, String(end));
        tick();
    });
    stop.onclick = () => { end = 1; tick(); };
    tick();
    setInterval(tick, 1000);
}
