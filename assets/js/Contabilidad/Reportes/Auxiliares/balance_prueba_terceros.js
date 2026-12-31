/**
 * Contabilidad > Auxiliares > Balance de prueba por tercero (docs/es/contabilidad/balance-prueba-terceros.md).
 * The numbers come from Modules\Contabilidad\BalancePruebaTerceros. Opened with
 * ?nivel=&fecha=&fecha2=&cuenta1=&cuenta2=&centros= it generates right away.
 */
import { alert, dateRange, mountScreen, server, toDateInput } from "../../../stylebook/index.js";
import { COLUMNAS_BALANCE, NIVEL_INICIAL, codigos, hayAuxiliares, notaAuxiliares, unirCodigos } from "../comun/balance.js";
import { CampoCuenta } from "../comun/campo_codigo.js";
import { useObligatorios } from "../comun/obligatorios.js";
import { URL_REPORTES, cuantos, escribir, opcionDe, pedidos, useReporte } from "../comun/reporte.js";

const { computed, onMounted, reactive, ref } = Vue;

const api = server("Contabilidad/Reportes/BalancePruebaTerceros");

/** Each account and, after it, its third parties; the legacy screen showed their balances in zero. */
const conTerceros = (cuentas) => cuentas.flatMap(({ third_parties: terceros, ...cuenta }) => [
    cuenta,
    ...terceros.map((tercero) => ({ isTercero: true, opening_balance: 0, closing_balance: 0, ...tercero })),
]);

const hoy = toDateInput(new Date());

mountScreen({
    components: { CampoCuenta },
    setup() {
        const niveles = ref([]);
        const centros = ref([]);
        const filtros = reactive({
            nivel: pedidos.get("nivel") ?? NIVEL_INICIAL,
            fecha: pedidos.get("fecha") ?? `${hoy.slice(0, 4)}-01-01`,
            fecha2: pedidos.get("fecha2") ?? hoy,
            cuenta1: pedidos.get("cuenta1") ?? "",
            cuenta2: pedidos.get("cuenta2") ?? "",
            centros: codigos(pedidos.get("centros") ?? ""),
        });
        const { errores, revisar } = useObligatorios(filtros, { fecha: "Escoja las dos fechas", fecha2: "Escoja las dos fechas" });
        const { generar, ...tabla } = useReporte(api, {
            ruta: "balance-prueba-terceros",
            /** BalancePruebaTercerosRequest */
            leerFiltros: () => ({ ...filtros, centros: unirCodigos(filtros.centros) }),
            leer: ({ lines, totals }) => ({ lineas: conTerceros(lines), cantidad: lines.length, totales: { name: "Totales", ...totals } }),
            notas: {
                inicial: "Escoja el nivel, el periodo y las cuentas, y pulse Generar. Sin las dos cuentas, salen todas.",
                generado: notaAuxiliares,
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
            niveles.value = datos.niveles.map(String);
            centros.value = datos.centros.map(opcionDe);
            if (pedidos.has("fecha")) {
                generar();
            }
        });

        return {
            ...tabla, api, COLUMNAS: COLUMNAS_BALANCE, errores, escribir, niveles, centros, filtros,
            generar() {
                if (revisar()) {
                    generar();
                }
            },
            abrirAuxiliar({ code: cuenta, auxiliary }) {
                if (auxiliary) {
                    const { fecha, fecha2 } = reporte.value.filtros;
                    window.open(`${URL_REPORTES}/auxiliar-cuenta?${new URLSearchParams({ cuenta, fecha, fecha2 })}`, "_blank");
                }
            },
            tono: ({ isTercero }) => (isTercero ? "success" : ""),
            hayAuxiliares: computed(() => hayAuxiliares(reporte.value?.lineas ?? [])),
            titulo: computed(() => {
                if (reporte.value === null) {
                    return "Cuentas y terceros";
                }
                const { filtros: { fecha, fecha2 }, cantidad } = reporte.value;
                return `${cuantos(cantidad, "cuenta", "cuentas")} ${dateRange(fecha, fecha2)}`;
            }),
            vacio: computed(() => (reporte.value ? "No hay cuentas con saldo o movimientos en el periodo." : "Genere el balance para ver las cuentas y sus terceros.")),
        };
    },
    template: `
        <app-frame @action="exportar">
            <div class="ui-page">
                <ui-page-title title="Ver Balance de Prueba por Tercero" icon="calculator" />
                <ui-alert tone="warning" :hint="!isDesactualizado">{{ nota }}</ui-alert>
                <ui-filters :buttons="false" @search="generar">
                    <ui-select v-model="filtros.nivel" label="Nivel" :options="niveles" />
                    <period-field class="ui-span-3" v-model:from="filtros.fecha" v-model:to="filtros.fecha2" required :error="errores.fecha || errores.fecha2" />
                    <campo-cuenta v-model="filtros.cuenta1" :api="api" label="Cuenta inicial" />
                    <campo-cuenta v-model="filtros.cuenta2" :api="api" label="Cuenta final" />
                    <template #more>
                        <ui-form-row>
                            <ui-combobox v-model="filtros.centros" class="ui-span-2" label="Centros de costo" multiple clearable placeholder="Todos" :options="centros" />
                            <ui-button type="submit" variant="primary" label="Generar" :loading="isGenerando" />
                        </ui-form-row>
                    </template>
                </ui-filters>
                <div class="ui-page__results"><h2 class="ui-page__title">{{ titulo }}</h2></div>
                <ui-table fill caption="Balance de prueba por tercero" :columns="COLUMNAS" :rows="visibles" :totals="reporte?.totales" :empty="vacio" :row-tone="tono"
                    :openable="hayAuxiliares" open-text="Doble clic en una cuenta auxiliar para abrir su auxiliar" @open="abrirAuxiliar" @end="mostrarMas">
                    <template v-for="columna in COLUMNAS" #[\`cell-\${columna.key}\`]="{ row, value }"><strong v-if="!row.isTercero && !row.detail">{{ escribir(columna, value) }}</strong><template v-else>{{ escribir(columna, value) }}</template></template>
                </ui-table>
            </div>
        </app-frame>`,
});
