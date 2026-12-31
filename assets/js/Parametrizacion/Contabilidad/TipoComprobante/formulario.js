/** El código, el nombre, la categoría y el movimiento del tipo de comprobante. */
import { CampoOpcion, textoEscogido } from "../../Nomina/comun/opciones.js";
import { propsFormulario } from "../../Nomina/comun/pantallas.js";

const MOVIMIENTOS = [{ value: "1", label: "Entrada" }, { value: "2", label: "Salida" }];
const SIN_DEFINIR = { value: "0", label: "Sin definir" };

export const FormularioTipo = {
    components: { CampoOpcion },
    props: propsFormulario,
    computed: {
        /** "Sin definir" solo lo conserva quien ya estaba así. */
        movimientos() {
            return this.registro?.movimiento === SIN_DEFINIR.value ? [SIN_DEFINIR, ...MOVIMIENTOS] : MOVIMIENTOS;
        },
        leidos() {
            const { nombre, categoria, movimiento } = this.form;
            return [
                { label: "Nombre", value: nombre, wide: true },
                { label: "Categoría", value: textoEscogido(this.opciones.categorias, categoria) },
                { label: "Movimiento", value: this.movimientos.find(({ value }) => value === movimiento)?.label ?? movimiento },
            ];
        },
    },
    template: `
        <ui-panel title="El tipo de comprobante">
            <ui-form-grid v-if="editable" :columns="2">
                <ui-input v-if="!registro" v-model="form.codigo" label="Código" required inputmode="numeric" maxlength="4" autocomplete="off" hint="No se puede cambiar después." :error="errores.codigo" />
                <ui-input v-model="form.nombre" label="Nombre" required :maxlength="registro ? 300 : 290" autocomplete="off" :error="errores.nombre" />
                <campo-opcion v-model="form.categoria" :lista="opciones.categorias" label="Categoría" required :error="errores.categoria" />
                <ui-segmented v-model="form.movimiento" label="Movimiento" required :options="movimientos" hint="Lo usa el informe de disponibilidad de almacén." :error="errores.movimiento" />
            </ui-form-grid>
            <ui-details v-else :items="leidos" />
        </ui-panel>`,
};
