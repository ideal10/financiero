/** Contabilidad > Estado de comprobantes > Comparar nómina - contabilidad, for its three sources (docs/es/contabilidad/comparar-nomina-contabilidad.md). */
import { mountScreen, page } from "../../../stylebook/index.js";
import { abrirComprobante } from "../../Reportes/comun/comprobante.js";
import { InformePeriodo, PERIODO, comparacion, leerDireccion, valor } from "./comun/informe.js";

const { columnas, hasStateFilter } = page.screen;

const INFORME = comparacion({
    controlador: "CompararNominaContabilidad",
    nombre: ["documento", "documentos"],
    columnas: [
        { key: "document_label", label: columnas.id, align: "center", fit: true },
        { key: "date", label: "Fecha", format: "date", fit: true },
        { key: "concept", label: "Concepto" },
        valor("payroll_amount", columnas.valor),
        valor("voucher_amount", "Valor contabilidad"),
        valor("difference", "Diferencia"),
    ],
    abrir: ({ voucher_category, voucher_type, voucher_number }) => abrirComprobante(voucher_category, voucher_type, voucher_number),
});

mountScreen({
    components: { InformePeriodo },
    setup: () => ({
        INFORME, hasStateFilter,
        ESTADOS: [{ value: "1", label: "Todos" }, { value: "2", label: "Con diferencias" }],
        filtros: leerDireccion({ ...PERIODO, ...(hasStateFilter ? { estado: "1" } : {}) }),
    }),
    template: `
        <informe-periodo v-bind="INFORME" :filtros="filtros">
            <template #filtros><ui-select v-if="hasStateFilter" v-model="filtros.estado" label="Estado" :options="ESTADOS" /></template>
        </informe-periodo>`,
});
