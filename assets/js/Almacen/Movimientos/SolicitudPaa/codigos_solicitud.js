/** <codigos-solicitud :datos :faltantes>: the codes of the request: which ones of the entry it certifies, or the ones the entry will have. */
import { CodigosPaa } from "../PlanAdquisiciones/codigos_paa.js";
import { errorDe } from "../PlanAdquisiciones/paa.js";
import { CERTIFICADO, api } from "./solicitud.js";

export const COLUMNAS_CODIGOS = [
    { key: "code", label: "Código", align: "center", fit: true },
    { key: "name", label: "Nombre", format: (nombre) => nombre || "No existe en el catálogo" },
];

export const CodigosSolicitud = {
    components: { CodigosPaa },
    props: {
        /** The `datos` of useSolicitud(), with an entry chosen. */
        datos: { type: Object, required: true },
        faltantes: { type: Object, default: () => ({}) },
    },
    data: () => ({ api, CERTIFICADO, COLUMNAS_CODIGOS }),
    methods: { errorDe },
    template: `
        <ui-panel v-if="datos.tipo === CERTIFICADO" title="Códigos UNSPSC que se certifican" :description="'Marcados: ' + datos.certificar.length + ' de ' + datos.paa.codes.length">
            <ui-alert v-if="errorDe(faltantes, 'certificar')" tone="danger">{{ errorDe(faltantes, 'certificar') }}</ui-alert>
            <ui-table :columns="COLUMNAS_CODIGOS" :rows="datos.paa.codes" row-key="code" selectable :selected="datos.certificar" @select="datos.certificar = $event" />
        </ui-panel>
        <codigos-paa v-else :codigos="datos.form.codes" :api="api" editable :error="errorDe(faltantes, 'codes')" />`,
};
