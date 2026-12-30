/** Contabilidad > Estado de comprobantes > Comprobantes sin contabilización (docs/es/contabilidad/comprobantes-sin-contabilizacion.md). */
import { mountScreen } from "../../../stylebook/index.js";
import { COLUMNAS_COMPROBANTE, COLUMNA_REFLEJAR, CampoTipoComprobante, InformePeriodo, PERIODO, leerDireccion, servidor, valor } from "./comun/informe.js";

/** These vouchers have no entries: they are always in zero. */
const EN_CERO = { debit: 0, credit: 0 };

const INFORME = {
    api: servidor("ComprobantesSinContabilizacion"),
    columnas: [...COLUMNAS_COMPROBANTE, { key: "concept", label: "Concepto" }, valor("debit", "Débito"), valor("credit", "Crédito"), COLUMNA_REFLEJAR],
    vacio: "No hay comprobantes sin contabilización en el periodo.",
    leer: ({ data }) => ({ lineas: data.map((fila) => ({ ...fila, ...EN_CERO })), totales: { concept: "Total", ...EN_CERO } }),
};

mountScreen({
    components: { InformePeriodo, CampoTipoComprobante },
    setup: () => ({ INFORME, filtros: leerDireccion({ ...PERIODO, tipocomprobante: "", compcero: "" }) }),
    template: `
        <informe-periodo v-bind="INFORME" :filtros="filtros">
            <template #filtros="{ datos }">
                <campo-tipo-comprobante v-model="filtros.tipocomprobante" :tipos="datos.tipos" />
                <ui-switch label="Comprobantes en cero" :model-value="filtros.compcero === 'S'" @update:model-value="filtros.compcero = $event ? 'S' : ''" />
            </template>
        </informe-periodo>`,
});
