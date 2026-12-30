/** Contabilidad > Estado de comprobantes > Comprobantes completos (docs/es/contabilidad/comprobantes-incompletos-completos.md). */
import { montarEstructura, valor } from "./comun/informe.js";

montarEstructura({
    controlador: "ComprobantesCompletos",
    columnas: [{ key: "concept", label: "Concepto" }, valor("line_debit", "Débito"), valor("line_credit", "Crédito")],
    vacio: "No hay comprobantes completos en el periodo.",
    isPorTipo: true,
    totales: ({ line_debit, line_credit }) => ({ concept: "Total", line_debit, line_credit }),
});
