/** Las filas de cuentas del cierre de costos. */
import { quitarFila } from "../../Nomina/comun/filas.js";
import { propsFormulario } from "../../Nomina/comun/pantallas.js";
import { CampoCuenta, CuentaLeida } from "../comun/cuentas.js";
import { CIERRE_COSTOS, CUENTAS, filaVacia } from "./filas.js";

export const FilasCierreCostos = {
    components: { CampoCuenta, CuentaLeida },
    props: propsFormulario,
    data: () => ({ CUENTAS, api: CIERRE_COSTOS.api }),
    methods: {
        agregar() {
            this.form.filas.push(filaVacia());
        },
        quitar(fila) {
            return quitarFila(this.form.filas, fila, "¿Quitar la fila?", CUENTAS.map(({ key }) => fila[key]?.code).filter(Boolean).join(", "));
        },
    },
    template: `
        <ui-panel title="Cuentas del cierre de costos" :count="form.filas.length">
            <template v-if="editable" #actions><ui-button size="sm" icon="add" @click="agregar">Agregar fila</ui-button></template>
            <ui-table caption="Cuentas del cierre de costos" :columns="CUENTAS" :rows="form.filas" empty="Todavía no hay cuentas." :removable="editable" remove-text="Quitar la fila" @remove="quitar">
                <template v-for="{ key, label } in CUENTAS" :key="key" #[\`cell-\${key}\`]="{ row }">
                    <campo-cuenta v-if="editable" v-model="row[key]" :api="api" :datos="{ columna: key }" :label="label" :error="errores.filas && !row[key] ? 'Escoja la cuenta' : ''" />
                    <cuenta-leida v-else :cuenta="row[key]" />
                </template>
            </ui-table>
            <ui-alert v-if="errores.filas" tone="danger">{{ errores.filas }}</ui-alert>
        </ui-panel>`,
};
