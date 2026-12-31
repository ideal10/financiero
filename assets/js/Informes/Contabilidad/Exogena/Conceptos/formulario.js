/** El concepto y sus cuentas, con el valor que toma cada una. */
import { nuevaFila, quitarFila } from "../../../../Parametrizacion/Nomina/comun/filas.js";
import { propsFormulario } from "../../../../Parametrizacion/Nomina/comun/pantallas.js";
import { opcionesCon } from "../comun/api.js";
import { VentanaCuentas } from "./ventana_cuentas.js";

const COLUMNAS = [
    { key: "cuenta", label: "Cuenta", nowrap: true, fit: true },
    { key: "nombre", label: "Nombre" },
    { key: "tipo", label: "Valor que toma", width: "16rem" },
];

export const FormularioConcepto = {
    components: { VentanaCuentas },
    props: propsFormulario,
    data: () => ({ COLUMNAS, isAgregando: false }),
    computed: {
        formatos() {
            return opcionesCon(this.opciones.formatos ?? [], this.form.formato);
        },
        /** Los del formato escogido. */
        conceptos() {
            return opcionesCon((this.opciones.conceptos ?? []).filter(({ format }) => format === this.form.formato), this.form.codigo);
        },
        tipos() {
            return (this.opciones.tipos ?? []).map(({ code, name }) => ({ value: code, label: name }));
        },
        agregadas() {
            return this.form.cuentas.map(({ cuenta }) => cuenta);
        },
    },
    methods: {
        nombreTipo(tipo) {
            return this.tipos.find(({ value }) => value === tipo)?.label ?? "Sin escoger";
        },
        elegirFormato(formato) {
            Object.assign(this.form, { formato, codigo: "" });
        },
        /** Una nueva toma los débitos, la primera opción, como en la pantalla anterior. */
        agregar({ code, name }) {
            this.form.cuentas.push(nuevaFila({ cuenta: code, nombre: name, tipo: this.tipos[0].value }));
        },
        quitar(fila) {
            return quitarFila(this.form.cuentas, fila, "¿Quitar la cuenta?", `${fila.cuenta} ${fila.nombre}`);
        },
    },
    template: `
        <ui-panel v-if="editable" title="Concepto">
            <ui-form-grid :columns="2">
                <ui-combobox label="Formato" required placeholder="Seleccione" :options="formatos" :model-value="form.formato" :error="errores.formato" @update:model-value="elegirFormato" />
                <ui-combobox v-model="form.codigo" label="Concepto" required :placeholder="form.formato ? 'Seleccione' : 'Escoja primero el formato'" :options="conceptos" :disabled="!form.formato" :error="errores.codigo" />
            </ui-form-grid>
        </ui-panel>
        <ui-panel title="Cuentas contables" :count="form.cuentas.length" description="Cada cuenta suma los movimientos del año de todas las que empiezan por su código. Saldo suma además lo que el tercero traía de años anteriores.">
            <template v-if="editable" #actions><ui-button size="sm" icon="add" label="Agregar cuentas" @click="isAgregando = true" /></template>
            <ui-alert v-if="errores.cuentas" tone="danger">{{ errores.cuentas }}</ui-alert>
            <ui-table caption="Cuentas contables" :columns="COLUMNAS" :rows="form.cuentas" empty="Todavía no tiene cuentas." :removable="editable" remove-text="Quitar la cuenta" @remove="quitar">
                <template #cell-tipo="{ row }">
                    <ui-select v-if="editable" v-model="row.tipo" size="sm" placeholder="Seleccione" required :aria-label="'Valor que toma la cuenta ' + row.cuenta" :options="tipos" :error="errores.cuentas && row.tipo === '' ? 'Escoja el valor' : ''" />
                    <template v-else>{{ nombreTipo(row.tipo) }}</template>
                </template>
            </ui-table>
            <ventana-cuentas v-if="editable" v-model="isAgregando" :catalogo="opciones.cuentas" :agregadas="agregadas" @agregar="agregar" />
        </ui-panel>`,
};
