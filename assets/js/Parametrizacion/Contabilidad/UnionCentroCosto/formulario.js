/** Las filas de sección presupuestal y centro de costo. */
import { quitarFila } from "../../Nomina/comun/filas.js";
import { CampoOpcion, textoEscogido } from "../../Nomina/comun/opciones.js";
import { propsFormulario } from "../../Nomina/comun/pantallas.js";
import { isRepetida, unionVacia } from "./union.js";

const COLUMNAS = [{ key: "seccion", label: "Sección presupuestal" }, { key: "centro", label: "Centro de costo" }];

export const FormularioUnion = {
    components: { CampoOpcion },
    props: propsFormulario,
    data: () => ({ COLUMNAS }),
    methods: {
        textoEscogido,
        agregar() {
            this.form.uniones.push(unionVacia());
        },
        quitar(union) {
            const escogidos = [union.seccion && textoEscogido(this.opciones.secciones, union.seccion), union.centro && textoEscogido(this.opciones.centros, union.centro)];
            return quitarFila(this.form.uniones, union, "¿Quitar la unión?", escogidos.filter(Boolean).join(" con "));
        },
        errorDe(union, campo) {
            if (!this.errores.uniones) {
                return "";
            }
            return union[campo] === "" ? "Escójalo" : (campo === "centro" && isRepetida(this.form.uniones, union) ? "Repetida" : "");
        },
    },
    template: `
        <ui-panel title="Secciones y centros de costo" :count="form.uniones.length">
            <template v-if="editable" #actions><ui-button size="sm" icon="add" @click="agregar">Agregar unión</ui-button></template>
            <ui-table caption="Secciones y centros de costo" :columns="COLUMNAS" :rows="form.uniones" empty="Todavía no hay uniones." :removable="editable" remove-text="Quitar la unión" @remove="quitar">
                <template #cell-seccion="{ row }">
                    <campo-opcion v-if="editable" v-model="row.seccion" :lista="opciones.secciones" required aria-label="Sección presupuestal" :error="errorDe(row, 'seccion')" />
                    <template v-else>{{ textoEscogido(opciones.secciones, row.seccion) }}</template>
                </template>
                <template #cell-centro="{ row }">
                    <campo-opcion v-if="editable" v-model="row.centro" :lista="opciones.centros" required aria-label="Centro de costo" :error="errorDe(row, 'centro')" />
                    <template v-else>{{ textoEscogido(opciones.centros, row.centro) }}</template>
                </template>
            </ui-table>
            <ui-alert v-if="errores.uniones" tone="danger">{{ errores.uniones }}</ui-alert>
        </ui-panel>`,
};
