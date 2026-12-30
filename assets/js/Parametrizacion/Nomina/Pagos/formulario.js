/** Sobre qué cotiza el pago y qué provisiona; al lado, sus conceptos contables. */
import { BotonNorma } from "../comun/norma.js";
import { CampoOpcion, opcionesDe, textoEscogido } from "../comun/opciones.js";
import { propsFormulario } from "../comun/pantallas.js";
import { APORTES, CONCEPTOS, paga } from "./pago.js";

export const FormularioPago = {
    components: { BotonNorma },
    props: propsFormulario,
    data: () => ({ APORTES }),
    computed: {
        /** Las activas y las ya escogidas, sin la que está abierta. */
        variables() {
            return opcionesDe(this.opciones.variables, this.form.provisiones).filter(({ value }) => value !== this.registro?.codigo);
        },
        leidos() {
            return [
                ...Object.entries(APORTES).map(([campo, nombre]) => ({ label: paga(nombre), value: this.form[campo] ? "Sí" : "No" })),
                { label: "Provisiona", value: this.form.provisiona ? this.provisiones || "Sí" : "No", wide: true },
            ];
        },
        provisiones() {
            return this.form.provisiones.map((codigo) => textoEscogido(this.opciones.variables, codigo)).join(", ");
        },
    },
    methods: { paga },
    template: `
        <ui-panel title="El pago">
            <template #actions>
                <boton-norma etiqueta="Norma de salud y pensión" :norma="opciones.normas?.base_cotizacion" />
                <boton-norma etiqueta="Norma de ARL" :norma="opciones.normas?.arl" />
                <boton-norma etiqueta="Norma de parafiscales" :norma="opciones.normas?.parafiscales" />
            </template>
            <ui-details v-if="!editable" :items="leidos" />
            <ui-form-grid v-else :columns="2">
                <ui-input v-model="form.nombre" class="ui-span-full" label="Nombre" required maxlength="200" autocomplete="off" :error="errores.nombre" />
                <ui-switch v-for="(nombre, campo) in APORTES" :key="campo" v-model="form[campo]" :label="paga(nombre)" />
                <ui-switch v-model="form.provisiona" class="ui-span-full" label="Provisiona" />
                <!-- En orden, como las devuelve el servidor: agregar y quitar la misma no cuenta como cambio. -->
                <ui-combobox v-if="form.provisiona" multiple class="ui-span-full" label="Variables que provisiona" placeholder="Ninguna" :max-tags="99" :options="variables" :error="errores.provisiones" :model-value="form.provisiones" @update:model-value="form.provisiones = [...$event].sort()" />
            </ui-form-grid>
        </ui-panel>`,
};

export const ConceptosPago = {
    components: { CampoOpcion },
    props: propsFormulario,
    data: () => ({ CONCEPTOS }),
    computed: {
        leidos() {
            return Object.entries(CONCEPTOS).map(([campo, nombre]) => ({ label: nombre, value: textoEscogido(this.opciones.conceptos?.[campo], this.form[campo]), wide: true }));
        },
    },
    template: `
        <ui-panel title="Conceptos contables">
            <ui-form-grid v-if="editable" :columns="1">
                <campo-opcion v-for="(nombre, campo) in CONCEPTOS" :key="campo" v-model="form[campo]" :lista="opciones.conceptos?.[campo]" :label="nombre" :error="errores[campo]" />
            </ui-form-grid>
            <ui-details v-else :items="leidos" />
        </ui-panel>`,
};
