/** El nombre del nivel con un salario por año, y al lado los cargos que lo tienen. */
import { formatMoney } from "../../../stylebook/index.js";
import { quitarFila } from "../comun/filas.js";
import { BotonNorma } from "../comun/norma.js";
import { propsFormulario } from "../comun/pantallas.js";
import { isAnio, siguienteAnio } from "./nivel.js";

const COLUMNAS = [
    { key: "vigencia", label: "Año", align: "center", width: "7rem" },
    { key: "valor", label: "Salario", format: "money" },
    { key: "norma", label: "Norma", align: "center", fit: true },
];

export const FormularioNivel = {
    components: { BotonNorma },
    props: propsFormulario,
    data: () => ({ COLUMNAS }),
    methods: {
        isAnio,
        agregar() {
            this.form.valores.push(siguienteAnio(this.form.valores));
        },
        quitar(fila) {
            return quitarFila(this.form.valores, fila, "¿Quitar el año?", fila.valor ? `${fila.vigencia}, con un salario de ${formatMoney(fila.valor)}.` : "");
        },
    },
    template: `
        <ui-panel v-if="editable" title="El nivel">
            <ui-input v-model="form.nombre" label="Nombre" required maxlength="100" autocomplete="off" :error="errores.nombre" />
        </ui-panel>
        <ui-panel title="Salario mensual por año">
            <template v-if="editable" #actions><ui-button size="sm" icon="add" @click="agregar">Agregar año</ui-button></template>
            <ui-table caption="Salario mensual por año" :columns="COLUMNAS" :rows="form.valores" :removable="editable && form.valores.length > 1" remove-text="Quitar el año" @remove="quitar">
                <template v-if="editable" #cell-vigencia="{ row }"><ui-input v-model="row.vigencia" inputmode="numeric" maxlength="4" autocomplete="off" aria-label="Año" :error="errores.valores && !isAnio(row.vigencia) ? 'Cuatro cifras' : ''" /></template>
                <template v-if="editable" #cell-valor="{ row }"><ui-money-input v-model="row.valor" :aria-label="'Salario de ' + row.vigencia" :error="errores.valores && !(row.valor > 0) ? 'Mayor que cero' : ''" /></template>
                <template #cell-norma="{ row }"><boton-norma etiqueta="Ver" :norma="opciones.normas?.nivel_salarial" :vigencia="row.vigencia" /></template>
            </ui-table>
            <ui-alert v-if="errores.valores" tone="danger">{{ errores.valores }}</ui-alert>
        </ui-panel>`,
};

export const CargosNivel = {
    props: propsFormulario,
    template: `
        <ui-panel title="Cargos activos con este nivel" :count="usos.length">
            <ui-list v-if="usos.length" :items="usos.map((cargo) => ({ label: cargo }))" />
            <ui-empty v-else title="Ningún cargo activo lo tiene." />
        </ui-panel>`,
};
