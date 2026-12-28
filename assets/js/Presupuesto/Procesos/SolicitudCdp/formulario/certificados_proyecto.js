/** <certificados-proyecto :formulario>: the project certificates the request comes from. */
import { confirm } from "../../../../stylebook/index.js";
import { urlDeCertificadoProyecto } from "../solicitud.js";
import { avisoProyecto } from "./certificados.js";
import { VentanaCertificados } from "./ventana_certificados.js";

const COLUMNAS = [
    { key: "number", label: "Certificado", fit: true },
    { key: "date", label: "Fecha", format: "date", fit: true },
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
            return `${this.formulario.esContrato ? "Lo recomendado en un contrato de inversión es que salga de ellos. " : ""}Puede agregar uno o varios. Cada uno trae sus rubros con lo que le falta por solicitar, el área y el objeto.`;
        },
    },
    methods: {
        urlDeCertificadoProyecto,
        aviso(certificado) {
            return this.formulario.lineasDe(certificado).length ? avisoProyecto(certificado) : "Ninguno de sus rubros está en la solicitud: no quedará amarrado a ella.";
        },
        async quitar(certificado) {
            const conRubros = this.formulario.lineasDe(certificado).length > 0;
            if (!conRubros || await confirm({ title: `¿Quitar el certificado ${certificado.number}?`, message: "Se quitan también sus rubros.", tone: "danger", confirmText: "Quitar" })) {
                this.formulario.quitarCertificado(certificado);
            }
        },
    },
    template: `
        <ui-panel :title="titulo" :count="filas.length || null" :description="texto">
            <template #actions><ui-button icon="add" label="Agregar certificados" @click="isAbierta = true" /></template>
            <ui-table v-if="filas.length" removable remove-text="Quitar el certificado y sus rubros" :columns="COLUMNAS" :rows="filas" @remove="quitar">
                <template #cell-number="{ row }"><a class="ui-link" :href="urlDeCertificadoProyecto(row)" target="_blank" rel="noopener" title="Abrir el certificado en otra pestaña">{{ row.number }}</a></template>
                <template #cell-purpose="{ row }">{{ row.purpose }}<ui-badge v-if="row.aviso" tone="warning" :label="row.aviso" /></template>
            </ui-table>
            <ventana-certificados v-model="isAbierta" :formulario="formulario" />
        </ui-panel>`,
};
