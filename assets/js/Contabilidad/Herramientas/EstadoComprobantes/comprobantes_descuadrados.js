/** Contabilidad > Estado de comprobantes > Comprobantes descuadrados (docs/es/contabilidad/comprobantes-descuadrados.md). */
import { montarEstructura, reflejoDescuadrado, valor } from "./comun/informe.js";

montarEstructura({
    controlador: "ComprobantesDescuadrados",
    columnas: [{ key: "description", label: "Concepto" }, valor("debit", "Débito"), valor("credit", "Crédito")],
    vacio: "No hay comprobantes descuadrados en el periodo.",
    isPorTipo: true,
    totales: ({ total_debits: debit, total_credits: credit }) => ({ description: "Total", debit, credit }),
    propias: { reflejo: reflejoDescuadrado },
});
