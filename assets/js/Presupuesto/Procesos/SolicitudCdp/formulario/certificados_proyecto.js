/** <certificados-proyecto :formulario>: the project certificates the request comes from. */
import { confirm, formatDate } from "../../../../stylebook/index.js";
import { urlDeCertificadoProyecto } from "../solicitud.js";
import { avisoProyecto } from "./certificados.js";
import { VentanaCertificados } from "./ventana_certificados.js";

const COLUMNAS = [
    { key: "number", label: "Certificado", align: "center", fit: true },
    { key: "purpose", label: "Objeto" },
    { key: "available", label: "Por solicitar", format: "money" },
    { key: "pedido", label: "En esta solicitud", format: "money" },
];

export const CertificadosProyecto = {
    components: { VentanaCertificados },
    props: { formulario: { type: Object, required: true } },
    data: () => ({ isAbierta: false, COLUMNAS }),
    computed: {
        filas() {
            return this.formulario.certificados.map((certificado) => ({ ...certificado, pedido: this.formulario.totalDe(certificado), aviso: this.aviso(certificado) }));
        },
        titulo() {
            return this.formulario.esContrato ? "¿De qué certificados de proyecto sale?" : "¿Sale de un certificado de proyecto?";
        },
        texto() {
            return `${this.formulario.esContrato ? "Lo recomendado en un contrato de inversión es que salga de ellos. " : ""}Puede agregar uno o varios. Cada uno trae sus rubros de inversión con lo que le falta por solicitar, el área y el objeto.`;
        },
    },
    methods: {
        formatDate,
        urlDeCertificadoProyecto,
        aviso(certificado) {
            return this.formulario.lineasDe(certificado).length ? avisoProyecto(certificado) : "Ninguno de sus rubros está en la solicitud: no quedará amarrado a ella.";
        },
        async quitar(certificado) {
            const conRubros = this.formulario.lineasDe(certificado).length > 0;
            if (!conRubros || await confirm({ title: `¿Quitar el certificado ${certificado.number}?`, message: "Se quitan también sus rubros.", tone: "danger", confirmText: "Quitar el certificado" })) {
                this.formulario.quitarCertificado(certificado);
            }
        },
    },
    template: `
        <ui-panel :title="titulo" :count="filas.length || null" :description="texto">
            <button type="button" class="ui-lookup" aria-haspopup="dialog" @click="isAbierta = true">
                <span class="ui-lookup__label">{{ filas.length ? 'Agregar más certificados (opcional)' : 'Certificados de proyecto' }}</span>
                <span class="ui-lookup__empty">Clic para elegir uno o varios de los vigentes de {{ formulario.vigencia }}</span>
            </button>
            <ui-table v-if="filas.length" removable remove-text="Quitar el certificado y sus rubros" :columns="COLUMNAS" :rows="filas" @remove="quitar">
                <template #cell-number="{ row }"><a class="ui-link" :href="urlDeCertificadoProyecto(row)" target="_blank" rel="noopener" title="Abrir el certificado en otra pestaña">{{ row.number }}</a><span class="ui-secondary">{{ formatDate(row.date) }}</span></template>
                <template #cell-purpose="{ row }">{{ row.purpose }}<ui-badge v-if="row.aviso" tone="warning" :label="row.aviso" /></template>
            </ui-table>
            <ventana-certificados v-model="isAbierta" :formulario="formulario" />
        </ui-panel>`,
};
