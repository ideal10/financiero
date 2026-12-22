/*
 * Takes the items that are over off the home page's panels while the page
 * stays open: a [data-ends-at] item (Unix time, in seconds) goes when that
 * time comes, from the list and from the copy panelTicker.js makes of it,
 * and the panel's count goes down with it; a list that now fits stops
 * moving. The server already leaves out the
 * ones that were over when the page loaded.
 */
import { refreshTicker } from './panelTicker.js';

const CHECK_EVERY_MS = 30000;

export function removeEndedItems() {
    if (document.querySelector('[data-ends-at]') === null) {
        return;
    }

    setInterval(removeEnded, CHECK_EVERY_MS);
    // A background tab's timers are slowed down: check again on return.
    document.addEventListener('visibilitychange', removeEnded);
}

function removeEnded() {
    const now = Date.now() / 1000;

    document.querySelectorAll('.home-panel').forEach((panel) => {
        const ended = [...panel.querySelectorAll('[data-ends-at]')].filter((item) => Number(item.dataset.endsAt) <= now);
        if (ended.length === 0) {
            return;
        }

        const removed = ended.filter((item) => item.closest('[aria-hidden="true"]') === null).length;
        ended.forEach((item) => item.remove());

        const count = panel.querySelector('.home-panel-count');
        const left = Math.max(0, Number(count.textContent) - removed);
        count.textContent = String(left);

        const more = panel.querySelector('.home-panel-more');
        if (more !== null) {
            more.textContent = `Ver todo (${left})`;
        }

        const viewport = panel.querySelector('.home-panel-viewport');
        if (left === 0) {
            const empty = document.createElement('p');
            empty.className = 'home-panel-empty';
            empty.textContent = panel.dataset.empty;
            viewport.replaceWith(empty);
        } else {
            refreshTicker(viewport);
        }
    });
}
