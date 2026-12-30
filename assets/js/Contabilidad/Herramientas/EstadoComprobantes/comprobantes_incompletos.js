/** Contabilidad > Estado de comprobantes > Comprobantes incompletos (docs/es/contabilidad/comprobantes-incompletos-completos.md). */
import { montarEstructura, valor } from "./comun/informe.js";

const VALORES = [
    valor("header_debit", "Débito"),
    valor("header_credit", "Crédito"),
    valor("line_debit", "Débito detalle"),
    valor("line_credit", "Crédito detalle"),
];

montarEstructura({
    controlador: "ComprobantesIncompletos",
    columnas: [{ key: "concept", label: "Concepto" }, ...VALORES],
    vacio: "No hay comprobantes incompletos en el periodo.",
    isPorTipo: true,
    totales: (data) => ({ concept: "Total", ...Object.fromEntries(VALORES.map(({ key }) => [key, data[key]])) }),
    propias: {
        convenciones: [{ label: "Detalle por revisar", tone: "danger" }],
        tono: ({ flagged }) => (flagged ? "danger" : ""),
    },
});
