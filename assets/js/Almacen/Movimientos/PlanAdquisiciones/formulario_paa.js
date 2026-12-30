/** <formulario-paa :form :catalogos :faltantes>: the data of an entry, which Crear, Ver and the modification requests fill in. The slot goes before the dates. */
import { elegirFuturas, errorDe } from "./paa.js";

export const FormularioPaa = {
    props: {
        /** formularioVacio() of paa.js; the fields write in it. */
        form: { type: Object, required: true },
        /** catalogosDesdeServidor() of paa.js. */
        catalogos: { type: Object, required: true },
        /** faltantesDe() of paa.js, once saving was tried. */
        faltantes: { type: Object, default: () => ({}) },
    },
    data: () => ({ FUTURAS: [{ value: "No", label: "No" }, { value: "Si", label: "Sí" }] }),
    methods: {
        elegirFuturas,
        error(campo) {
            return errorDe(this.faltantes, campo);
        },
    },
    template: `
        <ui-panel title="Datos generales">
            <ui-form-grid :columns="2">
                <slot />
                <ui-date-input v-model="form.registered_on" label="Fecha de creación" required :error="error('registered_on')" />
                <ui-date-input v-model="form.start_date" label="Fecha estimada de inicio" required :error="error('start_date')" />
                <ui-input v-model="form.months" label="Duración en meses" type="number" min="0" max="9999" step="1" required :error="error('months')" />
                <ui-input v-model="form.days" label="Duración en días" type="number" min="0" max="9999" step="1" />
                <ui-select v-model="form.method" class="ui-span-full" label="Modalidad de selección" placeholder="Seleccione" required :options="catalogos.modalidades" :error="error('method')" />
                <ui-select v-model="form.source" class="ui-span-full" label="Fuente de los recursos" placeholder="Seleccione" required :options="catalogos.fuentes" :error="error('source')" />
                <ui-textarea v-model="form.description" class="ui-span-full" label="Descripción" required rows="3" :max="800" maxlength="800" :error="error('description')" />
            </ui-form-grid>
        </ui-panel>
        <ui-panel title="Valores y vigencias futuras">
            <ui-form-grid :columns="2">
                <ui-money-input v-model="form.total" label="Valor total estimado" required :error="error('total')" />
                <ui-money-input v-model="form.current_year" label="Valor en la vigencia" required :error="error('current_year')" />
                <ui-segmented label="¿Requiere vigencias futuras?" required :model-value="form.future_years" :options="FUTURAS" @update:model-value="elegirFuturas(form, $event)" />
                <ui-select v-if="form.future_years === 'Si'" v-model="form.future_status" label="Estado de las vigencias futuras" placeholder="Seleccione" required :options="catalogos.estados" :error="error('future_status')" />
            </ui-form-grid>
        </ui-panel>
        <ui-panel title="Responsable">
            <ui-form-grid :columns="2">
                <ui-input v-model="form.responsible_name" label="Nombre" required maxlength="255" :error="error('responsible_name')" />
                <ui-input v-model="form.responsible_position" label="Cargo" maxlength="255" />
            </ui-form-grid>
        </ui-panel>`,
};
