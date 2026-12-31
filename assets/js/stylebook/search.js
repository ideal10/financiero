/**
 * The standard search of the Buscar screens, for <ui-search-page>, against
 * App\Search\SearchInput on the server:
 *
 * - the exact number finds only that document, without the other filters;
 * - the text and the number of a related document look in every date;
 * - the statuses say how many there are in each.
 *
 * The filters stay in the tab: back from Ver, with `?documento=N`, the last
 * search runs again and N is marked.
 */
import { dateRange } from "./dates.js";
import { openDocument } from "./server.js";

const { computed, reactive, ref } = Vue;
const { alert, toDateInput } = window.Stylebook;

/** Rows per page, as in the other Buscar screens; 0 is all of them. */
export const PAGE_SIZES = [25, 50, 100, 250, 500, 1000, 0];

/** The filters that are the number of a document. */
const digits = (text) => String(text ?? "").replace(/\D/g, "");

/**
 * @param {ReturnType<import("./server.js").server>} api  with `busqueda` and the formats it exports to, `excel` or `pdf`
 * @param {{one: string, many: string, numbers?: string[], lists?: string[], dateTo?: string, start?: Object<string, string>}} options
 *   one ("la solicitud") and many ("solicitudes") write the messages; numbers
 *   are the related documents it can look for; lists, its other filters; dateTo, the end date it starts with, today unless said;
 *   start, the filters that start with a value, such as the year of the user, to which clearing goes back
 */
export function useSearch(api, { one, many, numbers = [], lists = [], dateTo = toDateInput(new Date()), start = {} }) {
    const key = `buscar:${api.urlOf("")}`;
    const blank = () => ({
        numero: "", texto: "", valor: null, estado: "", fecha_inicial: "", fecha_final: dateTo,
        ...Object.fromEntries([...numbers, ...lists].map((name) => [name, ""])),
        ...start,
    });
    const ignoresDates = (values) => ["texto", ...numbers].some((name) => String(values[name] ?? "").trim() !== "");
    const asked = new URLSearchParams(window.location.search).get("documento");
    // 0 is a record in some catalogs: the purchase destination 00.
    const marked = /^\d+$/.test(asked ?? "") ? Number(asked) : null;
    const kept = marked === null ? null : readKept(key);

    const filters = reactive({ ...blank(), ...kept?.filters });
    const page = ref(kept?.page ?? 1);
    const perPage = ref(kept?.perPage ?? 25);
    const pages = ref(1);
    const total = ref(0);
    const rows = ref([]);
    const totals = ref({});
    const isLoading = ref(true);
    /** The filters of what is on the table. */
    const searched = ref(null);
    /** Only the answer to the last question counts, whatever order they come in. */
    let question = 0;

    const isExact = computed(() => digits(filters.numero) !== "");
    const isAnyDate = computed(() => isExact.value || ignoresDates(filters));

    async function run(target = 1) {
        const sent = { ...filters, ...Object.fromEntries(["numero", ...numbers].map((name) => [name, digits(filters[name])])) };
        if (!isAnyDate.value && sent.fecha_inicial && sent.fecha_final && sent.fecha_inicial > sent.fecha_final) {
            alert({ title: "La fecha inicial no puede ser mayor que la final.", tone: "warning" });
            return;
        }
        Object.assign(filters, sent);
        const mine = ++question;
        isLoading.value = true;
        const answer = await api.post("busqueda", { ...sent, pagina: target, por_pagina: perPage.value || "" }, { quiet: true });
        if (mine !== question) {
            return;
        }
        isLoading.value = false;
        if (!answer.status) {
            alert({ title: answer.msg, tone: "danger" });
            return;
        }
        rows.value = answer.data;
        total.value = answer.total;
        totals.value = answer.estados;
        page.value = target;
        pages.value = answer.paginas;
        searched.value = sent;
        sessionStorage.setItem(key, JSON.stringify({ filters: sent, page: target, perPage: perPage.value }));
    }

    /** Every page of the last search, made by the server: "excel" or "pdf", the endpoint and the action of the toolbar. */
    function exportAs(format) {
        if (rows.value.length) {
            openDocument(api.urlOf(format), searched.value);
        } else {
            alert({ title: "No puede exportar sin datos.", tone: "warning" });
        }
    }

    return reactive({
        filters, marked, page, perPage, pages, total, rows, totals, isLoading, isExact, isAnyDate, run,
        clear() {
            Object.assign(filters, blank());
            run();
        },
        setStatus(status) {
            filters.estado = status;
            run();
        },
        setPerPage(size) {
            perPage.value = size;
            run();
        },
        /** The options of the statuses, with how many the other filters find in each. The exact number ignores them. */
        statuses: (names, all) => [
            { value: "", label: all, disabled: isExact.value, count: Object.values(totals.value).reduce((sum, status) => sum + status.count, 0) },
            ...Object.entries(names).map(([value, { label }]) => ({ value, label, disabled: isExact.value, count: totals.value[value]?.count ?? 0 })),
        ],
        /** Says what was not found and, if they counted, in which dates. */
        empty: computed(() => {
            const { numero, fecha_inicial: start, fecha_final: end } = searched.value ?? {};
            if (numero) {
                return `No se encontró ${one} ${numero}.`;
            }
            const dates = searched.value && !ignoresDates(searched.value) ? dateRange(start, end) : "";
            return `No se encontraron ${many} ${dates}`.trim() + ".";
        }),
        exportAs,
        excel: () => exportAs("excel"),
    });
}

function readKept(key) {
    try {
        return JSON.parse(sessionStorage.getItem(key));
    } catch {
        return null;
    }
}
