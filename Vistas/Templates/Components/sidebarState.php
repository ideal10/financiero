<?php
/**
 * Keeps the module sidebar folded while the user moves inside the module
 * where they folded it, so the search, create and edit screens of an option
 * do not reopen it. Entering another module shows it again, since it holds
 * that module's navigation. toggleMenu() in css/programas.js stores the
 * module the sidebar was folded in; this script goes right after the
 * .menu-sidebar element and folds it before the first paint, so the slide
 * transition does not run on every page load.
 *
 * It also prints the handle on the sidebar's right edge, halfway down, that
 * folds and unfolds it like the menu button in the header. The handle sits
 * in a zero-width column after the sidebar, so it follows the slide and
 * stays visible when the sidebar is folded.
 *
 * Finally it opens the group and section of the option the page belongs to
 * and highlights it. The page is that option when their URLs match, or when
 * the option's URL is the longest leading part of the page's path (a routed
 * ver/editar page under it). Otherwise it is looked up in what this tab
 * remembers (sessionStorage, since the PHP session is shared by every tab):
 * the option this same page had before (a form post, or going back), the
 * option clicked in the sidebar of the page this one was opened from (an
 * option that redirects elsewhere), or the option of that page. So the
 * search, create and edit screens reached from an option keep it
 * highlighted, while the module's landing page, reached from elsewhere,
 * highlights nothing.
 *
 * A window opened with window.open() (the "Nueva ventana" and "Duplicar
 * ventana" buttons) starts with a copy of its opener's sessionStorage and
 * the opener as referrer. Its first page (history.length of 1) therefore
 * ignores the copied open groups, referrer and click, and only keeps what
 * was remembered for that same page, so a duplicated screen stays
 * highlighted and a new window on the module's landing page starts clean.
 *
 * Moving between pages of the same module keeps the sidebar as it was: the
 * groups the user left open and its scroll are saved for this tab when the
 * page goes away and restored before the next one paints, so the sidebar
 * does not close, reopen and scroll on every page. Only when the current
 * option ends up out of view is it scrolled to the middle.
 */
?>
<script>
    (function () {
        const sidebar = document.currentScript.previousElementSibling;
        try {
            const foldedModule = localStorage.getItem('menuSidebarCollapsedModule');
            if (foldedModule !== null && foldedModule !== '' && foldedModule === sidebar.dataset.module) {
                sidebar.classList.add('toggle');
            } else if (foldedModule !== null && sidebar.dataset.module) {
                localStorage.removeItem('menuSidebarCollapsedModule');
            }
        } catch (e) {}

        const storageKey = 'menuSidebarCurrentOption';
        const stateKey = 'menuSidebarState';
        const module = sidebar.dataset.module || '';
        const firstPageOfTab = window.history.length <= 1;
        const submenus = Array.from(sidebar.querySelectorAll('.dropdown-content-submenu'));
        try {
            const saved = JSON.parse(sessionStorage.getItem(stateKey) || 'null');
            if (saved && !firstPageOfTab && module !== '' && saved.module === module) {
                (saved.open || []).forEach(function (index) {
                    if (submenus[index]) {
                        submenus[index].classList.remove('d-none');
                    }
                });
                sidebar.scrollTop = saved.scroll || 0;
            }
        } catch (e) {}
        const normalize = function (url) {
            try {
                const parsed = new window.URL(url, window.location.href);
                return (parsed.origin + parsed.pathname.replace(/\/{2,}/g, '/'))
                    .replace(/\.php$/i, '')
                    .replace(/\/+$/, '')
                    .toLowerCase();
            } catch (e) {
                return '';
            }
        };
        const options = Array.from(sidebar.querySelectorAll('li[data-url]'));
        const page = normalize(window.location.href);

        let current = options.find(function (option) { return normalize(option.dataset.url) === page; });
        if (!current) {
            let longest = 0;
            options.forEach(function (option) {
                const url = normalize(option.dataset.url);
                if (url !== '' && url.length > longest && page.startsWith(url + '/')) {
                    longest = url.length;
                    current = option;
                }
            });
        }
        let memory = { pages: [], click: null };
        try {
            const stored = JSON.parse(sessionStorage.getItem(storageKey) || 'null');
            if (stored && Array.isArray(stored.pages)) {
                memory = stored;
            }
        } catch (e) {}
        const optionOf = function (pageUrl) {
            const entry = memory.pages.find(function (item) { return item.page === pageUrl; });
            return entry ? entry.option : null;
        };
        if (!current) {
            const referrer = firstPageOfTab ? '' : normalize(document.referrer);
            let remembered = optionOf(page);
            if (!remembered && memory.click && memory.click.from === referrer) {
                remembered = memory.click.option;
            }
            if (!remembered && referrer !== '') {
                remembered = optionOf(referrer);
            }
            current = options.find(function (option) { return normalize(option.dataset.url) === remembered; });
        }
        const save = function () {
            try {
                sessionStorage.setItem(storageKey, JSON.stringify(memory));
            } catch (e) {}
        };
        memory.click = null;
        memory.pages = memory.pages.filter(function (item) { return item.page !== page; });
        if (current) {
            memory.pages.push({ page: page, option: normalize(current.dataset.url) });
            memory.pages = memory.pages.slice(-50);
        }
        save();

        if (current) {
            current.classList.add('is-current');
            current.setAttribute('aria-current', 'page');
            for (let node = current.parentElement; node && node !== sidebar; node = node.parentElement) {
                if (node.classList.contains('dropdown-content-submenu')) {
                    node.classList.remove('d-none');
                }
            }
            const optionBox = current.getBoundingClientRect();
            const sidebarBox = sidebar.getBoundingClientRect();
            if (optionBox.bottom > sidebarBox.bottom || optionBox.top < sidebarBox.top) {
                sidebar.scrollTop += optionBox.top - sidebarBox.top - sidebar.clientHeight / 2;
            }
        }

        window.addEventListener('pagehide', function () {
            if (module === '') {
                return;
            }
            try {
                const open = [];
                submenus.forEach(function (submenu, index) {
                    if (!submenu.classList.contains('d-none')) {
                        open.push(index);
                    }
                });
                sessionStorage.setItem(stateKey, JSON.stringify({ module: module, open: open, scroll: sidebar.scrollTop }));
            } catch (e) {}
        });

        sidebar.addEventListener('click', function (event) {
            const option = event.target.closest('li[data-url]');
            if (option) {
                memory.click = { from: page, option: normalize(option.dataset.url) };
                save();
            }
        }, true);
    })();
</script>
<div class="menu-sidebar-edge">
    <button type="button" class="menu-sidebar-handle" onclick="toggleMenu()" title="Recoger o mostrar el menú" aria-label="Recoger o mostrar el menú">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" aria-hidden="true"><path d="M560-240 320-480l240-240 56 56-184 184 184 184-56 56Z"/></svg>
    </button>
</div>
