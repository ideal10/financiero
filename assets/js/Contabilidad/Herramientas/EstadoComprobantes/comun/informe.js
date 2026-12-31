/**
 * <informe-periodo>: a report of Estado comprobantes, with its filters, its
 * table and its Excel. A screen gives the filters, the columns and what is its
 * own; the title and the address come from the server (EstadoComprobantesScreen).
 */
import { alert, dateRange, mountScreen, page, server } from "../../../../stylebook/index.js";
import { useObligatorios } from "../../../Reportes/comun/obligatorios.js";
import { URL_REPORTES, cuantos, escribir, pedidos, useReporte } from "../../../Reportes/comun/reporte.js";
import { abrirComprobante } from "../../../Reportes/comun/comprobante.js";

const { computed, onMounted, reactive, ref } = Vue;

const URL_ESTADO = `${page.url}/contabilidad/herramientas/estado-comprobantes`;

export const servidor = (controlador) => server(`Contabilidad/Herramientas/EstadoComprobantes/${controlador}`);

/** The filters, as texts, with what the address brings. */
export const leerDireccion = (iniciales) => reactive(Object.fromEntries(Object.entries(iniciales).map(([clave, valor]) => [clave, pedidos.get(clave) ?? valor])));

export const PERIODO = { fecha: "", fecha2: "" };

/** The page that posts the voucher again, in another tab; "" when its type has none. */
const urlReflejo = ({ reflect_page, voucher_number }) => (reflect_page ? `${page.url}/${reflect_page}?consecutivo=${encodeURIComponent(voucher_number)}` : "");

/**
 * The one of the descuadrados: a type without a page (blank, not null) opens
 * the screen itself, as the legacy one did.
 */
export const reflejoDescuadrado = (fila) => (fila.reflect_page === "" ? `${URL_ESTADO}/${page.screen.ruta}` : urlReflejo(fila));

/** A column with the button that opens it. */
export const COLUMNA_REFLEJAR = { key: "reflejar", label: "Reflejar", align: "center", fit: true };

export const InformePeriodo = {
    props: {
        /** What servidor() gives. */
        api: { type: Object, required: true },
        /** What leerDireccion() gives; the period is asked when it has `fecha`. */
        filtros: { type: Object, required: true },
        /** {filter: what its field says while it is empty}, besides the dates. */
        obligatorios: { type: Object, default: () => ({}) },
        /** What goes to the server with the filters, such as which report it is. */
        fijos: { type: Object, default: () => ({}) },
        columnas: { type: Array, required: true },
        /** What the rows are, one and many. */
        nombre: { type: Array, default: () => ["comprobante", "comprobantes"] },
        vacio: { type: String, required: true },
        inicial: { type: String, default: "Escoja el periodo y pulse Generar." },
        /** (respuesta, filtros) => {lineas, totales?} and whatever else `abrir` needs. */
        leer: { type: Function, default: ({ data }) => ({ lineas: Array.isArray(data) ? data : data.entries }) },
        /** (fila, reporte) => opens it; null when the rows open nothing. */
        abrir: { type: Function, default: ({ voucher_category: categoria, voucher_type_code: tipo, voucher_number: numero }) => abrirComprobante(categoria, tipo, numero) },
        textoAbrir: { type: String, default: "Doble clic en una fila para abrir su comprobante" },
        /** (fila) => what a click does; null when it does nothing. */
        pulsar: { type: Function, default: null },
        /** (fila) => the lines it is made of, under it. */
        detalles: { type: Function, default: null },
        /** [{label, tone, status}]: what the colors of the rows mean. */
        convenciones: { type: Array, default: () => [] },
        /** (fila) => its tone; by default, the one of its `status` in the legend. */
        tono: { type: Function, default: null },
        /** (fila) => whether it goes in bold. */
        negrita: { type: Function, default: () => false },
        reflejo: { type: Function, default: urlReflejo },
        rutaExcel: { type: String, default: "exportar" },
    },
    /** What getDatos answers, before the first report. */
    emits: ["datos"],
    setup(props, { emit, slots }) {
        const { filtros } = props;
        const isPeriodo = "fecha" in filtros;
        const datos = ref({});
        const { errores, revisar } = useObligatorios(filtros, { ...(isPeriodo ? { fecha: "Escoja las dos fechas", fecha2: "Escoja las dos fechas" } : {}), ...props.obligatorios });
        const { generar: pedir, ...tabla } = useReporte(props.api, {
            base: URL_ESTADO,
            ruta: page.screen.ruta,
            fijos: props.fijos,
            leerFiltros: () => ({ ...filtros }),
            leer: props.leer,
            notas: {
                inicial: props.inicial,
                generado: () => (props.abrir ? `${props.textoAbrir}.` : props.inicial),
            },
            formatos: ["excel"],
            rutaDe: () => props.rutaExcel,
        });
        const { reporte } = tabla;
        const tonos = Object.fromEntries(props.convenciones.map(({ status, tone }) => [status, tone]));

        function generar() {
            if (revisar()) {
                pedir();
            }
        }

        onMounted(async () => {
            const respuesta = await props.api.post("getDatos");
            if (!respuesta.status) {
                alert({ title: respuesta.msg, tone: "danger" });
                return;
            }
            if (isPeriodo) {
                filtros.fecha ||= respuesta.fecha;
                filtros.fecha2 ||= respuesta.fecha2;
            }
            datos.value = respuesta;
            emit("datos", respuesta);
            if (Object.keys(filtros).some((clave) => pedidos.has(clave))) {
                generar();
            }
        });

        return {
            ...tabla, datos, errores, escribir, generar, isPeriodo,
            titulo: page.screen.titulo,
            tonoDe: props.tono ?? (({ status }) => tonos[status]),
            /** The cells the screen draws itself, and the ones that are only text. */
            celdas: Object.keys(slots).filter((nombre) => /^(cell|detail)-/.test(nombre)),
            textos: computed(() => props.columnas.filter(({ key }) => key !== COLUMNA_REFLEJAR.key && !slots[`cell-${key}`])),
            resumen: computed(() => {
                if (reporte.value === null) {
                    return props.nombre[1].replace(/^./, (letra) => letra.toUpperCase());
                }
                const { filtros: { fecha, fecha2 }, lineas } = reporte.value;
                return `${cuantos(lineas.length, ...props.nombre)} ${dateRange(fecha, fecha2)}`;
            }),
            sinFilas: computed(() => (reporte.value ? props.vacio : `Genere el informe para ver ${props.nombre[1]}.`)),
        };
    },
    template: `
        <app-frame @action="exportar">
            <div class="ui-page">
                <ui-page-title :title="titulo" icon="tasks" />
                <ui-alert tone="warning" :hint="!isDesactualizado">{{ nota }}</ui-alert>
                <ui-filters :buttons="false" @search="generar">
                    <template v-if="isPeriodo">
                        <period-field class="ui-span-3" v-model:from="filtros.fecha" v-model:to="filtros.fecha2" required :error="errores.fecha || errores.fecha2" />
                    </template>
                    <slot name="filtros" :datos="datos" :errores="errores" />
                    <ui-button type="submit" variant="primary" label="Generar" :loading="isGenerando" />
                </ui-filters>
                <div class="ui-page__results">
                    <h2 class="ui-page__title">{{ resumen }}</h2>
                    <ui-legend v-if="convenciones.length" :items="convenciones" />
                </div>
                <ui-table fill :caption="titulo" :columns="columnas" :rows="visibles" :totals="reporte?.totales" :empty="sinFilas" :row-tone="tonoDe"
                    :clickable="pulsar !== null" :openable="abrir !== null" :open-text="textoAbrir" :details="detalles" @row-click="pulsar?.($event)" @open="abrir($event, reporte)" @end="mostrarMas">
                    <template v-for="columna in textos" #[\`cell-\${columna.key}\`]="{ row, value }"><strong v-if="negrita(row)">{{ escribir(columna, value) }}</strong><template v-else>{{ escribir(columna, value) }}</template></template>
                    <template v-for="celda in celdas" #[celda]="alcance"><slot :name="celda" v-bind="alcance" /></template>
                    <template #cell-reflejar="{ row }"><ui-button v-if="reflejo(row)" variant="ghost" size="sm" icon="mirror" icon-only label="Reflejar el comprobante" :href="reflejo(row)" target="_blank" /></template>
                </ui-table>
                <slot name="ventanas" />
            </div>
        </app-frame>`,
};

/** <campo-tipo-comprobante v-model :tipos>: one of the active types, or all of them. */
export const CampoTipoComprobante = {
    props: { modelValue: { type: String, required: true }, tipos: { type: Array, default: () => [] } },
    emits: ["update:modelValue"],
    setup: (props) => ({ opciones: computed(() => props.tipos.map(({ code, name }) => ({ value: String(code), label: `${code} - ${name}` }))) }),
    template: `<ui-combobox class="ui-span-2" label="Tipo de comprobante" clearable placeholder="Todos" :options="opciones" :model-value="modelValue" @update:model-value="$emit('update:modelValue', $event ?? '')" />`,
};

/** The entries of an account in a period, in another tab; only the auxiliary ones have them. */
export function abrirAuxiliar({ account: cuenta, detail }, { fecha, fecha2 }) {
    if (detail) {
        window.open(`${URL_REPORTES}/auxiliar-cuenta?${new URLSearchParams({ cuenta, fecha, fecha2 })}`, "_blank");
    }
}

/** What identifies the voucher of a row. */
export const COLUMNAS_COMPROBANTE = [
    { key: "voucher_type_name", label: "Tipo de comprobante" },
    { key: "voucher_number", label: "Comprobante", align: "center", fit: true },
    { key: "date", label: "Fecha", format: "date", fit: true },
];

/** A column of money. */
export const valor = (key, label) => ({ key, label, format: "money", fit: true });

/**
 * A report of Estructura: vouchers in a period, one row each.
 *
 * @param {object} opciones
 * @param {string} opciones.controlador
 * @param {object[]} opciones.columnas  after the ones of the voucher
 * @param {string} opciones.vacio
 * @param {string[]} [opciones.nombre]  what the rows are, one and many
 * @param {boolean} [opciones.isPorTipo]  whether it can be of one type of voucher
 * @param {boolean} [opciones.isReflejable]  whether its rows can be posted again
 * @param {(data: object) => object} [opciones.totales]  under the columns
 * @param {object} [opciones.propias]  other props of <informe-periodo>
 */
export function montarEstructura({ controlador, columnas, vacio, nombre, isPorTipo = false, isReflejable = true, totales, propias = {} }) {
    const informe = {
        api: servidor(controlador),
        columnas: [...COLUMNAS_COMPROBANTE, ...columnas, ...(isReflejable ? [COLUMNA_REFLEJAR] : [])],
        vacio,
        ...(nombre ? { nombre } : {}),
        ...(totales ? { leer: ({ data }) => ({ lineas: data.entries, totales: totales(data) }) } : {}),
        ...propias,
    };
    mountScreen({
        components: { InformePeriodo, CampoTipoComprobante },
        setup: () => ({ informe, isPorTipo, filtros: leerDireccion({ ...PERIODO, ...(isPorTipo ? { tipocomprobante: "" } : {}) }) }),
        template: `
            <informe-periodo v-bind="informe" :filtros="filtros">
                <template #filtros="{ datos }"><campo-tipo-comprobante v-if="isPorTipo" v-model="filtros.tipocomprobante" :tipos="datos.tipos" /></template>
            </informe-periodo>`,
    });
}

/**
 * A comparison of the documents of a module with their vouchers.
 *
 * @param {object} opciones
 * @param {string} opciones.controlador
 * @param {object[]} opciones.columnas
 * @param {string[]} opciones.nombre  what the rows are, one and many
 * @param {(fila: object) => void} [opciones.abrir]
 */
export function comparacion({ controlador, columnas, nombre, abrir }) {
    const { fuente, vacio, convenciones } = page.screen;
    return {
        api: servidor(controlador), columnas, nombre, vacio, convenciones,
        ...(fuente ? { fijos: { fuente } } : {}),
        ...(abrir ? { abrir } : {}),
    };
}

/** A comparison that asks only for the period and draws no cell itself. */
export function montarComparacion(opciones) {
    mountScreen({
        components: { InformePeriodo },
        setup: () => ({ informe: comparacion(opciones), filtros: leerDireccion(PERIODO) }),
        template: `<informe-periodo v-bind="informe" :filtros="filtros" />`,
    });
}
