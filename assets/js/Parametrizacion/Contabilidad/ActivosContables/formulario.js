/** El tipo de activo y sus cuentas, por centro de costo. */
import { formatDate } from "../../../stylebook/index.js";
import { quitarFila } from "../../Nomina/comun/filas.js";
import { CampoOpcion, textoEscogido } from "../../Nomina/comun/opciones.js";
import { propsFormulario } from "../../Nomina/comun/pantallas.js";
import { CampoCuenta, CuentaLeida } from "../comun/cuentas.js";
import { ACTIVO, CUENTAS, conDisposicion, escribirTipo, falta, filaVacia } from "./activo.js";

const COLUMNAS = [
    { key: "fecha", label: "Rige desde", format: (fecha) => (fecha ? formatDate(fecha) : "Sin fecha"), nowrap: true, width: "11rem" },
    { key: "centro", label: "Centro de costo", width: "12rem" },
    ...(conDisposicion ? [{ key: "disposicion", label: "Disposición", width: "12rem" }] : []),
    ...CUENTAS,
];

export const FormularioActivo = {
    components: { CampoCuenta, CampoOpcion, CuentaLeida },
    props: propsFormulario,
    data: () => ({ COLUMNAS, CUENTAS, api: ACTIVO.api }),
    methods: {
        escribirTipo, textoEscogido,
        error(fila, campo, mensaje) {
            return this.errores.filas && falta(fila, campo) ? mensaje : "";
        },
        agregar() {
            this.form.filas.push(filaVacia(this.form.filas));
        },
        quitar(fila) {
            return quitarFila(this.form.filas, fila, "¿Quitar la fila?", CUENTAS.map(({ key }) => fila[key]?.code).filter(Boolean).join(", "));
        },
    },
    template: `
        <ui-panel v-if="editable" title="El activo">
            <campo-opcion v-model="form.tipo" :lista="opciones.tipos" :escribir="escribirTipo" label="Tipo de activo" required :error="errores.tipo" />
        </ui-panel>
        <ui-panel title="Cuentas contables" :count="form.filas.length">
            <template v-if="editable" #actions><ui-button size="sm" icon="add" @click="agregar">Agregar fila</ui-button></template>
            <ui-table caption="Cuentas contables" :columns="COLUMNAS" :rows="form.filas" empty="Todavía no hay cuentas." :removable="editable" remove-text="Quitar la fila" @remove="quitar">
                <template v-if="editable" #cell-fecha="{ row }"><ui-date-input v-model="row.fecha" aria-label="Rige desde" :error="error(row, 'fecha', 'Escriba la fecha')" /></template>
                <template #cell-centro="{ row }">
                    <campo-opcion v-if="editable" v-model="row.centro" :lista="opciones.centros" aria-label="Centro de costo" required :error="error(row, 'centro', 'Escoja el centro')" />
                    <template v-else>{{ textoEscogido(opciones.centros, row.centro) }}</template>
                </template>
                <template #cell-disposicion="{ row }">
                    <campo-opcion v-if="editable" v-model="row.disposicion" :lista="opciones.disposiciones" aria-label="Disposición" required :error="error(row, 'disposicion', 'Escoja la disposición')" />
                    <template v-else>{{ textoEscogido(opciones.disposiciones, row.disposicion) }}</template>
                </template>
                <template v-for="{ key, label } in CUENTAS" :key="key" #[\`cell-\${key}\`]="{ row }">
                    <campo-cuenta v-if="editable" v-model="row[key]" :api="api" :label="label" :error="error(row, key, 'Escoja la cuenta')" />
                    <cuenta-leida v-else :cuenta="row[key]" />
                </template>
            </ui-table>
            <ui-alert v-if="errores.filas" tone="danger">{{ errores.filas }}</ui-alert>
        </ui-panel>`,
};
