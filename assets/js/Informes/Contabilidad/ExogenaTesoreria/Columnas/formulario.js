/** El código, el nombre y las variables de pago de una columna. */
import { propsFormulario } from "../../../../Parametrizacion/Nomina/comun/pantallas.js";

const COLUMNAS = [
    { key: "codigo", label: "Código", align: "center", nowrap: true, fit: true },
    { key: "nombre", label: "Nombre" },
];

export const FormularioColumna = {
    props: propsFormulario,
    data: () => ({ COLUMNAS }),
    computed: {
        disponibles() {
            const elegidas = new Set(this.form.variables.map(({ codigo }) => codigo));
            return (this.opciones.variables ?? []).filter(({ codigo }) => !elegidas.has(codigo)).map(({ codigo, nombre }) => ({ value: codigo, label: `${codigo} - ${nombre}` }));
        },
    },
    methods: {
        agregar(elegido) {
            const variable = this.opciones.variables.find(({ codigo }) => codigo === elegido);
            if (variable) {
                this.form.variables.push(variable);
            }
        },
        quitar({ codigo: quitado }) {
            this.form.variables = this.form.variables.filter(({ codigo }) => codigo !== quitado);
        },
    },
    template: `
        <ui-panel v-if="editable" title="Datos">
            <ui-form-grid :columns="3">
                <ui-input v-model="form.codigo" label="Código" required maxlength="5" inputmode="numeric" autocomplete="off" :error="errores.codigo" />
                <ui-input v-model="form.nombre" class="ui-span-2" label="Nombre" required maxlength="200" autocomplete="off" :error="errores.nombre" />
            </ui-form-grid>
        </ui-panel>
        <ui-panel title="Variables de pago" :count="form.variables.length">
            <ui-combobox v-if="editable" :key="form.variables.length" label="Agregar variable de pago" placeholder="Seleccione" :options="disponibles" model-value="" @update:model-value="agregar" />
            <ui-table caption="Variables de pago" row-key="codigo" :columns="COLUMNAS" :rows="form.variables" empty="Esta columna no tiene variables de pago." :removable="editable" remove-text="Quitar la variable" @remove="quitar" />
        </ui-panel>`,
};
