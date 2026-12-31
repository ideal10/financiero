/**
 * Contabilidad > Reportes > Informe conciliación (docs/es/tesoreria/informe-conciliacion.md).
 * The rows come from Modules\Contabilidad\ConciliacionBancaria. Opened with
 * ?fechai=&fechaf= it generates right away.
 */
import { alert, dateRange, mountScreen, page, server, toDateInput } from "../../stylebook/index.js";
import { useObligatorios } from "./comun/obligatorios.js";
import { cuantos, pedidos, useReporte } from "./comun/reporte.js";

const { computed, onMounted, reactive } = Vue;

const api = server("Contabilidad/Reportes/InformeConciliacion");

const COLUMNAS = [
    { key: "numero", label: "No.", align: "center", fit: true },
    { key: "account", label: "Cuenta contable", nowrap: true, fit: true },
    { key: "bank_name", label: "Banco" },
    { key: "statement_balance", label: "Saldo extracto", format: "money", fit: true },
    { key: "calculated_balance", label: "Saldo extracto calc", format: "money", fit: true },
    { key: "difference", label: "Diferencia", format: "money", fit: true },
    { key: "book_balance", label: "Saldo libros", format: "money", fit: true },
    { key: "status", label: "Estado", nowrap: true, fit: true },
    { key: "statement_url", label: "Extracto", align: "center", nowrap: true, fit: true },
];

/** ConciliacionBancariaStatus */
const TONOS = { reconciled: "success", in_progress: "warning", not_reconciled: "danger" };

/** The report is of one month: it ends on the last day of the one it starts in. */
function ultimoDiaDelMes(fecha) {
    const [anio, mes] = fecha.split("-").map(Number);
    return anio && mes ? toDateInput(new Date(anio, mes, 0)) : "";
}

mountScreen({
    setup() {
        const filtros = reactive({ fechai: pedidos.get("fechai") ?? "", fechaf: pedidos.get("fechaf") ?? "" });
        const { errores, revisar } = useObligatorios(filtros, { fechai: "Escoja la fecha inicial" });
        const { generar, ...tabla } = useReporte(api, {
            ruta: "informe-conciliacion",
            /** ConciliacionBancariaRequest */
            leerFiltros: () => ({ ...filtros }),
            leer: ({ data }) => ({ lineas: data.map((linea, indice) => ({ ...linea, numero: indice + 1 })) }),
            notas: {
                inicial: "Escoja la fecha inicial y pulse Generar. El informe va hasta el último día de ese mes.",
                generado: () => "Doble clic en una cuenta para abrir su conciliación.",
            },
            formatos: ["pdf", "excel"],
            rutaDe: (formato) => formato,
        });
        const { reporte } = tabla;

        onMounted(async () => {
            const datos = await api.post("getDatos");
            if (!datos.status) {
                alert({ title: datos.msg, tone: "danger" });
                return;
            }
            filtros.fechai ||= datos.fechai;
            filtros.fechaf ||= datos.fechaf;
            if (pedidos.has("fechai")) {
                generar();
            }
        });

        return {
            ...tabla, COLUMNAS, TONOS, errores, filtros,
            elegirFecha(fecha) {
                filtros.fechai = fecha;
                filtros.fechaf = ultimoDiaDelMes(fecha);
            },
            generar() {
                if (revisar()) {
                    generar();
                }
            },
            /** With the dates in the filters, not the ones of the report, as the legacy screen did. */
            abrir({ account: cod }) {
                if (revisar()) {
                    window.open(`${page.url}/contabilidad/procesos/conciliacion-bancaria?${new URLSearchParams({ cod, fec: filtros.fechai, fec1: filtros.fechaf })}`, "_blank");
                }
            },
            titulo: computed(() => {
                if (reporte.value === null) {
                    return "Cuentas bancarias";
                }
                const { filtros: { fechai, fechaf }, lineas } = reporte.value;
                return `${cuantos(lineas.length, "cuenta bancaria", "cuentas bancarias")} ${dateRange(fechai, fechaf)}`;
            }),
            vacio: computed(() => (reporte.value ? "No hay cuentas bancarias con saldo o movimiento en el periodo." : "Genere el informe para ver las cuentas bancarias.")),
        };
    },
    template: `
        <app-frame @action="exportar">
            <div class="ui-page">
                <ui-page-title title="Ver Informe de Conciliación" icon="tasks" />
                <ui-alert tone="warning" :hint="!isDesactualizado">{{ nota }}</ui-alert>
                <ui-filters :buttons="false" @search="generar">
                    <ui-date-input label="Fecha inicial" required :error="errores.fechai" :model-value="filtros.fechai" @update:model-value="elegirFecha" />
                    <ui-date-input label="Fecha final" disabled :model-value="filtros.fechaf" />
                    <ui-button type="submit" variant="primary" label="Generar" :loading="isGenerando" />
                </ui-filters>
                <div class="ui-page__results"><h2 class="ui-page__title">{{ titulo }}</h2></div>
                <ui-table fill row-key="account" caption="Informe de conciliación" :columns="COLUMNAS" :rows="visibles" :empty="vacio" openable open-text="Doble clic para abrir la conciliación de la cuenta" @open="abrir" @end="mostrarMas">
                    <template #cell-status="{ row }"><ui-status :tone="TONOS[row.status]" :label="row.status_label" /></template>
                    <template #cell-statement_url="{ value }"><ui-button v-if="value" variant="ghost" size="sm" icon="download" icon-only label="Descargar el extracto" :href="value" target="_blank" /><template v-else>Sin extracto</template></template>
                </ui-table>
            </div>
        </app-frame>`,
});
