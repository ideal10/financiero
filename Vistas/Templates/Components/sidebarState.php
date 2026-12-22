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
 * and highlights it; a menu that is a direct link (Predial) is highlighted
 * itself. The names of that group, section and option are left in
 * window.menuSidebarTrail for the top bar (Components/topBar.php), which is
 * printed after the sidebar and shows them after the module title. The page is that option when their URLs match, or when
 * the option's URL is the longest leading part of the page's path (a routed
 * ver/editar page under it), or when the option opens a crear or buscar page
 * and the page is another page of that same screen (`…/transferencia/crear`
 * owns `…/transferencia/ver/12`), so a ver opened in a new window from
 * another screen still shows where it belongs. A page that is not in the
 * menu itself names the option it belongs to (data-option on the sidebar,
 * from $data['menu_option']), so it is found even in a window of its own:
 * the Conciliación bancaria opened from the Informe conciliación with a
 * double click. Otherwise it is looked up in what this tab
 * remembers (sessionStorage, since the PHP session is shared by every tab):
 * the option this same page had before (a form post, or going back), the
 * option clicked in the sidebar of the page this one was opened from (an
 * option that redirects elsewhere), or the option of that page. So the
 * search, create and edit screens reached from an option keep it
 * highlighted. The module's cover page (principal/modulo/{slug}) belongs to
 * no option: it never takes one from this memory, not even when it is
 * reached with the "Atrás" button of an option, so it opens every group
 * folded and highlights nothing.
 *
 * A window opened with window.open() (the "Nueva ventana" and "Duplicar
 * ventana" buttons) starts with a copy of its opener's sessionStorage and
 * the opener as referrer. Its first page (history.length of 1) therefore
 * ignores the copied scroll, referrer and click, and only keeps what
 * was remembered for that same page, so a duplicated screen stays
 * highlighted and a new window on the module's landing page starts clean.
 *
 * The sidebar is an accordion: opening a group or section closes the other
 * open ones beside it, and a page opens only the path of its option. Its
 * scroll is saved for this tab when the page goes away and restored before
 * the next page of the same module paints, so moving inside a group does
 * not scroll the sidebar. Only when the current option ends up out of view
 * is it scrolled to the middle.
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
        const options = Array.from(sidebar.querySelectorAll('li[data-url], .btn-dropdown[data-url]'));
        const page = normalize(window.location.href);
        const isModuleCover = /\/principal\/modulo(\/|$)/.test(page);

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
        if (!current) {
            let longest = 0;
            options.forEach(function (option) {
                const screen = normalize(option.dataset.url).replace(/\/(crear|buscar)$/, '');
                if (screen !== normalize(option.dataset.url) && screen.length > longest && page.startsWith(screen + '/')) {
                    longest = screen.length;
                    current = option;
                }
            });
        }
        if (!current && sidebar.dataset.option) {
            const declared = normalize(sidebar.dataset.option);
            current = options.find(function (option) { return normalize(option.dataset.url) === declared; });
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
        if (!current && !isModuleCover) {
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

        const trail = [];
        const label = function (element) {
            const text = element ? (element.querySelector('span') || element).textContent : '';
            return text.replace(/\s+/g, ' ').trim();
        };
        if (current) {
            current.classList.add('is-current');
            current.setAttribute('aria-current', 'page');
            for (let node = current.parentElement; node && node !== sidebar; node = node.parentElement) {
                if (node.classList.contains('dropdown-content-submenu')) {
                    node.classList.remove('d-none');
                    trail.unshift(label(node.previousElementSibling));
                }
            }
            trail.push(label(current));
        }
        window.menuSidebarTrail = trail.filter(function (name) { return name !== ''; });

        try {
            const saved = JSON.parse(sessionStorage.getItem(stateKey) || 'null');
            if (saved && !firstPageOfTab && module !== '' && saved.module === module) {
                sidebar.scrollTop = saved.scroll || 0;
            }
        } catch (e) {}

        if (current) {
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
                sessionStorage.setItem(stateKey, JSON.stringify({ module: module, scroll: sidebar.scrollTop }));
            } catch (e) {}
        });

        sidebar.addEventListener('click', function (event) {
            const button = event.target.closest('.dropdown-container > .btn-dropdown');
            const container = button ? button.parentElement : null;
            const submenu = button ? button.nextElementSibling : null;
            if (!container || !submenu || submenu.classList.contains('d-none')) {
                return;
            }
            Array.from(container.parentElement.children).forEach(function (sibling) {
                if (sibling !== container && sibling.classList.contains('dropdown-container')) {
                    sibling.querySelectorAll('.dropdown-content-submenu').forEach(function (other) {
                        other.classList.add('d-none');
                    });
                }
            });
        });

        sidebar.addEventListener('click', function (event) {
            const option = event.target.closest('li[data-url], .btn-dropdown[data-url]');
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
