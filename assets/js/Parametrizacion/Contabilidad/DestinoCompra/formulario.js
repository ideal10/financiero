/** El nombre del destino y las cuentas contables que se ofrecen al escogerlo. */
import { formatDate } from "../../../stylebook/index.js";
import { quitarFila } from "../../Nomina/comun/filas.js";
import { propsFormulario } from "../../Nomina/comun/pantallas.js";
import { CampoCuenta, CuentaLeida } from "../comun/cuentas.js";
import { DESTINO, isAlReves, rangoVacio } from "./destino.js";

const COLUMNAS = [
    ...(DESTINO.conFecha ? [{ key: "fecha", label: "Rige desde", format: (fecha) => (fecha ? formatDate(fecha) : "Sin fecha"), nowrap: true, width: "12rem" }] : []),
    { key: "desde", label: "Desde la cuenta" },
    { key: "hasta", label: "Hasta la cuenta" },
];

const texto = (cuenta) => (cuenta ? `${cuenta.code} ${cuenta.name}` : "");

export const FormularioDestino = {
    components: { CampoCuenta, CuentaLeida },
    props: propsFormulario,
    data: () => ({ COLUMNAS, conFecha: DESTINO.conFecha, api: DESTINO.api }),
    methods: {
        isAlReves,
        errorHasta(rango) {
            if (isAlReves(rango)) {
                return "Va antes de la primera";
            }
            return this.errores.rangos && !rango.hasta ? "Escoja la cuenta" : "";
        },
        agregar() {
            this.form.rangos.push(rangoVacio());
        },
        quitar(rango) {
            return quitarFila(this.form.rangos, rango, "¿Quitar las cuentas?", [texto(rango.desde), texto(rango.hasta)].filter(Boolean).join(" a "));
        },
    },
    template: `
        <ui-panel v-if="editable" title="El destino">
            <ui-input v-model="form.nombre" label="Nombre" required :maxlength="conFecha ? 300 : 200" autocomplete="off" :error="errores.nombre" />
        </ui-panel>
        <ui-panel title="Cuentas contables">
            <template v-if="editable" #actions><ui-button size="sm" icon="add" @click="agregar">Agregar cuentas</ui-button></template>
            <ui-table caption="Cuentas contables" :columns="COLUMNAS" :rows="form.rangos" empty="Todavía no hay cuentas." :removable="editable" remove-text="Quitar las cuentas" @remove="quitar">
                <template v-if="editable" #cell-fecha="{ row }"><ui-date-input v-model="row.fecha" aria-label="Rige desde" :error="errores.rangos && !row.fecha ? 'Escriba la fecha' : ''" /></template>
                <template #cell-desde="{ row }">
                    <campo-cuenta v-if="editable" v-model="row.desde" :api="api" label="Primera cuenta" :error="errores.rangos && !row.desde ? 'Escoja la cuenta' : ''" />
                    <cuenta-leida v-else :cuenta="row.desde" />
                </template>
                <template #cell-hasta="{ row }">
                    <campo-cuenta v-if="editable" v-model="row.hasta" :api="api" :datos="{ desde: row.desde?.code }" label="Última cuenta" :title="row.desde ? 'Última cuenta, de la ' + row.desde.code + ' en adelante' : 'Última cuenta'" :disabled="!row.desde" :error="errorHasta(row)" />
                    <cuenta-leida v-else :cuenta="row.hasta" />
                </template>
            </ui-table>
            <ui-alert v-if="errores.rangos" tone="danger">{{ errores.rangos }}</ui-alert>
        </ui-panel>`,
};
