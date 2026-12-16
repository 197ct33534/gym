const banner = document.querySelector('#offline-notice');
function updateStatus() {
    if (banner) banner.hidden = navigator.onLine;
}

window.addEventListener('online', updateStatus);
window.addEventListener('offline', updateStatus);
updateStatus();

document.addEventListener('submit', event => {
    if (!navigator.onLine && event.target.method !== 'get') {
        event.preventDefault();
        event.stopImmediatePropagation();
        updateStatus();
        banner?.focus();
    }
}, true);

if (import.meta.env.PROD && 'serviceWorker' in navigator && window.isSecureContext) {
    navigator.serviceWorker.register('/sw.js', {updateViaCache: 'none'})
        .catch(() => console.warn('FIT90 chưa bật được chế độ ngoại tuyến.'));
}

if (document.body.hasAttribute('data-private')) {
    window.addEventListener('pagehide', () => { document.body.hidden = true; });
    window.addEventListener('pageshow', event => {
        if (event.persisted) location.reload();
    });
    if ('BroadcastChannel' in window) {
        const channel = new BroadcastChannel('fit90-session');
        channel.onmessage = event => {
            if (event.data === 'logout') {
                document.body.hidden = true;
                location.replace('/');
            }
        };
    }
} else if (document.body.hasAttribute('data-signed-out') && 'BroadcastChannel' in window) {
    const channel = new BroadcastChannel('fit90-session');
    channel.postMessage('logout');
    channel.close();
}
