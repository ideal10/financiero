/**
 * Contabilidad > Estados financieros > Situación financiera and Resultados
 * (docs/es/contabilidad/estados-financieros.md). The server says which one it is.
 *
 * Its balances come with the sign of the ledger; here they go without it, and
 * a surplus is positive.
 */
import { alert, dateRange, mountScreen, openDocument, page, server, toDateInput } from "../../../stylebook/index.js";
import { useObligatorios } from "../comun/obligatorios.js";
import { escribir, pedidos, useReporte } from "../comun/reporte.js";

const { computed, onMounted, reactive, ref } = Vue;

const api = server("Contabilidad/Reportes/EstadosFinancieros");

const { tipo } = page.screen;

const sinSigno = (saldo) => Math.abs(Number(saldo ?? 0));
const excedente = (saldo) => 0 - Number(saldo ?? 0);

/** A subtotal, with the accounts of its section under it. */
const grupo = (nombre, total, seccion = null, valor = sinSigno) => ({ nombre, total, seccion, valor });

/** The tables of each statement: what the accounts are, and its groups in order. */
const ESTADOS = {
    situacion_financiera: {
        titulo: "Ver Estado de Situación Financiera",
        ruta: "situacion-financiera",
        tablas: [
            {
                cuentas: "Activos",
                grupos: [
                    grupo("Corriente", "activo_corriente_actual", "activo_corriente"),
                    grupo("No corriente", "activo_no_corriente_actual", "activo_no_corriente"),
                    grupo("Total activo", "total_activo"),
                    grupo("Cuentas de orden deudoras", "total_deudoras", "deudoras"),
                ],
            },
            {
                cuentas: "Pasivos",
                grupos: [
                    grupo("Corriente", "pasivo_corriente_actual", "pasivo_corriente"),
                    grupo("No corriente", "pasivo_no_corriente_actual", "pasivo_no_corriente"),
                    grupo("Total pasivo", "total_pasivo"),
                    grupo("Patrimonio", "patrimonio", "patrimonio"),
                    grupo("Total pasivo y patrimonio", "pasivo_patrimonio"),
                    grupo("Cuentas de orden acreedoras", "total_acreedoras", "acreedoras"),
                ],
            },
        ],
    },
    resultados: {
        titulo: "Ver Estado de Resultados",
        ruta: "resultados",
        tablas: [
            {
                cuentas: "Denominación",
                grupos: [
                    grupo("Ingresos operacionales", "ingresos_operacionales_actual", "ingresos_operacionales"),
                    grupo("Costos de venta", "costos_venta_actual", "costos_venta"),
                    grupo("Gastos operacionales", "gastos_operacionales_actual", "gastos_operacionales"),
                    grupo("Excedentes (déficit) operacional", "deficit_operacional_actual", null, excedente),
                    grupo("Ingresos no operacionales", "ingresos_no_operacionales_actual", "ingresos_no_operacionales"),
                    grupo("Gastos no operacionales", "gastos_no_operacionales_actual", "gastos_no_operacionales"),
                    grupo("Excedentes (déficit) del ejercicio", "deficit_ejercicio_actual", null, excedente),
                ],
            },
        ],
    },
};

const { titulo, ruta, tablas } = ESTADOS[tipo];

const filasDe = (grupos, { combinado, totales: { actual, anterior } }) => grupos.flatMap(({ nombre, total, seccion, valor }) => [
    { isGrupo: true, nombre, actual: valor(actual[total]), anterior: valor(anterior[total]) },
    ...(combinado[seccion] ?? []).map((cuenta) => ({ cuenta: cuenta.cuenta, nombre: cuenta.nombre, actual: sinSigno(cuenta.saldo_final), anterior: sinSigno(cuenta.saldo_anterior) })),
]);

/** <tabla-estado :columnas :filas :empty>: the groups in bold, each with its accounts. */
const TablaEstado = {
    props: { columnas: { type: Array, required: true }, filas: { type: Array, required: true } },
    setup: () => ({ escribir }),
    template: `
        <ui-table :columns="columnas" :rows="filas">
            <template v-for="columna in columnas" #[\`cell-\${columna.key}\`]="{ row, value }"><strong v-if="row.isGrupo">{{ escribir(columna, value) }}</strong><template v-else>{{ escribir(columna, value) }}</template></template>
        </ui-table>`,
};

const hoy = toDateInput(new Date());

mountScreen({
    components: { TablaEstado },
    setup() {
        const centros = ref([]);
        const filtros = reactive({
            fecha_inicial: pedidos.get("fecha_inicial") ?? `${hoy.slice(0, 4)}-01-01`,
            fecha_final: pedidos.get("fecha_final") ?? hoy,
            centro: pedidos.get("centro") ?? "",
        });
        const { errores, revisar } = useObligatorios(filtros, { fecha_inicial: "Escoja las dos fechas", fecha_final: "Escoja las dos fechas" });
        const { nota, isDesactualizado, isGenerando, reporte, generar } = useReporte(api, {
            ruta: `estados-financieros/${ruta}`,
            fijos: { tipo_reporte: tipo },
            leerFiltros: () => ({ ...filtros }),
            leer: (respuesta) => ({ lineas: [], respuesta }),
            notas: {
                inicial: "Escoja el periodo y pulse Generar. Cada cuenta sale con su saldo y el del año anterior.",
                generado: () => "Cada cuenta sale con su saldo y el del año anterior. Las filas en negrilla son los totales.",
            },
            formatos: ["pdf"],
        });

        onMounted(async () => {
            const datos = await api.post("getDatosIniciales");
            if (!datos.status) {
                alert({ title: datos.msg, tone: "danger" });
                return;
            }
            centros.value = datos.centros.map(({ id_cc: codigo, nombre }) => ({ value: String(codigo), label: `${codigo} - ${nombre}`, nombre }));
            if (pedidos.has("fecha_inicial")) {
                generar();
            }
        });

        return {
            nota, isDesactualizado, isGenerando, errores, filtros, centros, titulo,
            generar() {
                if (revisar()) {
                    generar();
                }
            },
            /** The PDF prints what is on the table. */
            exportar() {
                const { filtros: { centro, ...fechas }, respuesta: { totales, combinado, vigencia_actual, vigencia_anterior } } = reporte.value;
                openDocument(api.urlOf("pdf"), {
                    ...fechas, vigencia_actual, vigencia_anterior,
                    tipo_reporte: tipo,
                    nombre_centro: centros.value.find(({ value }) => value === centro)?.nombre ?? "",
                    totales: JSON.stringify(totales),
                    combinado: JSON.stringify(combinado),
                });
            },
            tablas: computed(() => tablas.map(({ cuentas, grupos }) => ({
                cuentas,
                columnas: [
                    { key: "cuenta", label: "Código", fit: true },
                    { key: "nombre", label: cuentas },
                    { key: "actual", label: String(reporte.value?.respuesta.vigencia_actual ?? "Vigencia actual"), format: "money", fit: true },
                    { key: "anterior", label: String(reporte.value?.respuesta.vigencia_anterior ?? "Vigencia anterior"), format: "money", fit: true },
                ],
                filas: reporte.value ? filasDe(grupos, reporte.value.respuesta) : [],
            }))),
            resumen: computed(() => (reporte.value ? `Saldos ${dateRange(reporte.value.filtros.fecha_inicial, reporte.value.filtros.fecha_final)}` : "Saldos")),
        };
    },
    template: `
        <app-frame @action="exportar">
            <div class="ui-page">
                <ui-page-title :title="titulo" icon="calculator" />
                <ui-alert tone="warning" :hint="!isDesactualizado">{{ nota }}</ui-alert>
                <ui-filters :buttons="false" @search="generar">
                    <period-field class="ui-span-3" v-model:from="filtros.fecha_inicial" v-model:to="filtros.fecha_final" required :error="errores.fecha_inicial || errores.fecha_final" />
                    <ui-combobox class="ui-span-2" label="Centro de costo" clearable placeholder="Todos" :options="centros" :model-value="filtros.centro" @update:model-value="filtros.centro = $event ?? ''" />
                    <ui-button type="submit" variant="primary" label="Generar" :loading="isGenerando" />
                </ui-filters>
                <div class="ui-page__results"><h2 class="ui-page__title">{{ resumen }}</h2></div>
                <tabla-estado v-if="tablas.length === 1" fill :caption="titulo" :columnas="tablas[0].columnas" :filas="tablas[0].filas" empty="Genere el estado para ver los saldos." />
                <div v-else class="ui-page__body">
                    <div class="ui-home-panels">
                        <tabla-estado v-for="tabla in tablas" :key="tabla.cuentas" :caption="tabla.cuentas" :columnas="tabla.columnas" :filas="tabla.filas" empty="Genere el estado para ver los saldos." />
                    </div>
                </div>
            </div>
        </app-frame>`,
});
