import assert from "node:assert/strict";
import { readFileSync } from "node:fs";
import { test } from "node:test";
import vm from "node:vm";

const SOURCE = readFileSync(new URL("../../assets/js/stylebook/frame_state.js", import.meta.url), "utf8");
const APP = "https://demo.test/financiero/";
const CDP = "presupuesto/procesos/solicitud-cdp/crear";
const BLOCKS = "adm-bloqueos.php";
const PREDIAL = "tesoreria/predial";

function storage() {
    const values = new Map();
    return { getItem: (key) => values.get(key) ?? null, setItem: (key, value) => values.set(key, String(value)), removeItem: (key) => values.delete(key) };
}

/** A tab of the browser: its storage lasts from one page to the next. */
const tab = (localStorage = storage()) => ({ localStorage, sessionStorage: storage(), pages: 2 });

const menu = (active = "") => {
    const option = (label, route) => ({ label, href: APP + route, badge: "", active: route === active });
    return [
        { label: "Inicio", href: `${APP}principal/inicio` },
        { label: "Procesos", badge: "", children: [
            option("Solicitud de CDP", CDP),
            { label: "Bloqueos", children: [option("Bloquear", BLOCKS), option("Bloquear otra vez", BLOCKS)] },
        ] },
        option("Predial", PREDIAL),
        { label: "Ayuda", href: `${APP}principal/ayuda`, target: "_blank" },
    ];
};

/** Opens a page in the tab, as its scripts see it. */
function open(tab, route, { from = "", active = "", module = 3, width = 1440, answer = null, bar = false, notice = null } = {}) {
    const listeners = {};
    const window = {
        URL, innerWidth: width, history: { length: tab.pages }, location: { href: APP + route },
        localStorage: tab.localStorage, sessionStorage: tab.sessionStorage,
        addEventListener: (name, listener) => { listeners[name] = listener; },
    };
    const asked = [];
    const fetch = async (url) => { asked.push(url); return answer ?? Promise.reject(new Error("offline")); };
    vm.runInNewContext(SOURCE, { window, document: { referrer: from && APP + from }, fetch });
    const data = {
        home: `${APP}principal/inicio`, module: { id: module, name: "Presupuesto" }, menu: bar ? null : menu(active), trail: active ? ["El del servidor"] : [], notice,
        links: { help: `${APP}principal/ayuda`, helpData: `${APP}principal/ayuda-rapida?modulo=3` },
    };
    const { frame, folded } = window.FrameState.prepare(data);
    return { state: window.FrameState, frame, folded, asked, leave: () => listeners.pagehide?.(), trail: [...frame.trail] };
}

/** The element that scrolls, 100 px high, with the current option at `optionTop` of its content. */
function drawn(optionTop = null) {
    const listeners = {};
    const element = {
        scrollTop: 0, clientHeight: 100,
        getBoundingClientRect: () => ({ top: 54, bottom: 154 }),
        querySelector: () => optionTop === null ? null : { getBoundingClientRect: () => ({ top: 54 + optionTop - element.scrollTop, bottom: 74 + optionTop - element.scrollTop }) },
        addEventListener: (name, listener) => { listeners[name] = listener; },
        click: (route, keys = {}) => listeners.click({ target: { closest: () => route && { href: APP + route } }, ...keys }),
    };
    return element;
}

test("the option marked by the server stays, and the frame is the same one", () => {
    const { frame, trail } = open(tab(), CDP, { active: CDP });
    assert.deepEqual(trail, ["El del servidor"]);
    assert.equal(frame.menu[1].children[0].active, true);
});

test("a page that is not in the menu takes the option of the page it was opened from", () => {
    const browser = tab();
    open(browser, CDP, { active: CDP });
    const { frame, trail } = open(browser, "presup-editar.php?id=4", { from: CDP });
    assert.deepEqual(trail, ["Procesos", "Solicitud de CDP"]);
    assert.equal(frame.menu[1].children[0].active, true);
    assert.equal(open(browser, "presup-imprimir.php", { from: "presup-editar.php" }).trail[1], "Solicitud de CDP");
});

test("a page keeps its own option after a form post or going back, whatever opened it", () => {
    const browser = tab();
    open(browser, CDP, { active: CDP });
    open(browser, "presup-editar.php", { from: CDP });
    open(browser, BLOCKS, { active: BLOCKS });
    assert.deepEqual(open(browser, "presup-editar.php", { from: BLOCKS }).trail, ["Procesos", "Solicitud de CDP"]);
    assert.deepEqual(open(browser, "presup-editar.php").trail, ["Procesos", "Solicitud de CDP"]);
});

test("an option that opens another address keeps the highlight, once", () => {
    const browser = tab();
    const page = open(browser, CDP, { active: CDP });
    const element = drawn();
    page.state.attach(element);
    element.click(PREDIAL);
    assert.deepEqual(open(browser, "teso-otra.php", { from: CDP }).trail, ["Predial"]);
    assert.deepEqual(open(browser, "teso-tercera.php", { from: CDP }).trail, ["Procesos", "Solicitud de CDP"]);
});

test("a click that opens another tab, on Inicio or outside the options is not remembered", () => {
    for (const [route, keys] of [[PREDIAL, { ctrlKey: true }], [PREDIAL, { metaKey: true }], [PREDIAL, { shiftKey: true }], ["principal/inicio", {}], ["principal/ayuda", {}], [null, {}]]) {
        const browser = tab();
        const element = drawn();
        open(browser, CDP, { active: CDP }).state.attach(element);
        element.click(route, keys);
        assert.deepEqual(open(browser, "teso-otra.php", { from: CDP }).trail, ["Procesos", "Solicitud de CDP"]);
    }
});

test("the option marked by the server goes before the memory, and the pages opened from there take it", () => {
    const browser = tab();
    open(browser, CDP, { active: CDP });
    assert.deepEqual(open(browser, "teso-otra.php", { from: CDP, active: PREDIAL }).trail, ["El del servidor"]);
    assert.deepEqual(open(browser, "teso-tercera.php", { from: "teso-otra.php" }).trail, ["Predial"]);
});

test("of two options with the same address only the first one is marked", () => {
    const browser = tab();
    open(browser, BLOCKS, { active: BLOCKS });
    const { frame, trail } = open(browser, "otra.php", { from: BLOCKS });
    assert.deepEqual([...frame.menu[1].children[1].children].map(({ active }) => active), [true, false]);
    assert.deepEqual(trail, ["Procesos", "Bloqueos", "Bloquear"]);
});

test("the cover of a module takes no option", () => {
    const browser = tab();
    open(browser, CDP, { active: CDP });
    assert.deepEqual(open(browser, "principal/modulo/presupuesto", { from: CDP }).trail, []);
    assert.deepEqual(open(browser, "principal/modulo", { from: CDP }).trail, []);
});

test("an address is the same with .php, capitals, double slashes, a slash at the end or a query", () => {
    const browser = tab();
    open(browser, CDP, { active: CDP });
    open(browser, "Presup-Editar.php?id=1", { from: `${CDP}/?a=1` });
    assert.equal(open(browser, "/presup-editar/").trail[1], "Solicitud de CDP");
});

test("a duplicated window ignores the copied click, referrer and scroll, not the option of that same page", () => {
    const browser = tab();
    const element = drawn();
    open(browser, CDP, { active: CDP }).state.attach(element);
    element.scrollTop = 40;
    element.click(PREDIAL);
    browser.sessionStorage.setItem("menuSidebarState", JSON.stringify({ module: "3", scroll: 40 }));
    browser.pages = 1;
    const copy = open(browser, "teso-otra.php", { from: CDP });
    const copied = drawn();
    copy.state.attach(copied);
    assert.deepEqual(copy.trail, []);
    assert.equal(copied.scrollTop, 0);
    assert.deepEqual(open(browser, CDP, { from: CDP }).trail, ["Procesos", "Solicitud de CDP"]);
});

test("fifty pages are remembered", () => {
    const browser = tab();
    Array.from({ length: 60 }, (_, index) => open(browser, `pagina-${index}.php`, { active: CDP }));
    const { pages } = JSON.parse(browser.sessionStorage.getItem("menuSidebarCurrentOption"));
    assert.equal(pages.length, 50);
    assert.equal(pages[49].page, `${APP}pagina-59`);
});

test("the menu stays folded in its module and another module opens it for good", () => {
    const browser = tab();
    open(browser, CDP).state.fold(true);
    assert.equal(browser.localStorage.getItem("menuSidebarCollapsedModule"), "3");
    assert.equal(open(browser, CDP).folded, true);
    assert.equal(open(browser, "principal/inicio", { bar: true, module: null }).folded, false);
    assert.equal(open(browser, CDP).folded, true);
    assert.equal(open(browser, CDP, { module: 7 }).folded, false);
    assert.equal(open(browser, CDP).folded, false);
});

test("opening the menu forgets the fold", () => {
    const browser = tab();
    open(browser, CDP).state.fold(true);
    open(browser, CDP).state.fold(false);
    assert.equal(browser.localStorage.getItem("menuSidebarCollapsedModule"), null);
});

test("on a phone the menu starts folded and the fold of the computer is not touched", () => {
    const browser = tab();
    const phone = open(browser, CDP, { width: 800 });
    assert.equal(phone.folded, true);
    phone.state.fold(true);
    assert.equal(open(browser, CDP).folded, false);
});

test("the scroll is kept inside the module", () => {
    const browser = tab();
    const page = open(browser, CDP);
    const element = drawn();
    page.state.attach(element);
    element.scrollTop = 70;
    page.leave();
    const next = drawn();
    open(browser, BLOCKS).state.attach(next);
    assert.equal(next.scrollTop, 70);
    const other = drawn();
    open(browser, BLOCKS, { module: 7 }).state.attach(other);
    assert.equal(other.scrollTop, 0);
});

test("the menu moves to the current option only when it is out of view", () => {
    const seen = drawn(60);
    open(tab(), CDP, { active: CDP }).state.attach(seen);
    assert.equal(seen.scrollTop, 0);
    const hidden = drawn(400);
    open(tab(), CDP, { active: CDP }).state.attach(hidden);
    assert.equal(hidden.scrollTop, 350);
});

test("a page with only the bar has nothing to remember", () => {
    const browser = tab();
    const { state, frame, folded } = open(browser, "principal/inicio", { bar: true, module: null });
    state.attach(null);
    assert.equal(frame.menu, null);
    assert.equal(folded, false);
    assert.equal(browser.sessionStorage.getItem("menuSidebarCurrentOption"), null);
});

test("a browser with its storage off draws the menu the same", () => {
    const broken = { getItem() { throw new Error("off"); }, setItem() { throw new Error("off"); }, removeItem() { throw new Error("off"); } };
    const { state, folded, trail } = open({ localStorage: broken, sessionStorage: broken, pages: 2 }, "otra.php", { active: CDP });
    state.fold(true);
    state.attach(drawn(400));
    assert.equal(folded, false);
    assert.deepEqual(trail, ["El del servidor"]);
});

test("the number of an option changes with its tooltip", () => {
    const { state } = open(tab(), "otra.php");
    const calls = [];
    state.attach(drawn(), (...call) => calls.push(call));
    [1, 3, 120, 0].forEach((count) => state.badge(PREDIAL, count));
    state.badge("no/esta", 5);
    assert.deepEqual(calls, [[APP + PREDIAL, "1", "1 pendiente"], [APP + PREDIAL, "3", "3 pendientes"], [APP + PREDIAL, "99+", "120 pendientes"], [APP + PREDIAL, "", ""]]);
});

test("a notice that was closed stays closed in every tab until its key changes", () => {
    const browser = tab();
    const notice = { tone: "info", message: "Vence el 15", dismissible: true, key: "a" };
    const first = open(browser, CDP, { notice });
    assert.equal(first.frame.notice, notice);
    first.state.closeNotice();
    assert.equal(open(browser, BLOCKS, { notice }).frame.notice, null);
    assert.equal(open(tab(browser.localStorage), "principal/inicio", { notice, bar: true }).frame.notice, null);
    assert.equal(open(browser, CDP, { notice: { ...notice, key: "b" } }).frame.notice.key, "b");
});

test("a notice that cannot be closed always shows", () => {
    const browser = tab();
    const notice = { tone: "danger", message: "Sin contrato", dismissible: false, key: "a" };
    open(browser, CDP, { notice }).state.closeNotice();
    assert.equal(open(browser, CDP, { notice }).frame.notice, notice);
});

test("the help never fails", async () => {
    const articles = [{ title: "Crear una solicitud", url: "https://ayuda.test/1" }];
    const page = open(tab(), CDP, { answer: { ok: true, json: async () => ({ status: true, title: "Ayuda de Presupuesto", url: "https://ayuda.test", articles }) } });
    assert.deepEqual({ ...await page.state.readHelp() }.articles, articles);
    assert.deepEqual(page.asked, [`${APP}principal/ayuda-rapida?modulo=3`]);
    for (const answer of [null, { ok: false }, { ok: true, json: async () => { throw new Error("not JSON"); } }]) {
        const help = await open(tab(), CDP, { answer }).state.readHelp();
        assert.equal(help.status, false);
        assert.equal(help.url, `${APP}principal/ayuda`);
        assert.match(help.message, /no está disponible/);
    }
});
