/**
 * Contabilidad > Libros oficiales > Libro mayor y balances (docs/es/contabilidad/libros-oficiales.md).
 * The numbers come from Modules\Contabilidad\LibroMayor. Opened with
 * ?nivel=&periodo1=&anio= it generates right away.
 */
import { alert, mountScreen, server, toDateInput } from "../../../stylebook/index.js";
import { useObligatorios } from "../comun/obligatorios.js";
import { URL_REPORTES, bandera, cuantos, escribir, opcionDe, pedidos, useReporte } from "../comun/reporte.js";
import { OBLIGATORIOS, nombreDelMes, opcionesDeMes } from "./meses.js";

const { computed, onMounted, reactive, ref } = Vue;

const api = server("Contabilidad/Reportes/LibroMayor");

const COLUMNAS = [
    { key: "code", label: "Código", nowrap: true, fit: true },
    { key: "name", label: "Cuenta" },
    { key: "opening_debits", label: "Saldo anterior débito", format: "money", fit: true },
    { key: "opening_credits", label: "Saldo anterior crédito", format: "money", fit: true },
    { key: "debits", label: "Débito", format: "money", fit: true },
    { key: "credits", label: "Crédito", format: "money", fit: true },
    { key: "closing_debit", label: "Saldo final débito", format: "money", fit: true },
    { key: "closing_credit", label: "Saldo final crédito", format: "money", fit: true },
];

/** The first and the last day of a month. */
const rangoDelMes = ({ anio, periodo1 }) => [new Date(anio, periodo1 - 1, 1), new Date(anio, periodo1, 0)].map(toDateInput);

mountScreen({
    setup() {
        const niveles = ref([]);
        const meses = ref([]);
        const anios = ref([]);
        const centros = ref([]);
        const filtros = reactive({
            nivel: pedidos.get("nivel") ?? "",
            periodo1: pedidos.get("periodo1") ?? "",
            anio: pedidos.get("anio") ?? "",
            cc: pedidos.get("cc") ?? "",
            consolidado: pedidos.get("consolidado") === "1",
            cierre: pedidos.get("cierre") === "1",
        });
        const { errores, revisar } = useObligatorios(filtros, OBLIGATORIOS);
        const { generar, ...tabla } = useReporte(api, {
            ruta: "libro-mayor",
            /** LibroMayorRequest */
            leerFiltros: () => ({
                ...filtros,
                cc: filtros.consolidado ? "" : filtros.cc,
                consolidado: bandera(filtros.consolidado),
                cierre: bandera(filtros.cierre),
            }),
            leer: ({ lines, totals }) => ({ lineas: lines, totales: { name: "Totales", ...totals } }),
            notas: {
                inicial: "Escoja el mes, el año y el nivel, y pulse Generar.",
                generado: () => "Doble clic en una cuenta del nivel escogido para abrir su auxiliar del mes. Las cuentas en negrilla son las que las agrupan.",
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
            meses.value = opcionesDeMes(datos.meses);
            anios.value = datos.anios.map(String);
            centros.value = datos.centros.map(opcionDe);
            filtros.nivel ||= niveles.value[0] ?? "";
            if (pedidos.has("periodo1")) {
                generar();
            }
        });

        return {
            ...tabla, COLUMNAS, errores, escribir, filtros, niveles, meses, anios, centros,
            generar() {
                if (revisar()) {
                    generar();
                }
            },
            abrir({ report_level: isDelNivel, code: cuenta }) {
                if (isDelNivel) {
                    const [fecha, fecha2] = rangoDelMes(reporte.value.filtros);
                    window.open(`${URL_REPORTES}/auxiliar-cuenta?${new URLSearchParams({ cuenta, fecha, fecha2 })}`, "_blank");
                }
            },
            titulo: computed(() => (reporte.value ? `${cuantos(reporte.value.lineas.length, "cuenta", "cuentas")} de ${nombreDelMes(meses.value, reporte.value.filtros)}` : "Cuentas")),
            vacio: computed(() => (reporte.value ? "No hay cuentas con saldo o movimientos en el mes." : "Genere el libro para ver las cuentas.")),
        };
    },
    template: `
        <app-frame @action="exportar">
            <div class="ui-page">
                <ui-page-title title="Ver Libro Mayor y Balances" icon="book" />
                <ui-alert tone="warning" :hint="!isDesactualizado">{{ nota }}</ui-alert>
                <ui-filters :buttons="false" @search="generar">
                    <ui-select v-model="filtros.periodo1" label="Mes" required placeholder="Seleccione" :options="meses" :error="errores.periodo1" />
                    <ui-select v-model="filtros.anio" label="Año" required placeholder="Seleccione" :options="anios" :error="errores.anio" />
                    <ui-select v-model="filtros.nivel" label="Nivel" :options="niveles" />
                    <ui-combobox class="ui-span-2" label="Centro de costo" clearable placeholder="Todos" :options="centros" :disabled="filtros.consolidado" :model-value="filtros.cc" @update:model-value="filtros.cc = $event ?? ''" />
                    <template #more>
                        <ui-form-row>
                            <ui-tooltip class="ui-span-auto" text="Incluye los centros de costo de otras entidades"><ui-switch v-model="filtros.consolidado" label="Consolidado" /></ui-tooltip>
                            <ui-tooltip class="ui-span-auto" text="Incluye los comprobantes de cierre"><ui-switch v-model="filtros.cierre" label="Cierre" /></ui-tooltip>
                            <ui-button type="submit" variant="primary" label="Generar" :loading="isGenerando" />
                        </ui-form-row>
                    </template>
                </ui-filters>
                <div class="ui-page__results"><h2 class="ui-page__title">{{ titulo }}</h2></div>
                <ui-table fill row-key="code" caption="Libro mayor y balances" :columns="COLUMNAS" :rows="visibles" :totals="reporte?.totales" :empty="vacio"
                    openable open-text="Doble clic en una cuenta del nivel escogido para abrir su auxiliar" @open="abrir" @end="mostrarMas">
                    <template v-for="columna in COLUMNAS" #[\`cell-\${columna.key}\`]="{ row, value }"><strong v-if="!row.report_level">{{ escribir(columna, value) }}</strong><template v-else>{{ escribir(columna, value) }}</template></template>
                </ui-table>
            </div>
        </app-frame>`,
});
