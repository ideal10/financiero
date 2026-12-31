/**
 * Contabilidad > Auxiliares > Movimientos por periodo (docs/es/contabilidad/movimientos-periodo.md).
 * The entries come from Modules\Contabilidad\MovimientosPeriodo. Opened with
 * ?fecha=&fecha2=&tipocomprobante= it generates right away.
 */
import { alert, dateRange, mountScreen, server } from "../../../stylebook/index.js";
import { useObligatorios } from "../comun/obligatorios.js";
import { cuantos, escribir, pedidos, useReporte } from "../comun/reporte.js";
import { COLUMNAS_COMPROBANTE, COLUMNAS_SALDO, abrirComprobante, totalesDe } from "./movimientos.js";

const { computed, onMounted, reactive, ref } = Vue;

const api = server("Contabilidad/Reportes/MovimientosPeriodo");

const [FECHA, TIPO, NUMERO, CENTRO] = COLUMNAS_COMPROBANTE;
const [, DEBITO, CREDITO] = COLUMNAS_SALDO;

const COLUMNAS = [
    FECHA, TIPO, NUMERO,
    { key: "account", label: "Cuenta", secondary: "account_name" },
    CENTRO,
    { key: "third_party_name", label: "Tercero" },
    { key: "detail", label: "Detalle" },
    DEBITO, CREDITO,
];

/** The entries, with a row that names each voucher before its first one. */
const conComprobantes = (movimientos) => movimientos.flatMap((movimiento) => {
    if (!movimiento.starts_voucher) {
        return [movimiento];
    }
    const { date, voucher_type, voucher_type_name, voucher_category, voucher_number } = movimiento;
    return [{ isComprobante: true, date, voucher_type, voucher_type_name, voucher_category, voucher_number }, movimiento];
});

mountScreen({
    setup() {
        const tipos = ref([]);
        const filtros = reactive(Object.fromEntries(["fecha", "fecha2", "tipocomprobante"].map((clave) => [clave, pedidos.get(clave) ?? ""])));
        const { errores, revisar } = useObligatorios(filtros, { fecha: "Escoja las dos fechas", fecha2: "Escoja las dos fechas" });
        const { generar: pedir, ...tabla } = useReporte(api, {
            ruta: "movimientos-periodo",
            /** MovimientosPeriodoRequest */
            leerFiltros: () => ({ ...filtros }),
            leer: ({ data: { entries, ...totales } }) => ({ lineas: conComprobantes(entries), cantidad: entries.length, totales: totalesDe(totales) }),
            notas: {
                inicial: "Escoja el periodo y pulse Generar. Sin tipo de comprobante, salen todos.",
                generado: () => "Doble clic en un movimiento para abrir su comprobante.",
            },
            formatos: ["pdf", "excel", "csv"],
        });
        const { reporte } = tabla;

        function generar() {
            if (revisar()) {
                pedir();
            }
        }

        onMounted(async () => {
            const datos = await api.post("getDatos");
            if (!datos.status) {
                alert({ title: datos.msg, tone: "danger" });
                return;
            }
            tipos.value = datos.tipos.map(({ code, name }) => ({ value: code, label: name }));
            if (pedidos.has("fecha")) {
                generar();
            }
        });

        return {
            ...tabla, COLUMNAS, COLUMNAS_COMPROBANTE, errores, escribir, filtros, tipos, generar,
            abrir: ({ voucher_category: categoria, voucher_type: tipo, voucher_number: numero }) => abrirComprobante(categoria, tipo, numero),
            titulo: computed(() => {
                if (reporte.value === null) {
                    return "Movimientos";
                }
                const { filtros: { fecha, fecha2 }, cantidad } = reporte.value;
                return `${cuantos(cantidad, "movimiento", "movimientos")} ${dateRange(fecha, fecha2)}`;
            }),
            vacio: computed(() => (reporte.value ? "No hay movimientos en el periodo." : "Genere el reporte para ver los movimientos.")),
        };
    },
    template: `
        <app-frame @action="exportar">
            <div class="ui-page">
                <ui-page-title title="Ver Movimientos por Periodo" icon="book" />
                <ui-alert tone="warning" :hint="!isDesactualizado">{{ nota }}</ui-alert>
                <ui-filters :buttons="false" @search="generar">
                    <period-field class="ui-span-3" v-model:from="filtros.fecha" v-model:to="filtros.fecha2" required :error="errores.fecha || errores.fecha2" />
                    <ui-combobox class="ui-span-2" label="Tipo de comprobante" clearable placeholder="Todos" :options="tipos" :model-value="filtros.tipocomprobante" @update:model-value="filtros.tipocomprobante = $event ?? ''" />
                    <ui-button type="submit" variant="primary" label="Generar" :loading="isGenerando" />
                </ui-filters>
                <div class="ui-page__results"><h2 class="ui-page__title">{{ titulo }}</h2></div>
                <ui-table fill caption="Movimientos por periodo" :columns="COLUMNAS" :rows="visibles" :totals="reporte?.totales" :empty="vacio" openable open-text="Doble clic para abrir el comprobante" @open="abrir" @end="mostrarMas">
                    <template v-for="columna in COLUMNAS_COMPROBANTE" #[\`cell-\${columna.key}\`]="{ row, value }"><strong v-if="row.isComprobante">{{ escribir(columna, value) }}</strong><template v-else>{{ escribir(columna, value) }}</template></template>
                </ui-table>
            </div>
        </app-frame>`,
});
