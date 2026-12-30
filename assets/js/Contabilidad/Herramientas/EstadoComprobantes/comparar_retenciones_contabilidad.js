/** Contabilidad > Estado de comprobantes > Comparar retenciones - contabilidad (docs/es/contabilidad/comparar-retenciones-contabilidad.md). */
import { page } from "../../../stylebook/index.js";
import { abrirComprobante } from "../../Reportes/comun/comprobante.js";
import { montarComparacion, valor } from "./comun/informe.js";

montarComparacion({
    controlador: "CompararRetencionesContabilidad",
    nombre: ["documento", "documentos"],
    columnas: [
        { key: "document_id", label: page.screen.documento, align: "center", fit: true },
        { key: "date", label: "Fecha", format: "date", fit: true },
        ...(page.screen.hasPaymentMethod ? [{ key: "payment_method", label: "Medio de pago", align: "center", fit: true }] : []),
        { key: "concept", label: "Concepto" },
        valor("treasury_total", "Valor tesorería"),
        valor("voucher_total", "Valor contabilidad"),
        valor("treasury_withholdings", "Retenciones tesorería"),
        valor("voucher_withholdings", "Retenciones contabilidad"),
        { key: "status_label", label: "Estado", align: "center", fit: true },
    ],
    abrir: ({ voucher_category, voucher_type, document_id }) => abrirComprobante(voucher_category, voucher_type, document_id),
});
