/** Lo que se llena de un código de nota bancaria y lo que le falta para guardarse. Sin pantalla. */
import { GASTO, INGRESO } from "./codigo.js";

export const vacio = () => ({ code: "", name: "" });
export const sinRubro = () => ({ cuenta: vacio(), fuente: vacio(), clasificador: "", clasificadora: vacio() });
export const lineaVacia = () => ({ concepto: "", ...sinRubro() });

export const llevaRubro = ({ tipo, presupuesto }) => tipo === INGRESO && presupuesto === "S";

/** Lo guardado, como lo lleva el formulario. */
export function desdeGuardado({ name, type, settings }, vigencia) {
    return {
        form: { nombre: name, tipo: type, vigencia, presupuesto: settings === null ? "" : settings.account.code === "" ? "N" : "S" },
        linea: settings === null ? lineaVacia() : {
            concepto: settings.concept, cuenta: settings.account, fuente: settings.source, clasificador: settings.classifier, clasificadora: settings.classifier_account,
        },
    };
}

/** Lo que cuenta como cambio: el rubro solo si lo lleva. */
export const valores = (form, { concepto, cuenta, fuente, clasificadora }) => [
    form.nombre, form.tipo, form.vigencia, form.tipo === INGRESO ? form.presupuesto : "", concepto, llevaRubro(form) ? [cuenta.code, fuente.code, clasificadora.code] : [],
];

/** Lo que hace falta para guardar; el servidor lo revisa otra vez. @returns {{label: string, done: boolean}[]} */
export function requisitos(form, linea, conceptos, clasificadores) {
    return [
        { label: "Si el banco lo cobra o lo abona", done: form.tipo !== "" },
        { label: "Nombre", done: form.nombre.trim() !== "" },
        { label: "Concepto contable", done: conceptos.some(({ code }) => code === linea.concepto) },
        ...(form.tipo === INGRESO ? [{ label: "Si entra al presupuesto", done: form.presupuesto !== "" }] : []),
        ...(llevaRubro(form) ? [
            { label: "Rubro de ingresos con su fuente", done: linea.cuenta.code !== "" && linea.fuente.code !== "" },
            ...(linea.clasificador ? [{ label: `Cuenta de ${clasificadores[linea.clasificador]}`, done: linea.clasificadora.code !== "" }] : []),
        ] : []),
    ];
}

export const nombreTipo = (tipo) => ({ [GASTO]: "Gasto", [INGRESO]: "Ingreso" })[tipo] ?? "—";
