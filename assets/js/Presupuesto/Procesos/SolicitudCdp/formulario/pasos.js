/** The steps of the form, in order: their position, the note over them and the line under their name. */
import { formatMoney } from "../../../../stylebook/index.js";
import { TIPOS_PRESUPUESTO, nombreDe } from "../solicitud.js";

export const SOPORTE = 0;
export const RUBROS = 1;
export const SOLICITANTE = 2;
export const REVISAR = 3;

export const PASOS = {
    [SOPORTE]: { label: "Soporte", ayuda: "Diga con qué se soporta y de qué presupuesto sale. Un contrato necesita el certificado PAA; si es de inversión, se recomiendan los de proyecto." },
    [RUBROS]: { label: "Rubros", ayuda: "El valor de la solicitud es la suma de sus rubros. En los que vienen de un certificado falta escoger la cuenta CCPET y el CPC." },
    [SOLICITANTE]: { label: "Solicitante", ayuda: "Diga quién solicita y para qué. Se copian de los certificados y se pueden cambiar." },
    [REVISAR]: { label: "Revisar y guardar", ayuda: "Revise los datos antes de guardar. Para corregir, haga clic en el paso." },
};

/** What each step has so far, or what it is for. */
export function notasDe({ datos, esContrato, paa, lineas, total, nombreArea }) {
    const soporte = esContrato ? paa && `Contrato · PAA ${paa.number}` : "Acto administrativo";
    return {
        [SOPORTE]: [soporte, nombreDe(TIPOS_PRESUPUESTO, datos.budget_type)].filter(Boolean).join(" · ") || "Con qué y de qué presupuesto",
        [RUBROS]: lineas.length ? `${lineas.length} · ${formatMoney(total)}` : "Cuánto y de qué rubros",
        [SOLICITANTE]: nombreArea || "Quién solicita y para qué",
        [REVISAR]: "Resumen de la solicitud",
    };
}
