/** Contabilidad > Estado de comprobantes > Comprobantes descuadrados por centros de costo (docs/es/contabilidad/comprobantes-descuadrados-centro-costo.md). */
import { montarEstructura, reflejoDescuadrado, valor } from "./comun/informe.js";

montarEstructura({
    controlador: "ComprobantesDescuadradosCentroCosto",
    columnas: [{ key: "description", label: "Concepto" }, { key: "cost_center", label: "CC", align: "center", fit: true }, valor("debit", "Débito"), valor("credit", "Crédito")],
    vacio: "No hay comprobantes descuadrados por centro de costo en el periodo.",
    isPorTipo: true,
    nombre: ["fila", "filas"],
    totales: ({ total_debits: debit, total_credits: credit }) => ({ description: "Total", debit, credit }),
    propias: { reflejo: reflejoDescuadrado },
});
