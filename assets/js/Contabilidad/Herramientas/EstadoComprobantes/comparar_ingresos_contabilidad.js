/** Contabilidad > Estado de comprobantes > Comparar ingresos - contabilidad, for its seven sources (docs/es/contabilidad/comparar-ingresos-contabilidad.md). */
import { page } from "../../../stylebook/index.js";
import { abrirComprobante } from "../../Reportes/comun/comprobante.js";
import { montarComparacion, valor } from "./comun/informe.js";

montarComparacion({
    controlador: "CompararIngresosContabilidad",
    nombre: ["documento", "documentos"],
    columnas: [
        { key: "document_id", label: "Id recaudo", align: "center", fit: true },
        { key: "date", label: "Fecha", format: "date", fit: true },
        ...(page.screen.hasPaymentMethod ? [{ key: "payment_method", label: "Medio de pago", align: "center", fit: true }] : []),
        { key: "concept", label: "Concepto" },
        valor("income_amount", "Valor ingreso"),
        valor("voucher_amount", "Valor contabilidad"),
        valor("difference", "Diferencia"),
    ],
    abrir: ({ voucher_category, voucher_type, document_id }) => abrirComprobante(voucher_category, voucher_type, document_id),
});
