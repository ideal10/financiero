/** Contabilidad > Estado de comprobantes > Comparar traslados bancarios, recaudos terceros and otros egresos - contabilidad (docs/es/contabilidad/comparar-tesoreria-contabilidad.md). */
import { page } from "../../../stylebook/index.js";
import { abrirComprobante } from "../../Reportes/comun/comprobante.js";
import { montarComparacion, valor } from "./comun/informe.js";

montarComparacion({
    controlador: "CompararTesoreriaContabilidad",
    nombre: ["documento", "documentos"],
    columnas: [
        { key: "treasury_status", label: "Estado tesorería", align: "center", fit: true },
        { key: "document_id", label: "Código", align: "center", fit: true },
        { key: "date", label: "Fecha", format: "date", fit: true },
        ...(page.screen.isTraslado
            ? [{ key: "direction", label: "Movimiento", align: "center", fit: true }, { key: "transfer_type", label: "Tipo", align: "center", fit: true }]
            : [{ key: "bank_account", label: "Cuenta", align: "center", fit: true }, { key: "cost_center", label: "CC", align: "center", fit: true }]),
        { key: "concept", label: "Descripción" },
        valor("treasury_amount", "Valor"),
        { key: "voucher_status", label: "Estado contabilidad", align: "center", fit: true },
        valor("debit", "Débito"),
        valor("credit", "Crédito"),
        valor("difference", "Diferencia"),
    ],
    /** They are all of the category 1. */
    abrir: ({ voucher_type, document_id }) => abrirComprobante("1", voucher_type, document_id),
});
