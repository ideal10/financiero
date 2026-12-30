/** Contabilidad > Estado de comprobantes > Comprobantes anulados (docs/es/contabilidad/comprobantes-sin-cuenta-anulados.md). */
import { montarEstructura, valor } from "./comun/informe.js";

montarEstructura({
    controlador: "ComprobantesAnulados",
    columnas: [
        { key: "account", label: "Cuenta", fit: true },
        { key: "third_party_name", label: "Tercero" },
        { key: "concept", label: "Concepto" },
        valor("debit", "Débito"),
        valor("credit", "Crédito"),
    ],
    vacio: "No hay comprobantes anulados en el periodo.",
    isPorTipo: true,
    totales: ({ debit, credit }) => ({ concept: "Total", debit, credit }),
});
