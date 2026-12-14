/*
 * The publications' modals (App\Home\Publications\PublicationDialog). A link
 * with data-publication-dialog="<id>" opens that modal instead of the reader
 * page it points to; clicking outside a publication's modal closes it. The
 * urgent ones' announcement opens by itself and shows one at a time;
 * "Entendido" notes the ones seen as acknowledged, so they are not announced
 * again.
 */
export function enablePublicationDialogs() {
    document.querySelectorAll('[data-publication-dialog]').forEach((link) => {
        link.addEventListener('click', (event) => {
            const dialog = document.getElementById(link.dataset.publicationDialog);
            if (dialog === null || typeof dialog.showModal !== 'function') {
                return;
            }
            event.preventDefault();
            // Closing gives the focus back to the link; when it was clicked,
            // let it go, so a scrolling list it sits in moves on.
            if (event.detail > 0) {
                dialog.addEventListener('close', () => link.blur(), { once: true });
            }
            dialog.showModal();
        });
    });

    document.querySelectorAll('dialog.publication-dialog:not([data-announcement])').forEach((dialog) => {
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                dialog.close();
            }
        });
    });
}

export function openAnnouncement() {
    const dialog = document.querySelector('dialog[data-announcement]');
    if (dialog === null || typeof dialog.showModal !== 'function') {
        return;
    }

    const slides = [...dialog.querySelectorAll('[data-slide]')];
    const previous = dialog.querySelector('[data-slide-previous]');
    const next = dialog.querySelector('[data-slide-next]');
    const position = dialog.querySelector('[data-slide-position]');
    const seen = new Set();
    let current = 0;

    const show = (index) => {
        current = index;
        seen.add(index);
        slides.forEach((slide, i) => { slide.hidden = i !== index; });
        dialog.setAttribute('aria-labelledby', 'publication-announcement-title-' + index);
        if (position !== null) {
            position.textContent = (index + 1) + ' de ' + slides.length;
            previous.disabled = index === 0;
            next.disabled = index === slides.length - 1;
        }
        slides[index].scrollTop = 0;
    };

    previous?.addEventListener('click', () => show(current - 1));
    next?.addEventListener('click', () => show(current + 1));
    dialog.addEventListener('close', () => {
        if (dialog.returnValue === 'acknowledged') {
            acknowledge(dialog.dataset.acknowledgeUrl, [...seen].map((index) => slides[index].dataset.publicationKey));
        }
    }, { once: true });
    show(0);
    dialog.showModal();
}

function acknowledge(url, keys) {
    if (!url || keys.length === 0) {
        return;
    }
    const body = new FormData();
    keys.forEach((key) => body.append('keys[]', key));
    fetch(url, { method: 'POST', body, keepalive: true }).catch(() => {});
}
