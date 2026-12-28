/** Requests to the server, and whether one is under way. */
import { page } from "./page.js";

const { computed, ref } = Vue;
const pending = ref(0);

export const isWaiting = computed(() => pending.value > 0);

async function request(url, options, isQuiet) {
    pending.value += isQuiet ? 0 : 1;
    try {
        const response = await fetch(url, options);
        const answer = await response.json();
        // A field the server did not accept (validate()) comes without `status`.
        return !response.ok && answer.status === undefined ? { status: false, msg: answer.message ?? "Datos no válidos." } : answer;
    } catch {
        return { status: false, msg: "No se pudo comunicar con el servidor." };
    } finally {
        pending.value -= isQuiet ? 0 : 1;
    }
}

/** Reads JSON without the loading over the page: what a panel shows by itself. */
export const read = (path) => request(`${page.url}/${path}`, { headers: { Accept: "application/json" } }, true);

/**
 * The endpoints under a path.
 *
 * @param {string} path  "presupuesto/procesos/solicitud-cdp"
 */
export function server(path) {
    const urlOf = (route) => `${page.url}/${path}/${route}`;
    return {
        urlOf,
        /** @returns {Promise<{status: boolean, msg?: string}>} `quiet`: the screen shows by itself that it is waiting. */
        post(route, data = {}, { quiet = false } = {}) {
            const body = new FormData();
            Object.entries(data).forEach(([name, value]) => body.append(name, value ?? ""));
            return request(urlOf(route), { method: "POST", body }, quiet);
        },
    };
}

/** Posts the data to a page that opens in another tab: a PDF, an Excel. */
export function openDocument(url, data) {
    const form = Object.assign(document.createElement("form"), { method: "post", target: "_blank", action: url, hidden: true });
    Object.entries(data).forEach(([name, value]) => form.append(Object.assign(document.createElement("input"), { type: "hidden", name, value: value ?? "" })));
    document.body.append(form);
    form.submit();
    form.remove();
}
