/** <certificado-paa :formulario>: the certificate of the procurement plan of a contract; <datos-paa :formulario>: what it says. */
import { matchesWords } from "../../../../stylebook/index.js";
import { urlDeSolicitudPaa } from "../solicitud.js";
import { avisoPaa, enGrupo, estaAgotado, gruposDe, leerCertificadosPaa } from "./certificados.js";

const COLUMNAS = [
    { key: "number", label: "Certificado", secondary: "fecha", align: "center", fit: true },
    { key: "plan_code", label: "Código del plan", align: "center", fit: true },
    { key: "purpose", label: "Objeto", secondary: "nota" },
    { key: "in_charge", label: "Responsable" },
    { key: "value", label: "Certificado por", format: "money" },
    { key: "available", label: "Por solicitar", format: "money" },
];

export const CertificadoPaa = {
    props: { formulario: { type: Object, required: true } },
    data() {
        // An old request has only the code of the plan: its certificate may be in any group.
        return { grupo: this.formulario.codigoPaaAnterior ? "" : "disponible", texto: "", certificados: [], COLUMNAS, urlDeSolicitudPaa };
    },
    computed: {
        encontrados() {
            return this.certificados.filter((fila) => matchesWords([fila.number, fila.plan_code, fila.purpose, fila.method, fila.in_charge].join(" "), this.texto));
        },
        grupos() {
            return gruposDe(this.encontrados);
        },
    },
    methods: {
        estaAgotado,
        tono: (certificado) => (certificado.similar.length ? "warning" : ""),
        async buscar(texto) {
            this.texto = texto;
            // Without a text is also how it opens: another request may have used one since.
            if (texto === "" || !this.certificados.length) {
                this.certificados = await leerCertificadosPaa(this.formulario) ?? [];
            }
            return enGrupo(this.encontrados, this.grupo);
        },
    },
    template: `
        <ui-lookup class="ui-span-2" label="Certificado PAA" required :title="'Elegir el certificado PAA · vigentes de ' + formulario.vigencia" :placeholder="'Clic para elegir uno de los vigentes de ' + formulario.vigencia" code-key="number" name-key="purpose"
            row-key="id" :columns="COLUMNAS" :model-value="formulario.paa" :search="buscar" :row-disabled="estaAgotado" :row-tone="tono"
            search-placeholder="Número, código del plan, objeto, modalidad o responsable" @update:model-value="formulario.elegirPaa($event)">
            <template #filters="{ search }">
                <ui-segmented v-model="grupo" class="ui-span-full" :options="grupos" aria-label="Qué certificados ver" @update:model-value="$nextTick(search)" />
                <ui-alert class="ui-span-full" tone="warning" hint>Si no aparece, pídalo en <a class="ui-link" :href="urlDeSolicitudPaa" target="_blank" rel="noopener">Almacén › Solicitudes</a>. «Parece ya solicitado» son los que otra solicitud, sin certificado amarrado, ya pidió por el mismo valor.</ui-alert>
            </template>
        </ui-lookup>`,
};

export const DatosPaa = {
    props: { formulario: { type: Object, required: true } },
    computed: {
        datos() {
            const { paa } = this.formulario;
            return [
                { label: "Fecha del certificado", value: paa.date, format: "date" },
                { label: "Código del plan", value: paa.plan_code },
                { label: "Certificado por", value: paa.value, format: "money" },
                { label: "Por solicitar", value: paa.available, format: "money", accent: true },
            ];
        },
    },
    methods: { avisoPaa },
    template: `
        <ui-details v-if="formulario.paa" class="ui-span-full" :items="datos" />
        <ui-alert v-else-if="formulario.codigoPaaAnterior" class="ui-span-full" tone="danger">Esta solicitud solo tiene el código del plan: {{ formulario.codigoPaaAnterior }}. Para guardarla, escoja su certificado.</ui-alert>
        <ui-alert v-if="formulario.paa?.similar.length" class="ui-span-full" tone="warning">{{ avisoPaa(formulario.paa) }}</ui-alert>`,
};
