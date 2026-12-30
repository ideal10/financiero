/** El formulario de Crear, Editar y Ver de Periodos. */
import { BotonNorma } from "../comun/norma.js";
import { propsFormulario } from "../comun/pantallas.js";

export const FormularioPeriodo = {
    components: { BotonNorma },
    props: propsFormulario,
    template: `
        <ui-panel title="El periodo">
            <template #actions><boton-norma :norma="opciones.normas?.periodo_pago" /></template>
            <ui-form-grid v-if="editable">
                <ui-input v-model="form.nombre" class="ui-span-2" label="Nombre" required maxlength="30" autocomplete="off" placeholder="Ej. Quincenal" :error="errores.nombre" />
                <ui-input v-model="form.dias" label="Días" type="number" min="1" max="30" step="1" required hint="De 1 a 30" :error="errores.dias" />
            </ui-form-grid>
            <ui-details v-else :items="[{ label: 'Nombre', value: form.nombre }, { label: 'Días', value: form.dias }]" />
        </ui-panel>`,
};
