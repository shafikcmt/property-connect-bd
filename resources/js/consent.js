// Cookie consent and consent-gated analytics (ADR-0021). Nothing here talks to a third party until the visitor accepts.
const COOKIE = 'pcbd_consent';
const read = () => (document.cookie.match(/(?:^|; )pcbd_consent=([^;]*)/) || [])[1] ?? null;
const write = (v) => { document.cookie = `${COOKIE}=${v}; Max-Age=${180 * 86400}; Path=/; SameSite=Lax${location.protocol === 'https:' ? '; Secure' : ''}`; };

function loadPixel(id) {
    if (window.fbq) return;
    const n = (window.fbq = function () { n.callMethod ? n.callMethod.apply(n, arguments) : n.queue.push(arguments); });
    if (!window._fbq) window._fbq = n;
    n.push = n; n.loaded = true; n.version = '2.0'; n.queue = [];
    const s = document.createElement('script'); s.async = true; s.src = 'https://connect.facebook.net/en_US/fbevents.js';
    document.head.appendChild(s);
    n('init', id);
    n('track', 'PageView');
}

function loadGa(id) {
    if (window.gtag) return;
    window.dataLayer = window.dataLayer || [];
    window.gtag = function () { window.dataLayer.push(arguments); };
    window.gtag('js', new Date());
    window.gtag('config', id);
    const s = document.createElement('script'); s.async = true; s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(id);
    document.head.appendChild(s);
}

const GA_NAMES = { Lead: 'generate_lead', ViewContent: 'view_item' };
const track = (name, params) => {
    if (window.fbq) window.fbq('track', name, params);
    if (window.gtag) window.gtag('event', GA_NAMES[name] || name, params);
};

// Pages mark moments worth measuring with <span hidden data-track-event="Lead" data-track-params='{"content_name":"…"}'>.
function fireMarked() {
    document.querySelectorAll('[data-track-event]').forEach((el) => {
        if (el.dataset.fired) return;
        el.dataset.fired = '1';
        let params = {};
        try { params = JSON.parse(el.dataset.trackParams || '{}'); } catch (e) { /* ignore a malformed marker */ }
        track(el.dataset.trackEvent, params);
    });
}

function enable(cfg) {
    if (cfg.pixel) loadPixel(cfg.pixel);
    if (cfg.ga4) loadGa(cfg.ga4);
    fireMarked();
}

export default (cfg) => ({
    show: false,
    cfg,
    init() {
        const c = read();
        if (c === 'granted') enable(this.cfg);
        else if (c === null) this.show = true;
    },
    accept() { write('granted'); enable(this.cfg); this.show = false; },
    decline() {
        const was = read() === 'granted';
        write('denied'); this.show = false;
        if (was) location.reload(); // already-loaded tags cannot be unloaded, so start the page again without them
    },
});
