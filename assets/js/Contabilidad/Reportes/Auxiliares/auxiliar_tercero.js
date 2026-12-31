/**
 * Contabilidad > Auxiliares > Auxiliar por tercero (docs/es/contabilidad/auxiliar-tercero.md).
 * The entries come from Modules\Contabilidad\AuxiliarTercero. Opened with
 * ?tercero=&fecha=&fecha2=&cc= it generates right away.
 */
import { dateRange, mountScreen, server } from "../../../stylebook/index.js";
import { CampoTercero } from "../comun/campo_codigo.js";
import { useObligatorios } from "../comun/obligatorios.js";
import { cuantos, pedidos, useReporte } from "../comun/reporte.js";
import { useCodigos } from "./codigos.js";
import { COLUMNAS_COMPROBANTE, COLUMNAS_SALDO, abrirComprobante, saldosSinMovimientos, totalesDe } from "./movimientos.js";

const { computed, onMounted, reactive, watch } = Vue;

const api = server("Contabilidad/Reportes/AuxiliarTercero");

const COLUMNAS = [
    ...COLUMNAS_COMPROBANTE,
    { key: "account", label: "Cuenta", secondary: "account_name" },
    { key: "third_party_name", label: "Tercero" },
    { key: "detail", label: "Detalle" },
    ...COLUMNAS_SALDO,
];

mountScreen({
    components: { CampoTercero },
    setup() {
        const filtros = reactive(Object.fromEntries(["tercero", "fecha", "fecha2", "cc"].map((clave) => [clave, pedidos.get(clave) ?? ""])));
        const { errores, revisar } = useObligatorios(filtros, { tercero: "Escoja el tercero", fecha: "Escoja las dos fechas", fecha2: "Escoja las dos fechas" });
        const { centros, nombres, campo, leer: leerNombres } = useCodigos(api, filtros, ["tercero"]);
        const { generar: pedir, ...tabla } = useReporte(api, {
            ruta: "auxiliar-tercero",
            /** AuxiliarTerceroRequest */
            leerFiltros: () => ({ ...filtros }),
            leer: ({ data: { entries: lineas, third_party: documento, third_party_name: nombre, ...totales } }) => ({ lineas, totales: totalesDe(totales), tercero: `${documento} ${nombre}`.trim() }),
            notas: {
                inicial: "Escoja el tercero y el periodo, y pulse Generar.",
                generado: () => "Doble clic en un movimiento para abrir su comprobante.",
            },
            formatos: ["pdf", "excel"],
        });
        const { reporte } = tabla;

        /** As in the legacy screen, the report of a third party does not stay under another one. */
        watch(() => filtros.tercero, () => { reporte.value = null; });

        /** As in the legacy screen, only for a third party that has a name. */
        async function generar() {
            if (!revisar()) {
                return;
            }
            if (nombres.tercero === null) {
                await leerNombres();
            }
            if (nombres.tercero) {
                pedir();
            }
        }

        onMounted(async () => {
            await leerNombres();
            if (pedidos.has("fecha")) {
                generar();
            }
        });

        return {
            ...tabla, COLUMNAS, errores, filtros, centros, campo, generar,
            abrir: ({ voucher_category: categoria, voucher_type: tipo, voucher_number: numero }) => abrirComprobante(categoria, tipo, numero),
            errorTercero: computed(() => errores.value.tercero ?? (nombres.tercero === "" ? campo("tercero").hint : "")),
            saldos: computed(() => saldosSinMovimientos(reporte.value)),
            titulo: computed(() => {
                if (reporte.value === null) {
                    return "Movimientos";
                }
                const { filtros: { fecha, fecha2 }, lineas, tercero } = reporte.value;
                return `${cuantos(lineas.length, "movimiento", "movimientos")} de ${tercero} ${dateRange(fecha, fecha2)}`;
            }),
            vacio: computed(() => (reporte.value ? "No hay movimientos en el periodo." : "Genere el auxiliar para ver los movimientos.")),
        };
    },
    template: `
        <app-frame @action="exportar">
            <div class="ui-page">
                <ui-page-title title="Ver Auxiliar por Tercero" icon="book" />
                <ui-alert tone="warning" :hint="!isDesactualizado">{{ nota }}</ui-alert>
                <ui-filters :buttons="false" @search="generar">
                    <ui-form-grid class="ui-span-full" columns="4">
                        <campo-tercero v-bind="campo('tercero')" label="Tercero" required :error="errorTercero" />
                        <period-field class="ui-span-2" v-model:from="filtros.fecha" v-model:to="filtros.fecha2" required :error="errores.fecha || errores.fecha2" />
                        <ui-combobox label="Centro de costo" clearable placeholder="Todos" :options="centros" :model-value="filtros.cc" @update:model-value="filtros.cc = $event ?? ''" />
                    </ui-form-grid>
                    <template #more>
                        <ui-form-row><ui-button type="submit" variant="primary" label="Generar" :loading="isGenerando" /></ui-form-row>
                    </template>
                </ui-filters>
                <div class="ui-page__results">
                    <h2 class="ui-page__title">{{ titulo }}</h2>
                    <ui-summary v-if="saldos.length" :items="saldos" />
                </div>
                <ui-table fill caption="Auxiliar por tercero" :columns="COLUMNAS" :rows="visibles" :totals="reporte?.totales" :empty="vacio" openable open-text="Doble clic para abrir el comprobante" @open="abrir" @end="mostrarMas" />
            </div>
        </app-frame>`,
});
