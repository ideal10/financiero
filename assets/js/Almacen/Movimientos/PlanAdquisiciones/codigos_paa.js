/** <codigos-paa :codigos :api editable :error>: the UNSPSC codes of an entry; while it is editable, a window adds them and each row can be taken out. */
import { VentanaCodigos } from "./ventana_codigos.js";

const COLUMNAS = [
    { key: "code", label: "Código", align: "center", fit: true },
    { key: "name", label: "Nombre", format: (nombre) => nombre || "No existe en el catálogo" },
];

export const CodigosPaa = {
    components: { VentanaCodigos },
    props: {
        /** [{code, name}]; they are added and taken out here. */
        codigos: { type: Array, required: true },
        /** What server() gives, with the route "productos". Only to edit. */
        api: { type: Object, default: null },
        editable: { type: Boolean, default: false },
        error: { type: String, default: "" },
    },
    data: () => ({ COLUMNAS, isAbierta: false }),
    methods: {
        quitar({ code }) {
            this.codigos.splice(this.codigos.findIndex((codigo) => codigo.code === code), 1);
        },
    },
    template: `
        <ui-panel title="Códigos UNSPSC" :count="codigos.length">
            <template v-if="editable" #actions><ui-button size="sm" icon="add" label="Agregar códigos" @click="isAbierta = true" /></template>
            <ui-alert v-if="error" tone="danger">{{ error }}</ui-alert>
            <ui-table :columns="COLUMNAS" :rows="codigos" row-key="code" :removable="editable" remove-text="Quitar el código" :empty="editable ? 'Todavía no hay códigos: agregue por lo menos uno.' : 'No tiene códigos registrados.'" @remove="quitar" />
        </ui-panel>
        <ventana-codigos v-if="editable" v-model="isAbierta" :codigos="codigos" :api="api" />`,
};
