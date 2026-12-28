/**
 * What is asked when the certificate of the procurement plan does not cover
 * the request: the notice, and the acceptance that saving needs, which the
 * server leaves in the audit log.
 */
import { formatMoney } from "../../../../stylebook/index.js";
import { urlDeSolicitudPaa } from "../solicitud.js";

const textoDe = ({ paa, faltantePaa, total }) => `El plan de adquisiciones está por menor valor: al certificado PAA ${paa.number} le quedan ${formatMoney(paa.available)} y se piden ${formatMoney(total)}. Faltan ${formatMoney(faltantePaa)}.`;

export const AvisoMenorValor = {
    props: { formulario: { type: Object, required: true } },
    data: () => ({ urlDeSolicitudPaa }),
    computed: {
        texto() {
            return textoDe(this.formulario);
        },
    },
    template: `
        <ui-alert v-if="formulario.faltantePaa > 0" tone="warning">{{ texto }} Lo recomendado es <a class="ui-link" :href="urlDeSolicitudPaa" target="_blank" rel="noopener">modificar primero el plan</a> y pedir un certificado por el valor completo. Si continúa, al guardar debe aceptarlo y queda en la auditoría.</ui-alert>`,
};

export const VentanaMenorValor = {
    props: { modelValue: { type: Boolean, required: true }, formulario: { type: Object, required: true } },
    emits: ["update:modelValue", "aceptar"],
    data: () => ({ isAceptado: false }),
    computed: {
        texto() {
            return this.formulario.faltantePaa > 0 ? textoDe(this.formulario) : "";
        },
    },
    watch: {
        modelValue() {
            this.isAceptado = false;
        },
    },
    methods: {
        aceptar() {
            this.$emit("update:modelValue", false);
            this.$emit("aceptar");
        },
    },
    template: `
        <ui-modal :model-value="modelValue" title="¿Continuar por menor valor?" @update:model-value="$emit('update:modelValue', $event)">
            <p>{{ texto }}</p>
            <ui-checkbox v-model="isAceptado" label="Acepto continuar por menor valor. Quedará en la auditoría con mi usuario." />
            <template #footer>
                <ui-button label="Volver" @click="$emit('update:modelValue', false)" />
                <ui-button variant="primary" icon="save" label="Continuar y guardar" :disabled="!isAceptado" @click="aceptar" />
            </template>
        </ui-modal>`,
};
