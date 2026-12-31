/**
 * What the menu and the top bar remember between pages, in the legacy pages
 * and in the stylebook screens. The library draws them; this decides the
 * option that is marked, whether the menu is folded and where it was scrolled.
 *
 * It is a classic script, with no dependencies, because modules run after the
 * first paint: Vistas/Templates/Components/appFrame.php loads it before it
 * draws the menu and Vistas/Templates/stylebook.php before the screen.
 *
 * FOLDED is in localStorage: the menu stays folded while the user moves inside
 * the module where they folded it, and entering another module shows it again,
 * since it holds that module's navigation. The rest is in sessionStorage,
 * because every tab shares the PHP session but not the page it is on.
 */
(function () {
    "use strict";

    const FOLDED = "menuSidebarCollapsedModule";
    /** {pages: [{page, option}], click: {from, option}}: the option each page belonged to, and the last one clicked. */
    const OPTIONS = "menuSidebarCurrentOption";
    /** {module, scroll} */
    const SCROLL = "menuSidebarState";
    /** The key of the last notice the user closed. */
    const CLOSED_NOTICE = "frameClosedNotice";
    const PAGES_KEPT = 50;
    /** The width up to which the library lays the menu over the page. */
    const NARROW = 900;
    const MAX_BADGE = 99;

    /**
     * A window opened with window.open() ("Nueva ventana", "Duplicar ventana")
     * starts with a copy of its opener's sessionStorage and the opener as
     * referrer. Its first page only keeps what was remembered for that page.
     */
    const isFirstPageOfTab = window.history.length <= 1;

    let frame = null;
    let module = "";
    let options = [];
    let memory = { pages: [], click: null };
    let setBadge = () => {};

    /** window.URL and not URL, which several legacy scripts declare as their own constant. */
    function normalize(url) {
        try {
            const { origin, pathname } = new window.URL(url, window.location.href);
            return (origin + pathname.replace(/\/{2,}/g, "/")).replace(/\.php$/i, "").replace(/\/+$/, "").toLowerCase();
        } catch {
            return "";
        }
    }

    const page = normalize(window.location.href);

    function read(storage, key) {
        try {
            return JSON.parse(window[storage].getItem(key));
        } catch {
            return null;
        }
    }

    function write(storage, key, value) {
        try {
            window[storage].setItem(key, JSON.stringify(value));
        } catch {
            // A browser with storage off remembers nothing; the page works the same.
        }
    }

    /** The options of the menu with the names that lead to each: not "Inicio" nor "Ayuda", which belong to no module. */
    function optionsOf(items, names = []) {
        return items.flatMap((item) => {
            const trail = [...names, item.label];
            if (item.children) {
                return optionsOf(item.children, trail);
            }
            return item.href && item.href !== frame.home && !item.target ? [{ item, trail, url: normalize(item.href) }] : [];
        });
    }

    const optionAt = (url) => (url ? options.find((option) => option.url === url) : undefined);

    /**
     * For a page that is not in the menu: the option this same page had before
     * (a form post, or going back), the one clicked in the menu of the page
     * this one was opened from (an option that redirects elsewhere), or the
     * option of that page. So the search, create and edit pages reached from an
     * option keep it. The cover of a module belongs to no option.
     */
    function rememberedOption() {
        if (/\/principal\/modulo(\/|$)/.test(page)) {
            return undefined;
        }
        const optionOf = (address) => memory.pages.find((entry) => entry.page === address)?.option;
        const referrer = isFirstPageOfTab || !document.referrer ? "" : normalize(document.referrer);
        const clicked = referrer !== "" && memory.click?.from === referrer ? memory.click.option : undefined;
        return optionAt(optionOf(page) || clicked || (referrer && optionOf(referrer)));
    }

    function remember(option) {
        memory.click = null;
        memory.pages = memory.pages.filter((entry) => entry.page !== page);
        if (option) {
            memory.pages = [...memory.pages, { page, option: option.url }].slice(-PAGES_KEPT);
        }
        write("sessionStorage", OPTIONS, memory);
    }

    const withActive = (items, active) => items.map((item) => {
        if (item === active) {
            return { ...item, active: true };
        }
        return item.children ? { ...item, children: withActive(item.children, active) } : item;
    });

    const isNarrow = () => window.innerWidth <= NARROW;

    /** The value is the id alone, not JSON. */
    function isFoldedHere() {
        try {
            const folded = window.localStorage.getItem(FOLDED);
            if (folded !== null && module !== "" && folded !== module) {
                window.localStorage.removeItem(FOLDED);
            }
            return module !== "" && folded === module;
        } catch {
            return false;
        }
    }

    function restoreScroll(menu) {
        const saved = read("sessionStorage", SCROLL);
        if (saved && !isFirstPageOfTab && module !== "" && saved.module === module) {
            menu.scrollTop = saved.scroll || 0;
        }
        const current = menu.querySelector("[aria-current]");
        if (!current) {
            return;
        }
        const optionBox = current.getBoundingClientRect();
        const menuBox = menu.getBoundingClientRect();
        if (optionBox.bottom > menuBox.bottom || optionBox.top < menuBox.top) {
            menu.scrollTop += optionBox.top - menuBox.top - menu.clientHeight / 2;
        }
    }

    window.FrameState = {
        /**
         * The frame as it has to be drawn. The server marks the option whose
         * address is the page's, or the one the page declares; without one,
         * it is looked up in what this tab remembers.
         *
         * @param {object} data  what App\Stylebook\Frame prints
         * @returns {{frame: object, folded: boolean}}
         */
        prepare(data) {
            frame = data;
            if (frame.notice?.dismissible && read("localStorage", CLOSED_NOTICE) === frame.notice.key) {
                frame = { ...frame, notice: null };
            }
            if (!frame.menu) {
                return { frame, folded: false };
            }
            module = String(frame.module.id ?? "");
            options = optionsOf(frame.menu);
            const stored = read("sessionStorage", OPTIONS);
            if (Array.isArray(stored?.pages)) {
                memory = stored;
            }
            const marked = options.find(({ item }) => item.active);
            const current = marked ?? rememberedOption();
            remember(current);
            if (current && !marked) {
                frame = { ...frame, menu: withActive(frame.menu, current.item), trail: current.trail };
            }
            const isFolded = isFoldedHere();
            return { frame, folded: isFolded || isNarrow() };
        },

        /**
         * Once the menu is drawn: puts it where it was in the page before, and
         * moves it only if the current option is out of view.
         *
         * @param {HTMLElement|null} menu  the element that scrolls
         * @param {(href: string, value: string, title: string) => void} [badgeSetter]  for badge()
         */
        attach(menu, badgeSetter) {
            setBadge = badgeSetter ?? setBadge;
            if (!menu) {
                return;
            }
            restoreScroll(menu);
            window.addEventListener("pagehide", () => {
                if (module !== "") {
                    write("sessionStorage", SCROLL, { module, scroll: menu.scrollTop });
                }
            });
            menu.addEventListener("click", (event) => {
                const link = event.target.closest("a[href]");
                const option = link && optionAt(normalize(link.href));
                // With one of these keys the option opens in another tab and this page stays.
                if (option && !event.ctrlKey && !event.metaKey && !event.shiftKey) {
                    memory.click = { from: page, option: option.url };
                    write("sessionStorage", OPTIONS, memory);
                }
            }, true);
        },

        /** The user folded or opened the menu. On a phone it is always folded at first, so nothing is kept. */
        fold(isFolded) {
            if (isNarrow()) {
                return;
            }
            try {
                if (isFolded && module !== "") {
                    window.localStorage.setItem(FOLDED, module);
                } else {
                    window.localStorage.removeItem(FOLDED);
                }
            } catch {
                // As in write().
            }
        },

        /** The user closed the notice of the bar: it stays closed until the server gives another key. */
        closeNotice() {
            if (frame.notice?.dismissible) {
                write("localStorage", CLOSED_NOTICE, frame.notice.key);
            }
        },

        /**
         * The help of the page's module (AyudaController::rapida). It never
         * fails: without an answer, `status` is false and `message` says so.
         *
         * @returns {Promise<{status: boolean, title: string, url: string, articles: {title: string, url: string}[], message?: string}>}
         */
        async readHelp() {
            const unavailable = {
                status: false,
                title: "Ayuda",
                url: frame.links.help,
                articles: [],
                message: "La ayuda no está disponible en este momento. Intente de nuevo más tarde.",
            };
            try {
                const response = await fetch(frame.links.helpData, { headers: { Accept: "application/json" }, credentials: "same-origin" });
                return response.ok ? { ...unavailable, ...await response.json() } : unavailable;
            } catch {
                return unavailable;
            }
        },

        /**
         * Changes the number of an option, counted by the server when the page
         * loaded (App\Navigation\OptionBadges), after the page changes it.
         *
         * @param {string} route  as in the menu: "mipg/procesos/tareas/buscar"
         * @param {number} count
         */
        badge(route, count) {
            const option = optionAt(normalize(frame.home.replace(/principal\/inicio$/, route)));
            if (option) {
                const label = count > MAX_BADGE ? `${MAX_BADGE}+` : String(count);
                setBadge(option.item.href, count > 0 ? label : "", count > 0 ? `${count} ${count === 1 ? "pendiente" : "pendientes"}` : "");
            }
        },
    };
})();
