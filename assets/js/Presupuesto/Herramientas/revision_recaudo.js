/**
 * Presupuesto > Herramientas > Revisión recaudo vs presupuesto
 * (docs/es/presupuesto/revision-recaudo-presupuesto.md). Los recaudos vienen de
 * Modules\Presupuesto\RevisionRecaudo. Abierto con
 * ?fecha_inicial=&fecha_final=&origen=&estado= se genera de una vez.
 */
import { dateRange, formatNumber, mountScreen, page, server } from "../../stylebook/index.js";
import { useObligatorios } from "../../Contabilidad/Reportes/comun/obligatorios.js";
import { cuantos, pedidos, useReporte } from "../../Contabilidad/Reportes/comun/reporte.js";

const { computed, onMounted, reactive, ref } = Vue;

const BASE = "presupuesto/herramientas/revision-recaudo";
const api = server(BASE);
const { hoy, origenes: ORIGENES, estados: ESTADOS } = page.screen;

const dinero = (key, label) => ({ key, label, format: "money", nowrap: true, fit: true });
const VALORES = [dinero("tesoreria", "Tesorería"), dinero("no_lleva", "Sin rubro"), dinero("presupuesto", "Presupuesto"), dinero("diferencia", "Falta por pasar")];

const COLUMNAS = [
    { key: "origen", label: "Recaudo", secondary: "documento", width: "10rem" },
    { key: "fecha", label: "Fecha", format: "date", align: "center", nowrap: true, fit: true },
    { key: "tercero", label: "Tercero", secondary: "resumido" },
    ...VALORES,
    { key: "estado", label: "Estado", align: "center", nowrap: true, fit: true },
    { key: "motivo", label: "Motivo", width: "13rem" },
];

const COLUMNAS_RESUMEN = [
    { key: "origen", label: "Recaudo" },
    { key: "documentos", label: "Documentos", format: "number", nowrap: true, fit: true },
    { key: "por_revisar", label: "Por revisar", format: "number", nowrap: true, fit: true },
    ...VALORES,
];

/** La descripción completa está en el recaudo y en el Excel: aquí alargaría las filas. */
const LARGO_DETALLE = 70;
const enLinea = (fila) => ({
    ...fila,
    documento: `N.° ${fila.numero}`,
    resumido: fila.detalle.length > LARGO_DETALLE ? `${fila.detalle.slice(0, LARGO_DETALLE).trimEnd()}…` : fila.detalle,
});

mountScreen({
    setup() {
        const filtros = reactive({
            fecha_inicial: pedidos.get("fecha_inicial") ?? `${hoy.slice(0, 4)}-01-01`,
            fecha_final: pedidos.get("fecha_final") ?? hoy,
            origen: pedidos.get("origen") ?? "",
            estado: pedidos.get("estado") ?? "revisar",
        });
        const pestana = ref("resumen");
        const { errores, revisar } = useObligatorios(filtros, { fecha_inicial: "Escoja las dos fechas", fecha_final: "Escoja las dos fechas" });
        const { generar: pedir, exportar, ...tabla } = useReporte(api, {
            base: `${page.url}/${BASE}`,
            ruta: "ver",
            leerFiltros: () => ({ ...filtros }),
            leer: ({ filas, total_filas, resumen, total, no_leidos }) => ({ lineas: filas.map(enLinea), totales: { tercero: "Total", ...total_filas }, resumen, total: { origen: "Total", ...total }, noLeidos: no_leidos }),
            notas: {
                inicial: "Escoja el periodo y pulse Generar. Se compara cada recaudo activo de Tesorería con lo que suma en la ejecución de ingresos.",
                generado: ({ noLeidos }) => (noLeidos.length
                    ? `No se pudo leer: ${noLeidos.join(", ")}. Lo demás sí se revisó.`
                    : "Falta por pasar es lo de Tesorería menos lo que no tiene rubro y lo que ya está en el presupuesto; en negativo, pasó de más."),
            },
            formatos: ["excel"],
            rutaDe: () => "excel",
        });
        const { reporte } = tabla;

        function generar() {
            if (revisar()) {
                pedir();
            }
        }

        onMounted(() => {
            if (pedidos.has("fecha_inicial")) {
                generar();
            }
        });

        return {
            ...tabla, COLUMNAS, COLUMNAS_RESUMEN, ESTADOS, ORIGENES, errores, exportar, filtros, generar, pestana,
            PESTANAS: [{ value: "resumen", label: "Por tipo de recaudo" }, { value: "documentos", label: "Documentos" }],
            /** Del resumen a los documentos de ese recaudo. */
            async verOrigen({ clave }) {
                filtros.origen = clave;
                pestana.value = "documentos";
                await pedir();
            },
            abrir({ enlace }) {
                if (enlace) {
                    window.open(`${page.url}/${enlace}`, "_blank");
                }
            },
            titulo: computed(() => {
                if (reporte.value === null) {
                    return "Recaudos";
                }
                const { total, filtros: { fecha_inicial: desde, fecha_final: hasta } } = reporte.value;
                const cuales = pestana.value === "resumen" ? `${cuantos(total.por_revisar, "recaudo", "recaudos")} por revisar de ${formatNumber(total.documentos, 0)}` : cuantos(reporte.value.lineas.length, "recaudo", "recaudos");
                return `${cuales} ${dateRange(desde, hasta)}`;
            }),
            vacio: computed(() => (reporte.value ? "Ningún recaudo quedó así en el periodo." : "Genere la revisión para ver los recaudos.")),
        };
    },
    template: `
        <app-frame @action="exportar">
            <div class="ui-page">
                <ui-page-title title="Revisar Recaudo contra Presupuesto" icon="calculator" />
                <ui-alert tone="warning" :hint="!isDesactualizado">{{ nota }}</ui-alert>
                <ui-filters :buttons="false" @search="generar">
                    <period-field class="ui-span-3" v-model:from="filtros.fecha_inicial" v-model:to="filtros.fecha_final" required :error="errores.fecha_inicial || errores.fecha_final" />
                    <ui-combobox class="ui-span-2" label="Tipo de recaudo" clearable placeholder="Todos" :options="ORIGENES" :model-value="filtros.origen" @update:model-value="filtros.origen = $event ?? ''" />
                    <ui-select class="ui-span-2" label="Documentos que se listan" v-model="filtros.estado" :options="ESTADOS" />
                    <ui-button type="submit" variant="primary" label="Generar" :loading="isGenerando" />
                </ui-filters>
                <div class="ui-page__results">
                    <h2 class="ui-page__title">{{ titulo }}</h2>
                    <ui-segmented v-model="pestana" label="Ver" :options="PESTANAS" />
                </div>
                <ui-table v-if="pestana === 'resumen'" fill caption="Recaudo y presupuesto por tipo de recaudo" row-key="clave" :columns="COLUMNAS_RESUMEN" :rows="reporte?.resumen ?? []" :totals="reporte?.total" :empty="vacio" openable open-text="Doble clic para ver sus documentos" @open="verOrigen" />
                <ui-table v-else fill caption="Recaudos y su presupuesto" :row-key="(fila) => fila.origen + fila.numero" :columns="COLUMNAS" :rows="visibles" :totals="reporte?.totales" :empty="vacio" openable open-text="Doble clic para abrir el recaudo" @open="abrir" @end="mostrarMas">
                    <template #cell-estado="{ row }"><ui-status :tone="row.tono" :label="row.estado_nombre" /></template>
                </ui-table>
            </div>
        </app-frame>`,
});
