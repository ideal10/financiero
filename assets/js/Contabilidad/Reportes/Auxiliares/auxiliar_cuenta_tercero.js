/**
 * Contabilidad > Auxiliares > Auxiliar por cuenta y tercero (docs/es/contabilidad/auxiliar-cuenta-tercero.md).
 * The lines come from Modules\Contabilidad\AuxiliarCuentaTercero. Opened with
 * ?cuenta=&cuenta2=&fecha=&fecha2= it generates right away.
 */
import { dateRange, mountScreen, server, toDateInput } from "../../../stylebook/index.js";
import { CampoCuenta, CampoTercero } from "../comun/campo_codigo.js";
import { useObligatorios } from "../comun/obligatorios.js";
import { URL_REPORTES, bandera, cuantos, escribir, pedidos, useReporte } from "../comun/reporte.js";
import { useCodigos } from "./codigos.js";

const { computed, onMounted, reactive } = Vue;

const api = server("Contabilidad/Reportes/AuxiliarCuentaTercero");

const COLUMNAS = [
    { key: "account", label: "Cuenta", nowrap: true, fit: true },
    { key: "account_name", label: "Nombre cuenta" },
    { key: "third_party", label: "Nit/Cédula", nowrap: true, fit: true },
    { key: "third_party_name", label: "Tercero" },
    { key: "opening_balance", label: "Saldo ant.", format: "money", fit: true },
    { key: "debits", label: "Débito", format: "money", fit: true },
    { key: "credits", label: "Crédito", format: "money", fit: true },
    { key: "closing_balance", label: "Nuevo saldo", format: "money", fit: true },
];

/** The lines, with a row that names each account before its first one. */
const conCuentas = (lineas) => lineas.flatMap((linea, indice) => (linea.account === lineas[indice - 1]?.account
    ? [linea]
    : [{ isCuenta: true, account: linea.account, account_name: linea.account_name }, linea]));

const hoy = toDateInput(new Date());

mountScreen({
    components: { CampoCuenta, CampoTercero },
    setup() {
        const filtros = reactive({
            cuenta: pedidos.get("cuenta") ?? "",
            cuenta2: pedidos.get("cuenta2") ?? "",
            fecha: pedidos.get("fecha") ?? `${hoy.slice(0, 4)}-01-01`,
            fecha2: pedidos.get("fecha2") ?? hoy,
            tercero: pedidos.get("tercero") ?? "",
            cc: pedidos.get("cc") ?? "",
            consolidado: pedidos.get("consolidado") === "1",
        });
        const { errores, revisar } = useObligatorios(filtros, { fecha: "Escoja las dos fechas", fecha2: "Escoja las dos fechas" });
        const { generar, ...tabla } = useReporte(api, {
            ruta: "auxiliar-cuenta-tercero",
            /** AuxiliarCuentaTerceroRequest */
            leerFiltros: () => ({ ...filtros, consolidado: bandera(filtros.consolidado) }),
            leer: ({ lines, totals }) => ({ lineas: conCuentas(lines), cantidad: lines.length, totales: { third_party_name: "Totales", ...totals } }),
            notas: {
                inicial: "Escoja las cuentas y el periodo, y pulse Generar.",
                generado: () => "Doble clic en una línea para abrir el auxiliar de ese tercero y cuenta.",
            },
            formatos: ["pdf", "excel", "csv"],
        });
        const { reporte, isDesactualizado } = tabla;

        /** As in the legacy screen, a final account that exists generates the report. */
        const { centros, nombres, campo, leer: leerNombres } = useCodigos(api, filtros, ["cuenta", "cuenta2", "tercero"], (cambiado) => {
            if (cambiado === "cuenta2" && nombres.cuenta2 !== "" && filtros.fecha !== "" && filtros.fecha2 !== "" && (reporte.value === null || isDesactualizado.value)) {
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
            ...tabla, COLUMNAS, errores, escribir, filtros, centros, campo,
            generar() {
                if (revisar()) {
                    generar();
                }
            },
            abrir({ isCuenta, account: cuenta, third_party: tercero }) {
                if (!isCuenta) {
                    const { fecha, fecha2 } = reporte.value.filtros;
                    window.open(`${URL_REPORTES}/auxiliar-tercero-cuenta?${new URLSearchParams({ tercero, cuenta, cuenta2: cuenta, fecha, fecha2 })}`, "_blank");
                }
            },
            titulo: computed(() => {
                if (reporte.value === null) {
                    return "Terceros por cuenta";
                }
                const { filtros: { cuenta, cuenta2, fecha, fecha2 }, cantidad } = reporte.value;
                const rango = [cuenta && `desde la cuenta ${cuenta}`, cuenta2 && `hasta la ${cuenta2}`].filter(Boolean).join(" ");
                return [cuantos(cantidad, "línea", "líneas"), rango, dateRange(fecha, fecha2)].filter(Boolean).join(" · ");
            }),
            vacio: computed(() => (reporte.value ? "No hay terceros con saldo o movimientos en el periodo." : "Genere el auxiliar para ver los terceros.")),
        };
    },
    template: `
        <app-frame @action="exportar">
            <div class="ui-page">
                <ui-page-title title="Ver Auxiliar por Cuenta y Tercero" icon="book" />
                <ui-alert tone="warning" :hint="!isDesactualizado">{{ nota }}</ui-alert>
                <ui-filters :buttons="false" @search="generar">
                    <ui-form-grid class="ui-span-full" columns="5">
                        <campo-cuenta v-bind="campo('cuenta')" label="Cuenta inicial" />
                        <campo-cuenta v-bind="campo('cuenta2')" label="Cuenta final" />
                        <campo-tercero v-bind="campo('tercero')" label="Tercero" />
                        <period-field class="ui-span-2" v-model:from="filtros.fecha" v-model:to="filtros.fecha2" required :error="errores.fecha || errores.fecha2" />
                    </ui-form-grid>
                    <template #more>
                        <ui-form-row>
                            <ui-combobox label="Centro de costo" clearable placeholder="Todos" :options="centros" :model-value="filtros.cc" @update:model-value="filtros.cc = $event ?? ''" />
                            <ui-tooltip class="ui-span-auto" text="Incluye los comprobantes de consolidación"><ui-switch v-model="filtros.consolidado" label="Consolidado" /></ui-tooltip>
                            <ui-button type="submit" variant="primary" label="Generar" :loading="isGenerando" />
                        </ui-form-row>
                    </template>
                </ui-filters>
                <div class="ui-page__results"><h2 class="ui-page__title">{{ titulo }}</h2></div>
                <ui-table fill caption="Auxiliar por cuenta y tercero" :columns="COLUMNAS" :rows="visibles" :totals="reporte?.totales" :empty="vacio"
                    openable open-text="Doble clic en un tercero para abrir su auxiliar en la cuenta" @open="abrir" @end="mostrarMas">
                    <template v-for="columna in COLUMNAS" #[\`cell-\${columna.key}\`]="{ row, value }"><strong v-if="row.isCuenta">{{ value }}</strong><template v-else>{{ escribir(columna, value) }}</template></template>
                </ui-table>
            </div>
        </app-frame>`,
});
