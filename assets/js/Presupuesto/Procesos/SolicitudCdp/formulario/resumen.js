/**
 * <resumen-solicitud :formulario>: the whole request, to read. It is the last
 * step and what Ver shows when nothing can change. The number, the value and
 * the expiry are not here: they are always in sight, in the card of the
 * document or at the foot of the steps.
 */
import { formatDate, formatMoney } from "../../../../stylebook/index.js";
import { TIPOS_CONTRATO, TIPOS_PRESUPUESTO, nombreDe, urlDeCertificadoPaa, urlDeCertificadoProyecto } from "../solicitud.js";
import { paraContratar } from "./requisitos.js";
import { TablaRubros } from "./tabla_rubros.js";

export const ResumenSolicitud = {
    components: { TablaRubros },
    props: { formulario: { type: Object, required: true } },
    computed: {
        datos() {
            const { datos, esContrato, nombreGasto, sector } = this.formulario;
            return [
                { label: "Fecha", value: datos.request_date, format: "date" },
                { label: "Tipo de presupuesto", value: nombreDe(TIPOS_PRESUPUESTO, datos.budget_type) },
                ...(nombreGasto ? [{ label: "Tipo de gasto", value: nombreGasto }] : []),
                ...(sector ? [{ label: "Sector", value: sector }] : []),
                esContrato
                    ? { label: "Tipo de contrato", value: nombreDe(TIPOS_CONTRATO, datos.contract_type) || "Sin registrar" }
                    : { label: "Acto administrativo", value: `${datos.act_number || "—"} del ${formatDate(datos.act_date)}` },
                { label: "Área solicitante", value: this.formulario.nombreArea, wide: true },
                { label: "Certificado PAA", value: this.formulario.codigoPaaAnterior || (esContrato ? "" : "No aplica"), key: esContrato && this.formulario.paa ? "paa" : "", wide: true },
                { label: "Objeto", value: datos.purpose, wide: true },
                ...(this.formulario.certificados.length ? [{ label: "Certificados de proyecto", key: "certificados", wide: true }] : []),
                ...(this.formulario.hayFuturas ? [{ label: "Vigencias futuras, aparte del valor", value: this.formulario.totalFuturas, format: "money" }] : []),
            ];
        },
        /** The ones with a CDP older than the certificates do not say which they came from: there is nothing to check. */
        muestraRequisitos() {
            const { guardada, esContrato } = this.formulario;
            return esContrato && guardada?.status !== "N" && !(guardada?.cdp && !guardada.procurementCertificate);
        },
        requisitos() {
            return paraContratar(this.formulario).map(({ label, value, isReady }) => ({ label, value, tone: isReady ? "success" : "warning", wide: true }));
        },
        isListo() {
            return paraContratar(this.formulario).every(({ isReady }) => isReady);
        },
    },
    methods: { formatDate, formatMoney, urlDeCertificadoPaa, urlDeCertificadoProyecto },
    template: `
        <ui-details :items="datos">
            <template #paa><a class="ui-link" :href="urlDeCertificadoPaa(formulario.paa)" target="_blank" rel="noopener" title="Abrir el certificado PAA en otra pestaña">{{ formulario.paa.number }} del {{ formatDate(formulario.paa.date) }}</a> · Código {{ formulario.paa.plan_code }} - {{ formulario.paa.purpose }}{{ formulario.paa.method ? ' · ' + formulario.paa.method : '' }}</template>
            <template #certificados><div v-for="certificado in formulario.certificados" :key="certificado.id"><a class="ui-link" :href="urlDeCertificadoProyecto(certificado)" target="_blank" rel="noopener" title="Abrir el certificado en otra pestaña">Certificado {{ certificado.number }}</a> del {{ formatDate(certificado.date) }} · {{ formatMoney(formulario.totalDe(certificado)) }}</div></template>
        </ui-details>
        <ui-panel v-if="muestraRequisitos" plain title="Requisitos para contratar">
            <template #actions><ui-badge :tone="isListo ? 'success' : 'warning'" :label="isListo ? 'Listo para contratar' : 'Aún no'" /></template>
            <ui-details :items="requisitos" />
        </ui-panel>
        <ui-panel plain title="Rubros" :count="formulario.lineas.length"><tabla-rubros :formulario="formulario" /></ui-panel>`,
};
