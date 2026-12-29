/** <detalle-radicado v-model="pestana" :form :destinos :retenciones :editable :revisado :empty>: what the user fills in, in three tabs that say how far each one goes. */
import { PestanaCuentas } from "./pestana_cuentas.js";
import { PestanaDestino } from "./pestana_destino.js";
import { PestanaRetenciones } from "./pestana_retenciones.js";
import { CUENTAS, DESTINO, RETENCIONES, isRubroListo } from "./radicado.js";

export const DetalleRadicado = {
    components: { PestanaCuentas, PestanaDestino, PestanaRetenciones },
    props: {
        modelValue: { type: String, required: true },
        /** formularioVacio() of radicado.js; the tabs write in it. */
        form: { type: Object, required: true },
        destinos: { type: Array, required: true },
        retenciones: { type: Array, required: true },
        editable: { type: Boolean, default: false },
        /** Saving was tried: what is missing shows in red. */
        revisado: { type: Boolean, default: false },
        empty: { type: String, default: "" },
    },
    emits: ["update:modelValue"],
    computed: {
        pestanas() {
            const { rubros, retenciones, noAplica } = this.form;
            const porRubro = (key, label) => this.pestana(key, label, rubros.filter(isRubroListo[key]).length, rubros.length);
            return [
                porRubro(DESTINO, "Destino de compra"),
                porRubro(CUENTAS, "Programación contable"),
                this.pestana(RETENCIONES, "Retenciones", noAplica || retenciones.length ? 1 : 0, rubros.length ? 1 : 0),
            ];
        },
    },
    methods: {
        /** Done, it has a check; with part of its lines ready, how many. */
        pestana(key, label, listos, total) {
            if (!this.editable || total === 0) {
                return { key, label };
            }
            const isLista = listos === total;
            return { key, label, error: this.revisado && !isLista, ...(isLista ? { icon: "check" } : {}), ...(!isLista && total > 1 ? { count: `${listos} de ${total}` } : {}) };
        },
        listoEn(pestana) {
            return this.editable && this.revisado ? isRubroListo[pestana] : null;
        },
    },
    template: `
        <ui-tabs label="Partes del radicado" :model-value="modelValue" :tabs="pestanas" @update:model-value="$emit('update:modelValue', $event)">
            <template #panel-destino><pestana-destino :form="form" :destinos="destinos" :editable="editable" :listo="listoEn('destino')" :empty="empty" /></template>
            <template #panel-cuentas><pestana-cuentas :form="form" :editable="editable" :listo="listoEn('cuentas')" :empty="empty" /></template>
            <template #panel-retenciones><pestana-retenciones :form="form" :retenciones="retenciones" :editable="editable" /></template>
        </ui-tabs>`,
};
