/**
 * The agenda's notices over any page: an event about to start, a daily
 * reminder or an invitation (AgendaController::avisos). Every page loads it
 * (Vistas/Templates/Components/topBarMark.php and Vistas/Templates/stylebook.php),
 * so it is a plain script with no dependencies.
 *
 * Each part has two classes: its own, which css/style.css draws in the pages
 * of the old style, and the one of the stylebook ("Avisos que se quedan", in
 * "Clases sin Vue" of its site), which has no style in those pages. The icon
 * comes from the script of the stylebook, so only its screens have one.
 *
 * The server hands each notice over once, so what is still open is kept in
 * localStorage: it survives a change of page and shows in every tab, and the
 * tabs take turns to ask, once a minute. It asks with XMLHttpRequest, not
 * fetch, so cargando.js does not show the loading.
 */
(function () {
    "use strict";

    const script = document.currentScript;
    if (!script || window.top !== window) {
        return;
    }

    const EVERY = 60000;
    /** A notice nobody closed leaves after this time. */
    const LIFETIME = 3600000;
    /** The tone of the stylebook for each kind, and the icon toast() gives to that tone. */
    const LOOKS = {
        evento: { tone: "primary", icon: "info" },
        recordatorio: { tone: "warning", icon: "warning" },
        invitacion: { tone: "info", icon: "info" },
    };
    const SVG = "http://www.w3.org/2000/svg";
    const key = `agenda-avisos:${script.dataset.url}:${script.dataset.user}`;
    let box = null;
    /** The card of each notice on the page, by its id. */
    const cards = new Map();

    function read() {
        try {
            const state = JSON.parse(localStorage.getItem(key)) ?? {};
            const since = Date.now() - LIFETIME;
            return { asked: Number(state.asked) || 0, notices: (Array.isArray(state.notices) ? state.notices : []).filter((notice) => notice.at > since) };
        } catch {
            return { asked: 0, notices: [] };
        }
    }

    function write(state) {
        try {
            localStorage.setItem(key, JSON.stringify(state));
        } catch {
            // Without storage the notices last while the page is open.
        }
        paint(state.notices);
    }

    function dismiss(id) {
        const state = read();
        state.notices = state.notices.filter((notice) => notice.id !== id);
        write(state);
    }

    function element(tag, className, text = "") {
        const node = document.createElement(tag);
        node.className = className;
        node.textContent = text;
        return node;
    }

    /** As <ui-icon> draws it, or nothing in a page without the stylebook. */
    function icon(name) {
        const shape = window.Stylebook?.icons?.[name];
        if (!shape) {
            return [];
        }
        const svg = document.createElementNS(SVG, "svg");
        svg.setAttribute("class", "ui-icon ui-toast__icon");
        svg.setAttribute("viewBox", "0 -960 960 960");
        svg.setAttribute("aria-hidden", "true");
        const path = document.createElementNS(SVG, "path");
        path.setAttribute("d", shape);
        svg.append(path);
        return [svg];
    }

    function card(notice) {
        const look = LOOKS[notice.kind] ?? LOOKS.evento;
        const item = element("div", `agenda-aviso agenda-aviso--${notice.kind} ui-toast ui-tone-${look.tone}`);
        const link = element("a", "agenda-aviso__enlace ui-toast__content ui-toast__link");
        link.href = notice.url;
        link.append(element("strong", "agenda-aviso__titulo ui-toast__title", notice.title), element("span", "agenda-aviso__detalle ui-toast__text", notice.detail));
        link.addEventListener("click", () => dismiss(notice.id));
        const close = element("button", "agenda-aviso__cerrar ui-close", "×");
        close.type = "button";
        close.title = "Cerrar el aviso";
        close.setAttribute("aria-label", "Cerrar el aviso");
        close.addEventListener("click", () => dismiss(notice.id));
        item.append(...icon(look.icon), link, close);
        return item;
    }

    /** Takes a card away. If the focus was in it, it goes to the notice that takes its place, or the one before. */
    function remove(id) {
        const item = cards.get(id);
        const next = item.contains(document.activeElement) ? item.nextElementSibling ?? item.previousElementSibling : null;
        cards.delete(id);
        item.remove();
        next?.querySelector("button").focus();
    }

    /** Only what changed: the other cards stay as they are, with their focus, and are not read aloud again. */
    function paint(notices) {
        if (!box) {
            box = element("div", "agenda-avisos ui-notices");
            box.setAttribute("role", "status");
            // A status is read whole at each change, unless it says otherwise.
            box.setAttribute("aria-atomic", "false");
            document.body.append(box);
        }
        const ids = new Set(notices.map((notice) => notice.id));
        [...cards.keys()].filter((id) => !ids.has(id)).forEach(remove);
        notices.filter((notice) => !cards.has(notice.id)).forEach((notice) => {
            const item = card(notice);
            cards.set(notice.id, item);
            box.append(item);
        });
    }

    function ask() {
        const state = read();
        if (document.hidden || Date.now() - state.asked < EVERY - 1000) {
            return;
        }
        write({ ...state, asked: Date.now() });
        const request = new XMLHttpRequest();
        request.open("POST", script.dataset.url);
        request.onload = () => {
            if (request.status === 401) {
                clearInterval(clock);
                return;
            }
            let data = [];
            try {
                data = JSON.parse(request.responseText).data ?? [];
            } catch {
                return;
            }
            if (data.length) {
                const now = Date.now();
                const current = read();
                current.notices.push(...data.map((notice, index) => ({ ...notice, at: now, id: `${now}-${index}` })));
                write(current);
            }
        };
        request.send();
    }

    window.addEventListener("storage", (event) => {
        if (event.key === key) {
            paint(read().notices);
        }
    });
    document.addEventListener("visibilitychange", ask);
    const clock = setInterval(ask, 5000);
    paint(read().notices);
    ask();
})();
