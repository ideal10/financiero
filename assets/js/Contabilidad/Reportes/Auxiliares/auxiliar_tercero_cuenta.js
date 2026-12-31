/**
 * Contabilidad > Auxiliares > Auxiliar por tercero y cuenta (docs/es/contabilidad/auxiliar-tercero-cuenta.md).
 * The entries come from Modules\Contabilidad\AuxiliarTerceroCuenta. Opened with
 * ?tercero=&cuenta=&cuenta2=&fecha=&fecha2= it generates right away.
 */
import { dateRange, mountScreen, server } from "../../../stylebook/index.js";
import { CampoCuenta, CampoTercero } from "../comun/campo_codigo.js";
import { useObligatorios } from "../comun/obligatorios.js";
import { cuantos, pedidos, useReporte } from "../comun/reporte.js";
import { useCodigos } from "./codigos.js";
import { COLUMNAS_COMPROBANTE, COLUMNAS_SALDO, EnlaceComprobante, abrirComprobante, saldosSinMovimientos, totalesDe } from "./movimientos.js";

const { computed, onMounted, reactive } = Vue;

const api = server("Contabilidad/Reportes/AuxiliarTerceroCuenta");

const COLUMNAS = [
    ...COLUMNAS_COMPROBANTE,
    { key: "account", label: "Cuenta", secondary: "account_name" },
    { key: "third_party_name", label: "Tercero" },
    { key: "detail", label: "Detalle" },
    ...COLUMNAS_SALDO,
];

/** What the button needs; the report also comes out without the accounts when a code is left. */
const OBLIGATORIOS = { fecha: "Escoja las dos fechas", fecha2: "Escoja las dos fechas", cuenta: "Escoja la cuenta", cuenta2: "Escoja la cuenta" };

mountScreen({
    components: { CampoCuenta, CampoTercero, EnlaceComprobante },
    setup() {
        const filtros = reactive(Object.fromEntries(["tercero", "cuenta", "cuenta2", "fecha", "fecha2", "cc"].map((clave) => [clave, pedidos.get(clave) ?? ""])));
        const { errores, revisar } = useObligatorios(filtros, OBLIGATORIOS);
        const { generar, ...tabla } = useReporte(api, {
            ruta: "auxiliar-tercero-cuenta",
            /** AuxiliarTerceroCuentaRequest */
            leerFiltros: () => ({ ...filtros }),
            leer: ({ data: { entries: lineas, third_party: documento, third_party_name: nombre, ...totales } }) => ({ lineas, totales: totalesDe(totales), tercero: `${documento} ${nombre}`.trim() }),
            notas: {
                inicial: "Escoja el tercero, las cuentas y el periodo, y pulse Generar.",
                generado: () => "Doble clic en el No. comp. para abrir el comprobante.",
            },
            formatos: ["excel", "csv"],
        });
        const { reporte, isDesactualizado } = tabla;

        /** As in the legacy screen, leaving a code generates the report when the dates are there. */
        const { centros, campo, leer: leerNombres } = useCodigos(api, filtros, ["tercero", "cuenta", "cuenta2"], () => {
            if (filtros.fecha !== "" && filtros.fecha2 !== "" && (reporte.value === null || isDesactualizado.value)) {
                generar();
            }
        });

        onMounted(async () => {
            await leerNombres();
            if (pedidos.has("fecha")) {
                generar();
            }
        });

        return {
            ...tabla, COLUMNAS, errores, filtros, centros, campo,
            generar() {
                if (revisar()) {
                    generar();
                }
            },
            abrir: ({ voucher_category: categoria, voucher_type: tipo, voucher_number: numero }) => abrirComprobante(categoria, tipo, numero),
            saldos: computed(() => saldosSinMovimientos(reporte.value)),
            titulo: computed(() => {
                if (reporte.value === null) {
                    return "Movimientos";
                }
                const { filtros: { fecha, fecha2 }, lineas, tercero } = reporte.value;
                return `${cuantos(lineas.length, "movimiento", "movimientos")}${tercero && ` de ${tercero}`} ${dateRange(fecha, fecha2)}`;
            }),
            vacio: computed(() => (reporte.value ? "No hay movimientos en el periodo." : "Genere el auxiliar para ver los movimientos.")),
        };
    },
    template: `
        <app-frame @action="exportar">
            <div class="ui-page">
                <ui-page-title title="Ver Auxiliar por Tercero y Cuenta" icon="book" />
                <ui-alert tone="warning">{{ nota }}</ui-alert>
                <ui-filters :buttons="false" @search="generar">
                    <ui-form-grid class="ui-span-full" columns="5">
                        <campo-tercero v-bind="campo('tercero')" label="Tercero" />
                        <campo-cuenta v-bind="campo('cuenta')" label="Cuenta inicial" required :error="errores.cuenta" />
                        <campo-cuenta v-bind="campo('cuenta2')" label="Cuenta final" required :error="errores.cuenta2" />
                        <period-field class="ui-span-2" v-model:from="filtros.fecha" v-model:to="filtros.fecha2" required :error="errores.fecha || errores.fecha2" />
                    </ui-form-grid>
                    <template #more>
                        <ui-form-row>
                            <ui-combobox label="Centro de costo" clearable placeholder="Todos" :options="centros" :model-value="filtros.cc" @update:model-value="filtros.cc = $event ?? ''" />
                            <ui-button type="submit" variant="primary" label="Generar" :loading="isGenerando" />
                        </ui-form-row>
                    </template>
                </ui-filters>
                <div class="ui-page__results">
                    <h2 class="ui-page__title">{{ titulo }}</h2>
                    <ui-summary v-if="saldos.length" :items="saldos" />
                </div>
                <ui-table fill caption="Auxiliar por tercero y cuenta" :columns="COLUMNAS" :rows="visibles" :totals="reporte?.totales" :empty="vacio" @end="mostrarMas">
                    <template #cell-voucher_number="{ row, value }"><enlace-comprobante :numero="value" @abrir="abrir(row)" /></template>
                </ui-table>
            </div>
        </app-frame>`,
});
