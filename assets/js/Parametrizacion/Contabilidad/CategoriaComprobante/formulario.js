/** El nombre de la categoría y, al lado, los tipos de comprobante que la tienen. */
import { propsFormulario } from "../../Nomina/comun/pantallas.js";

export const FormularioCategoria = {
    props: propsFormulario,
    template: `
        <ui-panel title="La categoría">
            <ui-input v-if="editable" v-model="form.nombre" label="Nombre" required maxlength="400" autocomplete="off" :error="errores.nombre" />
            <ui-details v-else :items="[{ label: 'Nombre', value: form.nombre, wide: true }]" />
        </ui-panel>`,
};

export const TiposDeCategoria = {
    props: propsFormulario,
    template: `
        <ui-panel title="Tipos de comprobante" :count="usos.length">
            <ui-list v-if="usos.length" :items="usos.map((tipo) => ({ label: tipo }))" />
            <ui-empty v-else title="Ningún tipo de comprobante la tiene." />
        </ui-panel>`,
};
