/*
 * Lists that scroll up by themselves (the home page's panels): a
 * [data-ticker] window whose list doesn't fit gets a copy of the list under
 * it, and the two move up together until the copy is where the list
 * started, then begin again, so the loop has no jump. The copy is hidden
 * from screen readers and the keyboard. The speed is the same however long
 * the list is. CSS stops it on hover and focus, and for reduced motion.
 */
const PIXELS_PER_SECOND = 18;

export function startTickers() {
    document.querySelectorAll('[data-ticker]').forEach((viewport) => {
        const list = viewport.firstElementChild;
        if (list === null || list.scrollHeight <= viewport.clientHeight + 1) {
            return;
        }

        const copy = list.cloneNode(true);
        copy.setAttribute('aria-hidden', 'true');
        copy.querySelectorAll('a, button').forEach((element) => element.setAttribute('tabindex', '-1'));
        copy.querySelectorAll('[id]').forEach((element) => element.removeAttribute('id'));

        const track = document.createElement('div');
        track.className = 'home-panel-track';
        list.replaceWith(track);
        track.append(list, copy);

        track.style.setProperty('--ticker-duration', Math.max(8, list.offsetHeight / PIXELS_PER_SECOND) + 's');
        viewport.classList.add('is-ticking');
    });
}
