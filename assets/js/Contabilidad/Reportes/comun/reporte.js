/**
 * What the reports of Contabilidad with a Generar button share: the report on
 * the table, whether the filters changed after it, its files and the address,
 * which keeps the filters so the page can be opened again with them.
 */
import { alert, formatDate, formatMoney, formatNumber, openDocument, page, useRowBlocks, useToolbar } from "../../../stylebook/index.js";

const { computed, ref, shallowRef } = Vue;

export const URL_REPORTES = `${page.url}/contabilidad/reportes`;

/** The filters in the address. */
export const pedidos = new URLSearchParams(window.location.search);

export const opcionDe = ({ code, name }) => ({ value: code, label: `${code} - ${name}` });

export const bandera = (isOn) => (isOn ? "1" : "0");

/** The value of a cell, for the ones a screen draws itself. */
export function escribir({ format, decimals }, valor) {
    if (valor === undefined || valor === null) {
        return "";
    }
    if (typeof format === "function") {
        return format(valor);
    }
    if (format === "money") {
        return formatMoney(valor);
    }
    if (format === "number") {
        return formatNumber(valor, decimals ?? 0);
    }
    return format === "date" ? formatDate(valor) : valor;
}

/** "1 cuenta", "12 cuentas" */
export const cuantos = (cantidad, uno, muchos) => `${cantidad} ${cantidad === 1 ? uno : muchos}`;

/**
 * Call it in the setup of the screen.
 *
 * @param {object} api  what server() gives; it answers getReporte and exportar
 * @param {object} opciones
 * @param {string} opciones.ruta  the page, under `base`
 * @param {string} [opciones.base]  contabilidad/reportes when it is not given
 * @param {Object<string, string>} [opciones.fijos]  what goes to the server with the filters and is not in the address; reactive when it changes
 * @param {() => Object<string, string>} opciones.leerFiltros  the filters as the server reads them
 * @param {(respuesta: object, filtros: Object<string, string>) => {lineas: object[], totales: object}} opciones.leer
 * @param {{inicial: string, generado: (reporte: object) => string}} opciones.notas
 * @param {string[]} opciones.formatos  the buttons of the toolbar that need a report
 * @param {(formato: string) => string} [opciones.rutaDe]  the endpoint of each file
 * @param {(formato: string, reporte: object) => boolean} [opciones.isDisponible]  whether the report has that file; all of them when it is not given
 */
export function useReporte(api, { ruta, base = URL_REPORTES, fijos = {}, leerFiltros, leer, notas, formatos, rutaDe = () => "exportar", isDisponible = () => true }) {
    /** {filtros, lineas, totales…}: the filters it was made with and what `leer` gives; null while there is none. */
    const reporte = shallowRef(null);
    const isGenerando = ref(false);
    const { visible: visibles, showMore: mostrarMas } = useRowBlocks(() => reporte.value?.lineas ?? []);
    const isDesactualizado = computed(() => reporte.value !== null && Object.entries(leerFiltros()).some(([clave, valor]) => reporte.value.filtros[clave] !== valor));

    useToolbar(() => Object.fromEntries(formatos.map((formato) => [formato, reporte.value !== null && isDisponible(formato, reporte.value)])));

    return {
        reporte, isGenerando, isDesactualizado, visibles, mostrarMas,
        nota: computed(() => {
            if (isDesactualizado.value) {
                return "Cambió los filtros: la tabla y las exportaciones siguen con los anteriores. Pulse Generar para actualizarlas.";
            }
            return reporte.value === null ? notas.inicial : notas.generado(reporte.value);
        }),
        async generar() {
            if (isGenerando.value) {
                return;
            }
            const filtros = leerFiltros();
            isGenerando.value = true;
            const respuesta = await api.post("getReporte", { ...filtros, ...fijos });
            isGenerando.value = false;
            if (!respuesta.status) {
                alert({ title: "No se generó el reporte", message: respuesta.msg, tone: "warning" });
                return;
            }
            reporte.value = { filtros, ...leer(respuesta, filtros) };
            const params = new URLSearchParams(Object.entries(filtros).filter(([, valor]) => valor !== ""));
            window.history.replaceState(null, "", `${base}/${ruta}?${params}`);
        },
        /** The server makes the file again with the filters of the last Generar. */
        exportar: (formato) => openDocument(api.urlOf(rutaDe(formato)), { ...reporte.value.filtros, ...fijos, formato }),
    };
}
