/** What Crear and Buscar check of a voucher before saving it. */
import { cuadreDe, totalesDe } from "./linea.js";

export const faltasDe = ({ fecha, concepto }) => ({
    fecha: fecha ? "" : "Escriba la fecha",
    concepto: concepto.trim() ? "" : "Escriba el concepto",
});

/** Why it cannot be saved yet; "" if it can. */
export function problemaDe(faltas, lineas) {
    const faltan = Object.values(faltas).filter(Boolean);
    if (faltan.length) {
        return `${faltan.join(". ")}.`;
    }
    if (!lineas.length) {
        return "El comprobante debe tener al menos una línea.";
    }
    const { diferencia } = totalesDe(lineas);
    return diferencia === 0 ? "" : `Los débitos y los créditos deben ser iguales. ${cuadreDe(diferencia).label}.`;
}
