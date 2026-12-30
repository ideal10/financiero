/**
 * Contabilidad > Estado de comprobantes > the movements of an account against
 * the document they come from, for its six sources
 * (docs/es/contabilidad/comparar-documento-origen.md). Opened with
 * ?fecha=&fecha2=&cuenta= it generates right away.
 */
import { mountScreen, page } from "../../../stylebook/index.js";
import { useCodigos } from "../../Reportes/Auxiliares/codigos.js";
import { CampoCuenta } from "../../Reportes/comun/campo_codigo.js";
import { bandera } from "../../Reportes/comun/reporte.js";
import { InformePeriodo, PERIODO, comparacion, leerDireccion, valor } from "./comun/informe.js";

const { onMounted, reactive } = Vue;

const { convenciones, cruzado, hasSaldos, isNomina, tipos } = page.screen;

/** What a movement without crossed documents does not have. */
const SIN_CRUCE = "-";

const COLUMNAS = [
    { key: "date", label: "Fecha", format: "date", fit: true },
    { key: "voucher_type_label", label: "Tipo comp." },
    { key: "voucher_number", label: "No. comp.", align: "center", fit: true },
    { key: "cost_center", label: "CC", align: "center", fit: true },
    { key: "third_party_name", label: "Tercero" },
    { key: "detail", label: "Detalle" },
    ...(hasSaldos ? [valor("balance_before", "Saldo anterior")] : []),
    valor("debit", "Débito"),
    valor("credit", "Crédito"),
    ...(hasSaldos ? [valor("balance_after", "Saldo final")] : []),
    { key: "crossed_numbers", label: cruzado, align: "center" },
    valor("amount", "Valor"),
    valor("difference", "Diferencia"),
];

mountScreen({
    components: { CampoCuenta, InformePeriodo },
    setup() {
        const filtros = leerDireccion({ ...PERIODO, cuenta: "", agrupado: "0", tipoB: tipos[0]?.value ?? "" });
        const base = comparacion({ controlador: "CompararDocumentoOrigen", columnas: COLUMNAS, nombre: ["movimiento", "movimientos"] });
        const { leer, campo } = useCodigos(base.api, filtros, ["cuenta"]);
        /** The row_id of the movements pointed out; only the first one with an id shows it. */
        const resaltados = reactive(new Set());
        const primeros = new Map();
        const tonos = Object.fromEntries(convenciones.map(({ status, tone }) => [status, tone]));

        onMounted(() => {
            if (filtros.cuenta !== "") {
                leer();
            }
        });

        return {
            tipos, filtros, campo, bandera, SIN_CRUCE,
            informe: {
                ...base,
                obligatorios: { cuenta: "Escoja la cuenta" },
                inicial: "Escoja el periodo y la cuenta y pulse Generar.",
                leer({ data }) {
                    resaltados.clear();
                    primeros.clear();
                    data.filter(({ row_id }) => !primeros.has(row_id)).forEach((fila) => primeros.set(fila.row_id, fila));
                    return { lineas: data };
                },
                tono: (fila) => (resaltados.has(fila.row_id) && primeros.get(fila.row_id) === fila ? "warning" : tonos[fila.status]),
                /** In payroll a click on a settlement points out, or clears, the disbursements it was compared with. */
                pulsar: isNomina ? ({ toggle_ids }) => toggle_ids.forEach((id) => resaltados[resaltados.has(id) ? "delete" : "add"](id)) : null,
            },
            /** The pointer on the crossed numbers points out their movement. */
            entrar: ({ hover_on }) => resaltados.add(hover_on),
            salir: ({ hover_off }) => resaltados.delete(hover_off),
        };
    },
    template: `
        <informe-periodo v-bind="informe" :filtros="filtros">
            <template #filtros="{ errores }">
                <campo-cuenta v-bind="campo('cuenta')" solo-auxiliares label="Cuenta" required maxlength="9" :error="errores.cuenta" />
                <ui-select v-if="tipos.length" v-model="filtros.tipoB" class="ui-span-2" label="Tipo" :options="tipos" />
                <ui-switch label="Agrupado" :model-value="filtros.agrupado === '1'" @update:model-value="filtros.agrupado = bandera($event)" />
            </template>
            <template #cell-crossed_numbers="{ row, value }"><span v-if="row.is_crossed" @mouseenter="entrar(row)" @mouseleave="salir(row)">{{ value }}</span><template v-else>{{ SIN_CRUCE }}</template></template>
            <template v-for="clave in ['amount', 'difference']" #[\`cell-\${clave}\`]="{ row, value }">{{ row.is_crossed ? $ui.formatMoney(value) : SIN_CRUCE }}</template>
        </informe-periodo>`,
});
