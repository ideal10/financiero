/** Step 2: how much and from which budget lines. */
import { estaIncompleta } from "./linea.js";
import { AvisosPorAceptar } from "./por_aceptar.js";
import { TablaRubros } from "./tabla_rubros.js";
import { VentanaRubro } from "./ventana_rubro.js";
import { VigenciasFuturas } from "./vigencias_futuras.js";

export const PasoRubros = {
    components: { AvisosPorAceptar, TablaRubros, VentanaRubro, VigenciasFuturas },
    props: { formulario: { type: Object, required: true } },
    data: () => ({ isAbierta: false, indice: -1 }),
    computed: {
        incompletos() {
            return this.formulario.lineas.filter(estaIncompleta).length;
        },
    },
    methods: {
        abrir(indice) {
            this.indice = indice;
            this.isAbierta = true;
        },
    },
    template: `
        <avisos-por-aceptar :formulario="formulario" />
        <ui-alert v-if="incompletos" tone="danger">{{ incompletos === 1 ? 'A un rubro le falta' : 'A ' + incompletos + ' rubros les falta' }} la cuenta CCPET: ábralo con doble clic para completarlo.</ui-alert>
        <ui-panel title="¿Cuánto necesita y de qué rubros?" :count="formulario.lineas.length">
            <template #actions>
                <ui-badge v-if="formulario.sector" title="Lo toma del rubro de inversión" :label="'Sector ' + formulario.sector" />
                <ui-button icon="add" label="Agregar rubro" :disabled="!formulario.datos.budget_type" @click="abrir(-1)" />
            </template>
            <tabla-rubros editable :formulario="formulario" @abrir="abrir" />
        </ui-panel>
        <vigencias-futuras editable :formulario="formulario" />
        <ventana-rubro v-model="isAbierta" v-model:indice="indice" :formulario="formulario" />`,
};
