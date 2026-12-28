/**
 * <resumen-solicitud :formulario>: the whole request, to read, each part in
 * its card. It is the last step and what Ver shows when the lines cannot
 * change. The value goes first and in large, with where it comes from.
 */
import { formatDate } from "../../../../stylebook/index.js";
import { TIPOS_CONTRATO, TIPOS_PRESUPUESTO, nombreDe, urlDeCertificadoPaa, urlDeCertificadoProyecto } from "../solicitud.js";
import { paraContratar } from "./requisitos.js";
import { TablaRubros } from "./tabla_rubros.js";

export const ResumenSolicitud = {
    components: { TablaRubros },
    props: { formulario: { type: Object, required: true } },
    computed: {
        titulo() {
            return this.formulario.guardada ? "Datos de la solicitud" : "Lo que va a guardar";
        },
        /** Where the value comes from; the future years are not part of it. */
        origen() {
            const { certificados, hayFuturas, totalFuturas, totalDe } = this.formulario;
            return [
                ...certificados.map((certificado) => ({
                    label: `Certificado de proyecto ${certificado.number}`, detail: `Del ${formatDate(certificado.date)}`, value: totalDe(certificado), href: urlDeCertificadoProyecto(certificado),
                })),
                ...(hayFuturas ? [{ label: "Vigencias futuras", detail: "Aparte del valor", value: totalFuturas }] : []),
            ];
        },
        cortos() {
            const { datos, esContrato, guardada, nombreGasto, sector, vence } = this.formulario;
            return [
                { label: "Fecha", value: datos.request_date, format: "date" },
                { label: "Vence", value: vence, format: "date" },
                ...(guardada ? [{ label: "CDP", value: guardada.cdp ? `N.º ${guardada.cdp} de ${guardada.fiscalYear}` : "Sin CDP" }] : []),
                { label: "Tipo de presupuesto", value: nombreDe(TIPOS_PRESUPUESTO, datos.budget_type) },
                ...(nombreGasto ? [{ label: "Tipo de gasto", value: nombreGasto }] : []),
                ...(sector ? [{ label: "Sector", value: sector }] : []),
                esContrato
                    ? { label: "Tipo de contrato", value: nombreDe(TIPOS_CONTRATO, datos.contract_type) || "Sin registrar" }
                    : { label: "Acto administrativo", value: `${datos.act_number || "—"} del ${formatDate(datos.act_date)}` },
            ];
        },
        /** One in each line. Apart from the short ones, so those share the whole width. */
        largos() {
            const { datos, esContrato, nombreArea, codigoPaaAnterior, paa } = this.formulario;
            return [
                { label: "Área solicitante", value: nombreArea, wide: true },
                { label: "Certificado PAA", value: codigoPaaAnterior || (esContrato ? "" : "No aplica"), key: esContrato && paa ? "paa" : "", wide: true },
                { label: "Objeto", value: datos.purpose, wide: true },
            ];
        },
        /** The ones with a CDP older than the certificates do not say which they came from: there is nothing to check. */
        muestraRequisitos() {
            const { guardada, esContrato } = this.formulario;
            return esContrato && guardada?.status !== "N" && !(guardada?.cdp && !guardada.procurementCertificate);
        },
        requisitos() {
            return paraContratar(this.formulario).map(({ label, value, isReady }) => ({ label, detail: value, done: isReady }));
        },
        isListo() {
            return paraContratar(this.formulario).every(({ isReady }) => isReady);
        },
    },
    methods: { formatDate, urlDeCertificadoPaa },
    template: `
        <ui-panel :title="titulo">
            <ui-total label="Valor de la solicitud" :value="formulario.total" :items="origen" />
            <ui-details :items="cortos" />
            <ui-details :items="largos">
                <template #paa><a class="ui-link" :href="urlDeCertificadoPaa(formulario.paa)" target="_blank" rel="noopener" title="Abrir el certificado PAA en otra pestaña">{{ formulario.paa.number }} del {{ formatDate(formulario.paa.date) }}</a> · Código {{ formulario.paa.plan_code }} - {{ formulario.paa.purpose }}{{ formulario.paa.method ? ' · ' + formulario.paa.method : '' }}</template>
            </ui-details>
        </ui-panel>
        <ui-panel v-if="muestraRequisitos" title="Requisitos para contratar">
            <template #actions><ui-badge :tone="isListo ? 'success' : 'warning'" :label="isListo ? 'Listo para contratar' : 'Aún no'" /></template>
            <ui-checklist :items="requisitos" />
        </ui-panel>
        <ui-panel title="Rubros" :count="formulario.lineas.length"><tabla-rubros :formulario="formulario" /></ui-panel>`,
};
