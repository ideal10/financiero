/**
 * Contabilidad > Auxiliares > Auxiliar de varias cuentas (docs/es/contabilidad/auxiliar-cuentas.md).
 * The entries come from Modules\Contabilidad\AuxiliarCuentas. Opened with
 * ?cuenta=&cuenta2=&fecha=&fecha2= it generates right away.
 */
import { dateRange, mountScreen, server, toDateInput } from "../../../stylebook/index.js";
import { CampoCuenta } from "../comun/campo_codigo.js";
import { useObligatorios } from "../comun/obligatorios.js";
import { bandera, cuantos, escribir, pedidos, useReporte } from "../comun/reporte.js";
import { useCodigos } from "./codigos.js";
import { COLUMNAS_COMPROBANTE, COLUMNAS_SALDO, abrirComprobante, totalesDe } from "./movimientos.js";

const { computed, onMounted, reactive } = Vue;

const api = server("Contabilidad/Reportes/AuxiliarCuentas");

const COLUMNAS = [...COLUMNAS_COMPROBANTE, { key: "third_party_name", label: "Tercero" }, { key: "detail", label: "Detalle" }, ...COLUMNAS_SALDO];

/** The entries, with a row that names each account, under the first columns, before its first one. */
const conCuentas = (cuentas) => cuentas.flatMap(({ account, name, entries }) => [{ isCuenta: true, date: account, voucher_type_name: name }, ...entries]);

const hoy = toDateInput(new Date());

mountScreen({
    components: { CampoCuenta },
    setup() {
        const filtros = reactive({
            cuenta: pedidos.get("cuenta") ?? "",
            cuenta2: pedidos.get("cuenta2") ?? "",
            fecha: pedidos.get("fecha") ?? `${hoy.slice(0, 4)}-01-01`,
            fecha2: pedidos.get("fecha2") ?? hoy,
            cc: pedidos.get("cc") ?? "",
            // The three start off, as in the legacy screen.
            consolidado: pedidos.get("consolidado") === "1",
            resumido: pedidos.get("resumido") === "1",
            sin_reversion: pedidos.get("sin_reversion") === "1",
        });
        const { errores, revisar } = useObligatorios(filtros, { cuenta2: "Escoja la cuenta", fecha: "Escoja las dos fechas", fecha2: "Escoja las dos fechas" });
        const { generar, ...tabla } = useReporte(api, {
            ruta: "auxiliar-cuentas",
            /** AuxiliarCuentasRequest */
            leerFiltros: () => ({
                ...filtros,
                consolidado: bandera(filtros.consolidado),
                resumido: bandera(filtros.resumido),
                sin_reversion: bandera(filtros.sin_reversion),
            }),
            // The legacy screen always showed the totals of the balances in zero.
            leer: ({ data: { accounts, ...totales } }) => ({ lineas: conCuentas(accounts), cantidad: accounts.length, totales: totalesDe({ opening_balance: 0, closing_balance: 0, ...totales }) }),
            notas: {
                inicial: "Escoja las cuentas y el periodo, y pulse Generar. Sin cuenta inicial, salen todas hasta la final.",
                generado: () => "Doble clic en un movimiento para abrir su comprobante.",
            },
            formatos: ["excel"],
        });
        const { reporte, isDesactualizado } = tabla;

        /** As in the legacy screen, an initial account that exists generates the report. */
        const { centros, nombres, campo, leer: leerNombres } = useCodigos(api, filtros, ["cuenta", "cuenta2"], (cambiado) => {
            if (cambiado === "cuenta" && nombres.cuenta !== "" && filtros.cuenta2 !== "" && (reporte.value === null || isDesactualizado.value)) {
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
            ...tabla, COLUMNAS, COLUMNAS_COMPROBANTE, errores, escribir, filtros, centros, campo,
            generar() {
                if (revisar()) {
                    generar();
                }
            },
            abrir({ isCuenta, voucher_category: categoria, voucher_type_code: tipo, voucher_number: numero }) {
                if (!isCuenta) {
                    abrirComprobante(categoria, tipo, numero);
                }
            },
            titulo: computed(() => {
                if (reporte.value === null) {
                    return "Movimientos por cuenta";
                }
                const { filtros: { fecha, fecha2 }, cantidad } = reporte.value;
                return `${cuantos(cantidad, "cuenta", "cuentas")} ${dateRange(fecha, fecha2)}`;
            }),
            vacio: computed(() => (reporte.value ? "No hay movimientos de las cuentas en el periodo." : "Genere el auxiliar para ver los movimientos.")),
        };
    },
    template: `
        <app-frame @action="exportar">
            <div class="ui-page">
                <ui-page-title title="Ver Auxiliar de Varias Cuentas" icon="book" />
                <ui-alert tone="warning" :hint="!isDesactualizado">{{ nota }}</ui-alert>
                <ui-filters :buttons="false" @search="generar">
                    <ui-form-grid class="ui-span-full" columns="4">
                        <campo-cuenta v-bind="campo('cuenta')" label="Cuenta inicial" />
                        <campo-cuenta v-bind="campo('cuenta2')" label="Cuenta final" required :error="errores.cuenta2" />
                        <period-field class="ui-span-2" v-model:from="filtros.fecha" v-model:to="filtros.fecha2" required :error="errores.fecha || errores.fecha2" />
                    </ui-form-grid>
                    <template #more>
                        <ui-form-row>
                            <ui-combobox label="Centro de costo" clearable placeholder="Todos" :options="centros" :model-value="filtros.cc" @update:model-value="filtros.cc = $event ?? ''" />
                            <ui-tooltip class="ui-span-auto" text="Incluye los comprobantes de consolidación y los centros de costo de otras entidades"><ui-switch v-model="filtros.consolidado" label="Consolidado" /></ui-tooltip>
                            <ui-tooltip class="ui-span-auto" text="Un renglón por comprobante"><ui-switch v-model="filtros.resumido" label="Resumido" /></ui-tooltip>
                            <ui-tooltip class="ui-span-auto" text="Quita los documentos reversados en el periodo y sus reversiones"><ui-switch v-model="filtros.sin_reversion" label="Sin reversión" /></ui-tooltip>
                            <ui-button type="submit" variant="primary" label="Generar" :loading="isGenerando" />
                        </ui-form-row>
                    </template>
                </ui-filters>
                <div class="ui-page__results"><h2 class="ui-page__title">{{ titulo }}</h2></div>
                <ui-table fill caption="Auxiliar de varias cuentas" :columns="COLUMNAS" :rows="visibles" :totals="reporte?.totales" :empty="vacio"
                    openable open-text="Doble clic en un movimiento para abrir su comprobante" @open="abrir" @end="mostrarMas">
                    <template v-for="columna in COLUMNAS_COMPROBANTE" #[\`cell-\${columna.key}\`]="{ row, value }"><strong v-if="row.isCuenta">{{ value }}</strong><template v-else>{{ escribir(columna, value) }}</template></template>
                </ui-table>
            </div>
        </app-frame>`,
});
