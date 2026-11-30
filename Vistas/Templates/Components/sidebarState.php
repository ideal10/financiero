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
 * ver/editar page under it). Otherwise it is the option last opened from the
 * sidebar in this tab (sessionStorage, since the PHP session is shared by
 * every tab), so the search, create and edit screens reached from an option
 * keep it highlighted.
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
        const normalize = function (url) {
            try {
                const parsed = new URL(url, window.location.href);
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
        if (!current) {
            try {
                const remembered = sessionStorage.getItem(storageKey);
                current = options.find(function (option) { return normalize(option.dataset.url) === remembered; });
            } catch (e) {}
        }

        if (current) {
            current.classList.add('is-current');
            current.setAttribute('aria-current', 'page');
            for (let node = current.parentElement; node && node !== sidebar; node = node.parentElement) {
                if (node.classList.contains('dropdown-content-submenu')) {
                    node.classList.remove('d-none');
                }
            }
            try {
                sessionStorage.setItem(storageKey, normalize(current.dataset.url));
            } catch (e) {}
            const optionBox = current.getBoundingClientRect();
            const sidebarBox = sidebar.getBoundingClientRect();
            if (optionBox.bottom > sidebarBox.bottom || optionBox.top < sidebarBox.top) {
                sidebar.scrollTop += optionBox.top - sidebarBox.top - sidebar.clientHeight / 2;
            }
        }

        sidebar.addEventListener('click', function (event) {
            const option = event.target.closest('li[data-url]');
            if (option) {
                try {
                    sessionStorage.setItem(storageKey, normalize(option.dataset.url));
                } catch (e) {}
            }
        }, true);
    })();
</script>
<div class="menu-sidebar-edge">
    <button type="button" class="menu-sidebar-handle" onclick="toggleMenu()" title="Recoger o mostrar el menú" aria-label="Recoger o mostrar el menú">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" aria-hidden="true"><path d="M560-240 320-480l240-240 56 56-184 184 184 184-56 56Z"/></svg>
    </button>
</div>
