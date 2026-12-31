/**
 * Contabilidad > Auxiliares > Auxiliar por cuenta (docs/es/contabilidad/balance-prueba.md).
 * The ledger comes from Modules\Contabilidad\AuxiliarCuenta. Opened with
 * ?cuenta=&fecha=&fecha2=, as the trial balance does, it generates right away.
 */
import { dateRange, mountScreen, server, toDateInput } from "../../../stylebook/index.js";
import { CampoCuenta } from "../comun/campo_codigo.js";
import { useObligatorios } from "../comun/obligatorios.js";
import { URL_REPORTES, bandera, cuantos, pedidos, useReporte } from "../comun/reporte.js";
import { useCodigos } from "./codigos.js";
import { COLUMNAS_COMPROBANTE, COLUMNAS_SALDO, EnlaceComprobante, abrirComprobante, saldosSinMovimientos, totalesDe } from "./movimientos.js";

const { computed, onMounted, reactive } = Vue;

const api = server("Contabilidad/Reportes/AuxiliarCuenta");

const COLUMNAS = [...COLUMNAS_COMPROBANTE, { key: "third_party_name", label: "Tercero" }, { key: "detail", label: "Detalle" }, ...COLUMNAS_SALDO];

const hoy = toDateInput(new Date());
const marcado = (clave, inicial) => (pedidos.has(clave) ? pedidos.get(clave) === "1" : inicial);

mountScreen({
    components: { CampoCuenta, EnlaceComprobante },
    setup() {
        const filtros = reactive({
            cuenta: pedidos.get("cuenta") ?? "",
            fecha: pedidos.get("fecha") ?? `${hoy.slice(0, 4)}-01-01`,
            fecha2: pedidos.get("fecha2") ?? hoy,
            cc: pedidos.get("cc") ?? "",
            // The legacy screen opened with these two on.
            resumido: marcado("resumido", true),
            sin_reversion: marcado("sin_reversion", true),
            consolidado: marcado("consolidado", false),
            cierre: marcado("cierre", false),
        });
        const { errores, revisar } = useObligatorios(filtros, { cuenta: "Escoja la cuenta" });
        const { centros, nombres, campo, leer: leerNombres } = useCodigos(api, filtros, ["cuenta"]);
        const { generar, ...tabla } = useReporte(api, {
            ruta: "auxiliar-cuenta",
            /** AuxiliarCuentaRequest */
            leerFiltros: () => ({
                ...filtros,
                resumido: bandera(filtros.resumido),
                sin_reversion: bandera(filtros.sin_reversion),
                consolidado: bandera(filtros.consolidado),
                cierre: bandera(filtros.cierre),
            }),
            leer({ entries: lineas, account, account_name: nombre, ...totales }) {
                if (account === filtros.cuenta) {
                    nombres.cuenta = nombre;
                }
                return { lineas, totales: totalesDe(totales), cuenta: `${account} ${nombre}` };
            },
            notas: {
                inicial: "Escoja la cuenta y el periodo, y pulse Generar.",
                generado: () => "Doble clic en el No. comp. para abrir el comprobante.",
            },
            formatos: ["pdf", "excel", "excel_detallado"],
            rutaDe: (formato) => (formato === "pdf" ? "pdf" : "exportar"),
        });
        const { reporte } = tabla;

        onMounted(async () => {
            await leerNombres();
            if (filtros.cuenta !== "" && pedidos.has("fecha")) {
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
            abrir: ({ voucher_category: categoria, voucher_type_code: tipo, voucher_number: numero }) => abrirComprobante(categoria, tipo, numero),
            urlCuentaTercero: computed(() => `${URL_REPORTES}/auxiliar-cuenta-tercero?${new URLSearchParams({ cuenta: filtros.cuenta, cuenta2: filtros.cuenta, fecha: filtros.fecha, fecha2: filtros.fecha2 })}`),
            saldos: computed(() => saldosSinMovimientos(reporte.value)),
            titulo: computed(() => {
                if (reporte.value === null) {
                    return "Movimientos";
                }
                const { filtros: { fecha, fecha2 }, lineas, cuenta } = reporte.value;
                return `${cuantos(lineas.length, "movimiento", "movimientos")} de ${cuenta} ${dateRange(fecha, fecha2)}`;
            }),
            vacio: computed(() => (reporte.value ? "No hay movimientos de la cuenta en el periodo." : "Genere el auxiliar para ver los movimientos.")),
        };
    },
    template: `
        <app-frame @action="exportar">
            <div class="ui-page">
                <ui-page-title title="Ver Auxiliar por Cuenta" icon="book" />
                <ui-alert tone="warning">{{ nota }}</ui-alert>
                <ui-filters :buttons="false" @search="generar">
                    <ui-form-grid class="ui-span-full" columns="4">
                        <campo-cuenta v-bind="campo('cuenta')" label="Cuenta" required solo-auxiliares :error="errores.cuenta" />
                        <period-field class="ui-span-2" v-model:from="filtros.fecha" v-model:to="filtros.fecha2" required />
                        <ui-combobox label="Centro de costo" clearable placeholder="Todos" :options="centros" :model-value="filtros.cc" @update:model-value="filtros.cc = $event ?? ''" />
                    </ui-form-grid>
                    <template #more>
                        <ui-form-row>
                            <ui-tooltip class="ui-span-auto" text="Un renglón por comprobante"><ui-switch v-model="filtros.resumido" label="Resumido" /></ui-tooltip>
                            <ui-tooltip class="ui-span-auto" text="Quita los documentos reversados en el periodo y sus reversiones"><ui-switch v-model="filtros.sin_reversion" label="Sin reversión" /></ui-tooltip>
                            <ui-tooltip class="ui-span-auto" text="Incluye los comprobantes de consolidación y los centros de costo de otras entidades"><ui-switch v-model="filtros.consolidado" label="Consolidado" /></ui-tooltip>
                            <ui-tooltip class="ui-span-auto" text="Incluye los comprobantes de cierre"><ui-switch v-model="filtros.cierre" label="Cierre" /></ui-tooltip>
                            <ui-button-group class="ui-span-auto">
                                <ui-button type="submit" variant="primary" label="Generar" :loading="isGenerando" />
                                <ui-button label="Auxiliar por cuenta y tercero" icon-end="external" :href="urlCuentaTercero" target="_blank" />
                            </ui-button-group>
                        </ui-form-row>
                    </template>
                </ui-filters>
                <div class="ui-page__results">
                    <h2 class="ui-page__title">{{ titulo }}</h2>
                    <ui-summary v-if="saldos.length" :items="saldos" />
                </div>
                <ui-table fill caption="Auxiliar por cuenta" :columns="COLUMNAS" :rows="visibles" :totals="reporte?.totales" :empty="vacio" @end="mostrarMas">
                    <template #cell-voucher_number="{ row, value }"><enlace-comprobante :numero="value" @abrir="abrir(row)" /></template>
                </ui-table>
            </div>
        </app-frame>`,
});
