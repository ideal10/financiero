/**
 * What goes against the recommended process but can go on if the user accepts
 * it: the notices of the steps and the window that saving opens. The server
 * asks for the same and leaves it in the audit log (RequisitosContrato).
 */
import { formatMoney, sumOf } from "../../../../stylebook/index.js";
import { urlDeSolicitudPaa, urlDeSolicitudProyecto } from "../solicitud.js";

/** The certificate of the procurement plan does not cover the request. */
const menorValor = ({ paa, faltantePaa, total }) => ({
    clave: "menor-valor",
    titulo: "¿Continuar por menor valor?",
    texto: `El plan de adquisiciones está por menor valor: al certificado PAA ${paa.number} le quedan ${formatMoney(paa.available)} y se piden ${formatMoney(total)}. Faltan ${formatMoney(faltantePaa)}.`,
    url: urlDeSolicitudPaa,
    enlace: "modificar primero el plan",
    recomendacion: "y pedir un certificado por el valor completo. Si continúa, al guardar debe aceptarlo y queda en la auditoría.",
    casilla: "Acepto continuar por menor valor. Quedará en la auditoría con mi usuario.",
});

/** A contract has investment lines that come from no project certificate. */
const sinCertificado = ({ lineasSinCertificado: lineas }) => ({
    clave: "sin-certificado",
    titulo: "¿Continuar sin certificado de proyecto?",
    texto: `${lineas.length === 1 ? "Un rubro de inversión no sale" : `${lineas.length} rubros de inversión no salen`} de un certificado del banco de proyectos: ${formatMoney(sumOf(lineas))} sin certificar.`,
    url: urlDeSolicitudProyecto,
    enlace: "solicitar primero el certificado",
    recomendacion: "a Planeación y, cuando lo expida, agregarlo en el paso Soporte. Si continúa sin él, al guardar debe aceptarlo y queda en la auditoría.",
    casilla: "Acepto continuar sin el certificado de proyecto. Quedará en la auditoría con mi usuario.",
});

export const porAceptar = (formulario) => [
    ...(formulario.faltantePaa > 0 ? [menorValor(formulario)] : []),
    ...(formulario.faltaCertificar ? [sinCertificado(formulario)] : []),
];

export const AvisosPorAceptar = {
    props: { formulario: { type: Object, required: true } },
    computed: {
        avisos() {
            return porAceptar(this.formulario);
        },
    },
    template: `
        <ui-alert v-for="aviso in avisos" :key="aviso.clave" tone="warning">{{ aviso.texto }} Lo recomendado es <a class="ui-link" :href="aviso.url" target="_blank" rel="noopener">{{ aviso.enlace }}</a> {{ aviso.recomendacion }}</ui-alert>`,
};

/** Each one is accepted apart, all in the same window. */
export const VentanaPorAceptar = {
    props: { modelValue: { type: Boolean, required: true }, formulario: { type: Object, required: true } },
    emits: ["update:modelValue", "aceptar"],
    data: () => ({ aceptados: {} }),
    computed: {
        decisiones() {
            return porAceptar(this.formulario);
        },
        titulo() {
            return this.decisiones.length === 1 ? this.decisiones[0].titulo : "¿Continuar sin lo recomendado?";
        },
        isAceptado() {
            return this.decisiones.every(({ clave }) => this.aceptados[clave]);
        },
    },
    watch: {
        modelValue() {
            this.aceptados = {};
        },
    },
    methods: {
        aceptar() {
            this.$emit("update:modelValue", false);
            this.$emit("aceptar");
        },
    },
    template: `
        <ui-modal :model-value="modelValue" :title="titulo" @update:model-value="$emit('update:modelValue', $event)">
            <template v-for="decision in decisiones" :key="decision.clave">
                <p>{{ decision.texto }}</p>
                <ui-checkbox v-model="aceptados[decision.clave]" :label="decision.casilla" />
            </template>
            <template #footer>
                <ui-button label="Volver" @click="$emit('update:modelValue', false)" />
                <ui-button variant="primary" icon="save" label="Continuar y guardar" :disabled="!isAceptado" @click="aceptar" />
            </template>
        </ui-modal>`,
};
