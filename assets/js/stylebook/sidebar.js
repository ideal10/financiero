/**
 * What the menu remembers, under the same keys the other pages read
 * (Vistas/Templates/Components/sidebarState.php), so going from one kind of
 * page to the other keeps it as it was.
 */
const { ref, watch } = Vue;
const FOLDED = "menuSidebarCollapsedModule";
const OPTIONS = "menuSidebarCurrentOption";
/** The width under which the library lays the menu over the page. */
const NARROW = 900;

/** Whether the menu is folded: in the module where the user folded it, and always on a phone. */
export function useFoldedMenu(moduleId) {
    const module = String(moduleId ?? "");
    const isNarrow = window.innerWidth <= NARROW;
    const isFolded = ref(isNarrow || (module !== "" && localStorage.getItem(FOLDED) === module));
    watch(isFolded, (value) => {
        if (!isNarrow) {
            localStorage.setItem(FOLDED, value ? module : "");
        }
    });
    return isFolded;
}

/** Leaves the option of this page, so a page opened from it that is not in the menu shows the same one. */
export function rememberOption(items) {
    const active = findActive(items);
    if (!active) {
        return;
    }
    const plain = (url) => { const { origin, pathname } = new URL(url, window.location.href); return (origin + pathname.replace(/\/{2,}/g, "/")).replace(/\.php$/i, "").replace(/\/+$/, "").toLowerCase(); };
    const here = plain(window.location.href);
    let kept = [];
    try {
        kept = JSON.parse(sessionStorage.getItem(OPTIONS))?.pages ?? [];
    } catch { /* Whatever is there is not ours: start again. */ }
    const pages = [...kept.filter(({ page }) => page !== here), { page: here, option: plain(active.href) }].slice(-50);
    sessionStorage.setItem(OPTIONS, JSON.stringify({ pages, click: null }));
}

function findActive(items) {
    for (const item of items) {
        const found = item.active ? item : findActive(item.children ?? []);
        if (found) {
            return found;
        }
    }
    return null;
}
