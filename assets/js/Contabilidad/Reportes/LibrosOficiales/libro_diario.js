/**
 * Contabilidad > Libros oficiales > Libro diario (docs/es/contabilidad/libros-oficiales.md).
 * The lines come from Modules\Contabilidad\LibroDiario. Opened with
 * ?periodo1=&anio=&orden=&resumido= it generates right away.
 */
import { alert, mountScreen, server } from "../../../stylebook/index.js";
import { COLUMNAS_COMPROBANTE, abrirComprobante } from "../comun/comprobante.js";
import { useObligatorios } from "../comun/obligatorios.js";
import { bandera, cuantos, escribir, pedidos, useReporte } from "../comun/reporte.js";
import { OBLIGATORIOS, enOracion, nombreDelMes, opcionesDeMes } from "./meses.js";

const { computed, onMounted, reactive, ref } = Vue;

const api = server("Contabilidad/Reportes/LibroDiario");

/** OrdenLibroDiario */
const POR_FECHA = "1";
const POR_COMPROBANTE = "2";

const COLUMNAS = [
    ...COLUMNAS_COMPROBANTE.slice(0, 3),
    { key: "account", label: "Cuenta", nowrap: true, fit: true },
    { key: "account_name", label: "Nombre cuenta" },
    { key: "cost_center", label: "CC", align: "center", fit: true },
    { key: "third_party_name", label: "Tercero" },
    { key: "detail", label: "Detalle" },
    { key: "debit", label: "Débito", format: "money", fit: true },
    { key: "credit", label: "Crédito", format: "money", fit: true },
];

/** The row that names a group, under the column it is ordered by. */
function bandaDe({ group, account, account_name }, orden) {
    if (orden === POR_FECHA) {
        return { isBanda: true, date: group };
    }
    return orden === POR_COMPROBANTE ? { isBanda: true, voucher_type_name: group } : { isBanda: true, account, account_name };
}

/** The lines, with the name of each group before it and, between two dates, what goes until then. */
const conBandas = (lineas, orden) => lineas.flatMap((linea, indice) => [
    ...(linea.starts_group && indice > 0 && orden === POR_FECHA ? [{ isBanda: true, detail: "Acumulado", debit: linea.debits_before, credit: linea.credits_before }] : []),
    ...(linea.starts_group ? [bandaDe(linea, orden)] : []),
    linea,
]);

mountScreen({
    setup() {
        const meses = ref([]);
        const anios = ref([]);
        const ordenes = ref([]);
        const filtros = reactive({
            periodo1: pedidos.get("periodo1") ?? "",
            anio: pedidos.get("anio") ?? "",
            orden: pedidos.get("orden") ?? "",
            resumido: pedidos.get("resumido") === "1",
        });
        const { errores, revisar } = useObligatorios(filtros, OBLIGATORIOS);
        const { generar, ...tabla } = useReporte(api, {
            ruta: "libro-diario",
            /** LibroDiarioRequest */
            leerFiltros: () => ({ ...filtros, resumido: bandera(filtros.resumido) }),
            leer: ({ data: { entries, total_debits: debit, total_credits: credit } }, { orden }) => ({
                lineas: conBandas(entries, orden),
                cantidad: entries.length,
                totales: { detail: "Totales", debit, credit },
            }),
            notas: {
                inicial: "Escoja el mes y el año, y pulse Generar.",
                generado: () => "Doble clic en una línea para abrir su comprobante.",
            },
            formatos: ["pdf", "excel", "csv"],
        });
        const { reporte } = tabla;

        onMounted(async () => {
            const datos = await api.post("getDatos");
            if (!datos.status) {
                alert({ title: datos.msg, tone: "danger" });
                return;
            }
            meses.value = opcionesDeMes(datos.meses);
            anios.value = datos.anios.map(String);
            ordenes.value = datos.ordenes.map(({ code, name }) => ({ value: String(code), label: enOracion(name) }));
            filtros.orden ||= ordenes.value[0]?.value ?? "";
            if (pedidos.has("periodo1")) {
                generar();
            }
        });

        return {
            ...tabla, COLUMNAS, errores, escribir, filtros, meses, anios, ordenes,
            generar() {
                if (revisar()) {
                    generar();
                }
            },
            abrir({ isBanda, voucher_category: categoria, voucher_type: tipo, voucher_number: numero }) {
                if (!isBanda) {
                    abrirComprobante(categoria, tipo, numero);
                }
            },
            titulo: computed(() => (reporte.value ? `${cuantos(reporte.value.cantidad, "línea", "líneas")} de ${nombreDelMes(meses.value, reporte.value.filtros)}` : "Líneas")),
            vacio: computed(() => (reporte.value ? "No hay movimientos en el mes." : "Genere el libro para ver las líneas.")),
        };
    },
    template: `
        <app-frame @action="exportar">
            <div class="ui-page">
                <ui-page-title title="Ver Libro Diario" icon="book" />
                <ui-alert tone="warning" :hint="!isDesactualizado">{{ nota }}</ui-alert>
                <ui-filters :buttons="false" @search="generar">
                    <ui-select v-model="filtros.periodo1" label="Mes" required placeholder="Seleccione" :options="meses" :error="errores.periodo1" />
                    <ui-select v-model="filtros.anio" label="Año" required placeholder="Seleccione" :options="anios" :error="errores.anio" />
                    <ui-segmented class="ui-span-auto" v-model="filtros.orden" label="Ordenar por" :options="ordenes" />
                    <ui-tooltip class="ui-span-auto" text="Un renglón por comprobante o, al ordenar por cuenta, por cuenta"><ui-switch v-model="filtros.resumido" label="Resumido" /></ui-tooltip>
                    <ui-button type="submit" variant="primary" label="Generar" :loading="isGenerando" />
                </ui-filters>
                <div class="ui-page__results"><h2 class="ui-page__title">{{ titulo }}</h2></div>
                <ui-table fill caption="Libro diario" :columns="COLUMNAS" :rows="visibles" :totals="reporte?.totales" :empty="vacio" openable open-text="Doble clic para abrir el comprobante" @open="abrir" @end="mostrarMas">
                    <template v-for="columna in COLUMNAS" #[\`cell-\${columna.key}\`]="{ row, value }"><strong v-if="row.isBanda">{{ escribir(columna, value) }}</strong><template v-else>{{ escribir(columna, value) }}</template></template>
                </ui-table>
            </div>
        </app-frame>`,
});
