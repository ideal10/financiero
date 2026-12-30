/** Step 1: what supports the request and which budget it comes from. */
import { confirm } from "../../../../stylebook/index.js";
import { ACTO, CONTRATO, TIPOS_CONTRATO, TIPOS_PRESUPUESTO, admiteCertificados, conCodigo, conTipoGasto } from "../solicitud.js";
import { CertificadoPaa, DatosPaa } from "./certificado_paa.js";
import { CertificadosProyecto } from "./certificados_proyecto.js";
import { FechaSolicitud } from "./fecha_solicitud.js";

const SOPORTES = [
    { value: CONTRATO, label: "Contrato", description: "Necesita el certificado PAA; si es de inversión, se recomienda el de proyecto" },
    { value: ACTO, label: "Acto administrativo", description: "No exige esos certificados" },
];

export const PasoSoporte = {
    components: { CertificadoPaa, DatosPaa, CertificadosProyecto, FechaSolicitud },
    props: { formulario: { type: Object, required: true } },
    data: () => ({ SOPORTES, TIPOS_CONTRATO, TIPOS_PRESUPUESTO }),
    computed: {
        datos() {
            return this.formulario.datos;
        },
        tiposGasto() {
            return conCodigo(this.formulario.tiposGasto);
        },
    },
    methods: {
        admiteCertificados,
        conTipoGasto,
        /** If it is not confirmed, the list goes back by itself to the type of the form. */
        async cambiarPresupuesto(tipo) {
            if (!this.formulario.lineas.length || await confirm({ title: "¿Cambiar el tipo de presupuesto?", message: "Se quitan los rubros y los certificados agregados.", tone: "danger", confirmText: "Cambiar el tipo" })) {
                this.formulario.cambiarPresupuesto(tipo);
            }
        },
    },
    template: `
        <ui-panel title="¿Con qué se soporta?">
            <ui-option-cards v-model="datos.document_type" :options="SOPORTES" aria-label="Con qué se soporta" />
            <ui-form-grid>
                <template v-if="formulario.esContrato">
                    <certificado-paa :formulario="formulario" />
                    <ui-select v-model="datos.contract_type" label="Tipo de contrato" required placeholder="Seleccione" :options="TIPOS_CONTRATO" />
                    <datos-paa :formulario="formulario" />
                </template>
                <template v-else>
                    <ui-input v-model="datos.act_number" label="Número del acto" required inputmode="numeric" />
                    <ui-date-input v-model="datos.act_date" label="Fecha del acto" required />
                </template>
            </ui-form-grid>
        </ui-panel>
        <ui-panel title="¿De qué presupuesto sale?">
            <ui-form-grid>
                <fecha-solicitud :formulario="formulario" />
                <ui-select label="Tipo de presupuesto" required placeholder="Seleccione" :model-value="datos.budget_type" :options="TIPOS_PRESUPUESTO" @update:model-value="cambiarPresupuesto" />
                <ui-select v-if="conTipoGasto(datos.budget_type)" class="ui-span-full" v-model="datos.expense_type" label="Tipo de gasto" required placeholder="Seleccione" :options="tiposGasto" />
            </ui-form-grid>
        </ui-panel>
        <certificados-proyecto v-if="admiteCertificados(datos.budget_type)" :formulario="formulario" />`,
};
