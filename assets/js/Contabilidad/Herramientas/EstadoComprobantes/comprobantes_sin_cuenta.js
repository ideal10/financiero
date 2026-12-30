/** Contabilidad > Estado de comprobantes > Comprobantes sin cuenta contable (docs/es/contabilidad/comprobantes-sin-cuenta-anulados.md). */
import { montarEstructura, valor } from "./comun/informe.js";

montarEstructura({
    controlador: "ComprobantesSinCuenta",
    columnas: [
        { key: "third_party", label: "Tercero", fit: true },
        { key: "third_party_name", label: "Nombre" },
        { key: "concept", label: "Concepto" },
        valor("debit", "Débito"),
        valor("credit", "Crédito"),
    ],
    vacio: "No hay comprobantes sin cuenta contable en el periodo.",
    isPorTipo: true,
});
