/**
 * Host side of the AMS embed bridge (the AMS side is `resources/js/shared/embed/bridge.ts`
 * in the AMS repository): keeps this page and the AMS iframe behaving as one page.
 *
 * Configuration comes from `window.AMS_EMBED`, printed by `AMS\Embed`:
 *  - amsOrigin: origin of AMS, the only one messages are accepted from and sent to.
 *  - module: AMS module key this page hosts (`treasury`), or null for a page that
 *    keeps its own URL.
 *  - hostBases: for every hosted module, the base URL of its host page
 *    (`https://app/ams-treasury`), to translate AMS URLs into financiero URLs.
 *  - principal: the module's landing page in financiero.
 *  - newWindow: what "Nueva ventana" opens, the module's host page or `principal`.
 *
 * AMS → host: navigated {url, title}, open {url, target}, new-window,
 * duplicate-window, session-expired, progress {state, value}. Host → AMS: visit {url}.
 */
(function () {
    'use strict';

    const config = window.AMS_EMBED;
    const frame = document.getElementById('laravel-iframe');
    const loading = document.getElementById('loading-container');
    const CHANNEL = 'ams-embed';

    if (!config || !frame) {
        return;
    }

    let firstNavigation = true;

    // Until AMS reports its first page, show the loading panel instead of an empty frame.
    frame.style.display = 'none';
    if (loading) {
        loading.style.display = 'flex';
    }

    // While a page loads inside the frame the title fills up with the reported progress.
    const style = document.createElement('style');
    style.textContent = '.loading-container.is-progress{background-color:rgba(255,255,255,.55)}'
        + '.loading-container.is-progress .text-loading::before{animation:none;transition:width .25s ease-out;width:var(--ams-progress,0%)}';
    document.head.appendChild(style);

    function onProgress(message) {
        if (!loading || typeof message.value !== 'number') {
            return;
        }

        if (message.state === 'end') {
            loading.style.display = 'none';
            loading.classList.remove('is-progress');
            return;
        }

        loading.classList.add('is-progress');
        loading.style.setProperty('--ams-progress', Math.max(0, Math.min(100, message.value)) + '%');
        loading.style.display = 'flex';
    }

    function showFrame() {
        if (loading) {
            loading.style.display = 'none';
        }
        frame.style.display = '';
    }

    /** `/office/treasury/properties/12?x=1` → `https://app/ams-treasury/properties/12?x=1`, or null if no hosted module owns it. */
    function hostUrlFor(amsUrl) {
        let url;
        try {
            url = new URL(amsUrl, config.amsOrigin);
        } catch (e) {
            return null;
        }

        const match = url.pathname.match(/^\/office\/([^/]+)(\/.*)?$/);
        const base = match ? config.hostBases[match[1]] : undefined;

        if (!base) {
            return null;
        }

        return base + (match[2] || '').replace(/\/$/, '') + url.search + url.hash;
    }

    /** The AMS URL of this page's address, for the module it hosts. */
    function amsUrlForLocation() {
        const base = config.hostBases[config.module];
        const here = location.origin + location.pathname;

        if (!base || !here.startsWith(base)) {
            return null;
        }

        return '/office/' + config.module + here.slice(base.length) + location.search + location.hash;
    }

    function openUrl(url, target) {
        let destination;
        try {
            destination = new URL(url, config.amsOrigin);
        } catch (e) {
            return;
        }

        if (destination.protocol !== 'https:' && destination.protocol !== 'http:') {
            return;
        }

        const hosted = hostUrlFor(destination.href);
        const href = hosted || destination.href;

        if (target === '_self') {
            location.href = href;
        } else {
            window.open(href, target || '_blank');
        }
    }

    function onNavigated(message) {
        showFrame();

        if (typeof message.title === 'string' && message.title !== '') {
            document.title = message.title;
        }

        if (typeof message.url !== 'string') {
            return;
        }

        // The AMS login page means the session is gone: reload to mint a new embed token.
        if (/^\/office\/login(\/|$|\?)/.test(message.url)) {
            location.reload();
            return;
        }

        if (!config.module) {
            return;
        }

        const target = hostUrlFor(message.url);

        if (target === null || target === location.href) {
            firstNavigation = false;
            return;
        }

        // The first report may only replace the landing path the page opened with.
        history[firstNavigation ? 'replaceState' : 'pushState']({ ams: true }, '', target);
        firstNavigation = false;
    }

    window.addEventListener('message', function (event) {
        const message = event.data;

        if (event.origin !== config.amsOrigin || event.source !== frame.contentWindow
            || !message || message.channel !== CHANNEL) {
            return;
        }

        switch (message.type) {
            case 'navigated':
                onNavigated(message);
                break;
            case 'progress':
                onProgress(message);
                break;
            case 'open':
                openUrl(message.url, message.target);
                break;
            case 'new-window':
                window.open(config.newWindow, '_blank');
                break;
            case 'duplicate-window':
                window.open(location.href, '_blank');
                break;
            case 'session-expired':
                location.reload();
                break;
            default:
                break;
        }
    });

    // Browser back/forward: send the iframe to the AMS page of the address.
    window.addEventListener('popstate', function () {
        const url = config.module ? amsUrlForLocation() : null;

        if (url && frame.contentWindow) {
            frame.contentWindow.postMessage({ channel: CHANNEL, type: 'visit', url: url }, config.amsOrigin);
        }
    });

    frame.addEventListener('load', showFrame);
}());
