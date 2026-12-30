/** Contabilidad > Estado de comprobantes > Comparar recibo de ingreso - contabilidad, for its two sources (docs/es/contabilidad/comparar-recibos-caja-contabilidad.md). */
import { mountScreen } from "../../../stylebook/index.js";
import { abrirComprobante } from "../../Reportes/comun/comprobante.js";
import { InformePeriodo, PERIODO, comparacion, leerDireccion, valor } from "./comun/informe.js";

const INFORME = comparacion({
    controlador: "CompararRecibosCajaContabilidad",
    nombre: ["recibo", "recibos"],
    columnas: [
        { key: "document_id", label: "Id recaudo", align: "center", fit: true },
        { key: "concept", label: "Concepto" },
        valor("treasury_amount", "Valor tesorería"),
        valor("voucher_amount", "Valor contabilidad"),
        valor("difference", "Diferencia"),
    ],
    abrir: ({ voucher_category, voucher_type, document_id }) => abrirComprobante(voucher_category, voucher_type, document_id),
});

mountScreen({
    components: { InformePeriodo },
    setup: () => ({ INFORME, filtros: leerDireccion(PERIODO) }),
    template: `
        <informe-periodo v-bind="INFORME" :filtros="filtros">
            <template #cell-document_id="{ row, value }">{{ value }} <ui-badge v-if="row.is_annulled_text" tone="danger" label="Anulado" /></template>
        </informe-periodo>`,
});
