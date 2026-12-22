/**
 * The agenda's notices over any page: an event about to start, a daily
 * reminder or an invitation (AgendaController::avisos). The top bar loads it
 * (Vistas/Templates/Components/topBar.php), in the Vue screens and in the
 * legacy pages, so it is a plain script with no dependencies.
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
    const key = `agenda-avisos:${script.dataset.url}:${script.dataset.user}`;
    let box = null;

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

    function card(notice) {
        const item = element("div", `agenda-aviso agenda-aviso--${notice.kind}`);
        const link = element("a", "agenda-aviso__enlace");
        link.href = notice.url;
        link.append(element("strong", "agenda-aviso__titulo", notice.title), element("span", "agenda-aviso__detalle", notice.detail));
        link.addEventListener("click", () => dismiss(notice.id));
        const close = element("button", "agenda-aviso__cerrar", "×");
        close.type = "button";
        close.title = "Cerrar el aviso";
        close.setAttribute("aria-label", "Cerrar el aviso");
        close.addEventListener("click", () => dismiss(notice.id));
        item.append(link, close);
        return item;
    }

    function paint(notices) {
        if (!box) {
            box = element("div", "agenda-avisos");
            box.setAttribute("role", "status");
            document.body.append(box);
        }
        box.replaceChildren(...notices.map(card));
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
