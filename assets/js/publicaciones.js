/*
 * Publicaciones (principal/publicaciones), rendered by PHP: each card opens
 * its publication in a modal instead of the reader page, and the toolbar
 * filters the cards by importance or source and by the text typed.
 */
import { enablePublicationDialogs } from './Components/publicationDialogs.js';

enablePublicationDialogs();
enableFilters();

function enableFilters() {
    const toolbar = document.querySelector('[data-publication-filters]');
    if (toolbar === null) {
        return;
    }
    const buttons = [...toolbar.querySelectorAll('[data-filter]')];
    const search = toolbar.querySelector('[data-publication-search]');
    const cards = [...document.querySelectorAll('.publication-card')];
    const noMatch = document.querySelector('[data-publication-no-match]');
    const normalize = (text) => text.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
    const texts = new Map(cards.map((card) => [card, normalize(card.textContent)]));
    let filter = 'all';

    const matchesFilter = (card) => filter === 'all'
        || card.dataset.importance === filter
        || card.dataset.source === filter;

    const apply = () => {
        const words = normalize(search.value).split(/\s+/).filter(Boolean);
        let shown = 0;
        cards.forEach((card) => {
            const visible = matchesFilter(card) && words.every((word) => texts.get(card).includes(word));
            card.hidden = !visible;
            shown += visible ? 1 : 0;
        });
        noMatch.hidden = shown > 0;
    };

    buttons.forEach((button) => {
        button.addEventListener('click', () => {
            filter = button.dataset.filter;
            buttons.forEach((other) => {
                other.classList.toggle('is-active', other === button);
                other.setAttribute('aria-pressed', other === button ? 'true' : 'false');
            });
            apply();
        });
    });
    search.addEventListener('input', apply);
    toolbar.hidden = false;
}
