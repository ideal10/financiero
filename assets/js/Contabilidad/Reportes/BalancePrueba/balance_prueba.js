/**
 * Contabilidad > Reportes > Balance de prueba (docs/es/contabilidad/balance-prueba.md).
 * The numbers come from Modules\Contabilidad\BalancePrueba.
 */
import { alert, dateRange, mountScreen, server, toDateInput } from "../../../stylebook/index.js";
import { COLUMNAS_BALANCE, NIVEL_INICIAL, codigos, hayAuxiliares, notaAuxiliares, unirCodigos } from "../comun/balance.js";
import { CampoCuenta } from "../comun/campo_codigo.js";
import { URL_REPORTES, bandera, cuantos, escribir, opcionDe, pedidos, useReporte } from "../comun/reporte.js";

const { computed, onMounted, reactive, ref } = Vue;

const api = server("Contabilidad/Reportes/BalancePrueba");

/** BalancePruebaSource */
const ENTIDAD = "entidad";
const EXTERNO = "externo";
const ORIGENES = [{ value: ENTIDAD, label: "Entidad" }, { value: "agregado", label: "Agregado" }, { value: EXTERNO, label: "Externo" }];

function filtrosIniciales() {
    const hoy = toDateInput(new Date());
    return {
        nivel: pedidos.get("nivel") ?? NIVEL_INICIAL,
        fecha: pedidos.get("fecha") ?? `${hoy.slice(0, 4)}-01-01`,
        fecha2: pedidos.get("fecha2") ?? hoy,
        cuenta1: pedidos.get("cuenta1") ?? "",
        cuenta2: pedidos.get("cuenta2") ?? "",
        origen: pedidos.get("origen") ?? ENTIDAD,
        externo: pedidos.get("externo") ?? "",
        centros: codigos(pedidos.get("centros") ?? ""),
        cierre: pedidos.get("cierre") === "1",
        sin_reversion: pedidos.get("sin_reversion") !== "0",
    };
}

mountScreen({
    components: { CampoCuenta },
    setup() {
        const niveles = ref([]);
        const centros = ref([]);
        const externos = ref([]);
        const filtros = reactive(filtrosIniciales());
        const isRevisado = ref(false);
        const { generar, ...tabla } = useReporte(api, {
            ruta: "balance-prueba",
            /** BalancePruebaRequest */
            leerFiltros: () => ({
                ...filtros,
                cierre: bandera(filtros.cierre),
                sin_reversion: bandera(filtros.sin_reversion),
                centros: filtros.origen === ENTIDAD ? unirCodigos(filtros.centros) : "",
                externo: filtros.origen === EXTERNO ? filtros.externo : "",
            }),
            leer: ({ lines, totals }) => ({ lineas: lines, totales: { name: "Totales", ...totals } }),
            notas: {
                inicial: "Escoja el nivel, el periodo y las cuentas, y pulse Generar. Sin cuentas, salen todas.",
                generado: notaAuxiliares,
            },
            formatos: ["pdf", "excel"],
        });
        const { reporte } = tabla;

        const titulo = computed(() => {
            if (reporte.value === null) {
                return "Cuentas";
            }
            const { filtros: { fecha, fecha2 }, lineas } = reporte.value;
            return `${cuantos(lineas.length, "cuenta", "cuentas")} ${dateRange(fecha, fecha2)}`;
        });

        function elegirOrigen(origen) {
            filtros.origen = origen;
            isRevisado.value = false;
            if (origen === EXTERNO && externos.value.length === 0) {
                alert({ title: "No hay entidades externas configuradas en la red de entidades.", tone: "warning" });
            }
        }

        /** The ledger takes the cost center only when there is exactly one. */
        function abrirAuxiliar({ code, auxiliary }) {
            if (!auxiliary) {
                return;
            }
            const { fecha, fecha2, cierre, sin_reversion, centros: elegidos } = reporte.value.filtros;
            const params = new URLSearchParams({ cuenta: code, fecha, fecha2, cierre, sin_reversion });
            const [centro, ...otros] = codigos(elegidos);
            if (centro !== undefined && otros.length === 0) {
                params.set("cc", centro);
            }
            window.open(`${URL_REPORTES}/auxiliar-cuenta?${params}`, "_blank");
        }

        onMounted(async () => {
            const datos = await api.post("getDatos");
            if (!datos.status) {
                alert({ title: datos.msg, tone: "danger" });
                return;
            }
            niveles.value = datos.niveles.map(String);
            centros.value = datos.centros.map(opcionDe);
            externos.value = datos.externos.map(opcionDe);
            if (pedidos.has("fecha")) {
                generar();
            }
        });

        return {
            ...tabla, api, ENTIDAD, EXTERNO, ORIGENES, COLUMNAS: COLUMNAS_BALANCE, escribir,
            niveles, centros, externos, filtros, titulo, elegirOrigen, abrirAuxiliar,
            generar() {
                isRevisado.value = true;
                if (filtros.origen !== EXTERNO || filtros.externo !== "") {
                    generar();
                }
            },
            hayAuxiliares: computed(() => hayAuxiliares(reporte.value?.lineas ?? [])),
            errorExterno: computed(() => (isRevisado.value && filtros.externo === "" ? "Escoja la entidad externa" : "")),
            vacio: computed(() => (reporte.value ? "No hay cuentas con saldo o movimientos en el periodo." : "Genere el balance para ver las cuentas.")),
        };
    },
    template: `
        <app-frame @action="exportar">
            <div class="ui-page">
                <ui-page-title title="Ver Balance de Prueba" icon="calculator" />
                <ui-alert tone="warning" :hint="!isDesactualizado">{{ nota }}</ui-alert>
                <ui-filters :buttons="false" @search="generar">
                    <ui-select v-model="filtros.nivel" label="Nivel" :options="niveles" />
                    <period-field class="ui-span-3" v-model:from="filtros.fecha" v-model:to="filtros.fecha2" />
                    <campo-cuenta v-model="filtros.cuenta1" :api="api" label="Cuenta inicial" />
                    <campo-cuenta v-model="filtros.cuenta2" :api="api" label="Cuenta final" />
                    <template #more>
                        <ui-form-row>
                            <ui-segmented class="ui-span-auto" label="Origen de los datos" :model-value="filtros.origen" :options="ORIGENES" @update:model-value="elegirOrigen" />
                            <ui-combobox v-if="filtros.origen === ENTIDAD" v-model="filtros.centros" class="ui-span-2" label="Centros de costo" multiple clearable placeholder="Todos" :options="centros" />
                            <ui-select v-if="filtros.origen === EXTERNO" v-model="filtros.externo" class="ui-span-2" label="Entidad externa" required placeholder="Seleccione" :options="externos" :error="errorExterno" />
                            <ui-tooltip class="ui-span-auto" text="Incluye los comprobantes de cierre"><ui-switch v-model="filtros.cierre" label="Cierre" /></ui-tooltip>
                            <ui-tooltip class="ui-span-auto" text="Quita los documentos reversados en el periodo y sus reversiones"><ui-switch v-model="filtros.sin_reversion" label="Sin reversión" /></ui-tooltip>
                            <ui-button type="submit" variant="primary" label="Generar" :loading="isGenerando" />
                        </ui-form-row>
                    </template>
                </ui-filters>
                <div class="ui-page__results"><h2 class="ui-page__title">{{ titulo }}</h2></div>
                <ui-table fill row-key="code" caption="Balance de prueba" :columns="COLUMNAS" :rows="visibles" :totals="reporte?.totales" :empty="vacio"
                    :openable="hayAuxiliares" open-text="Doble clic en una cuenta auxiliar para abrir su auxiliar" @open="abrirAuxiliar" @end="mostrarMas">
                    <template v-for="columna in COLUMNAS" #[\`cell-\${columna.key}\`]="{ row, value }"><strong v-if="!row.detail">{{ escribir(columna, value) }}</strong><template v-else>{{ escribir(columna, value) }}</template></template>
                </ui-table>
            </div>
        </app-frame>`,
});
