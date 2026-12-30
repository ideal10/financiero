/**
 * Contabilidad > Estado de comprobantes > Comparar valor banco - egreso neto and
 * egreso nómina neto (docs/es/contabilidad/comparar-banco-egreso.md and
 * comparar-banco-egreso-nomina.md). The controller comes from the server.
 */
import { mountScreen, page } from "../../../stylebook/index.js";
import { InformePeriodo, PERIODO, comparacion, leerDireccion, valor } from "./comun/informe.js";

const INFORME = comparacion({
    controlador: page.screen.controlador,
    nombre: ["egreso", "egresos"],
    columnas: [
        { key: "disbursement_id", label: "Id egreso", align: "center", fit: true },
        { key: "date", label: "Fecha", format: "date", fit: true },
        { key: "payment_method", label: "Medio de pago", align: "center", fit: true },
        { key: "concept", label: "Concepto" },
        valor("treasury_amount", "Valor tesorería"),
        valor("accounting_amount", "Valor contabilidad"),
        valor("difference", "Diferencia"),
    ],
});

mountScreen({
    components: { InformePeriodo },
    setup: () => ({ INFORME, filtros: leerDireccion(PERIODO) }),
    template: `
        <informe-periodo v-bind="INFORME" :filtros="filtros">
            <template #cell-disbursement_id="{ row, value }">{{ value }} <ui-badge v-if="row.is_reversed_text" tone="danger" label="Reversado" /></template>
        </informe-periodo>`,
});
