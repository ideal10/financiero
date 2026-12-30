/** An entry of the procurement plan (PAA): its endpoints, its statuses and its form, as the server reads it (DatosPaa::fromInput()). */
import { server } from "../../../stylebook/index.js";

export const api = server("almacen/movimientos/plan-adquisiciones");

/** PaaStore::ACTIVE and ANNULLED. */
export const ESTADOS = { S: { label: "Activos", tone: "success" }, N: { label: "Anulados", tone: "danger" } };

export const estadoDe = ({ annulled }) => (annulled ? { label: "Anulado", tone: "danger" } : { label: "Activo", tone: "success" });

/** The options of a catalog of {code, label}. */
export const opcionesDe = (catalogo) => catalogo.map(({ code, label }) => ({ value: code, label }));
export const opcionesConCodigo = (catalogo) => catalogo.map(({ code, label }) => ({ value: code, label: `${code} - ${label}` }));

/** What the form needs to choose from, empty until the server gives it. */
export const catalogosVacios = () => ({ modalidades: [], fuentes: [], estados: [] });
export const catalogosDesdeServidor = ({ modalidades, fuentes, estados }) => ({
    modalidades: opcionesConCodigo(modalidades), fuentes: opcionesConCodigo(fuentes), estados: estados.filter((estado) => estado !== SIN_FUTURAS),
});

/** The status of the future years of an entry that needs none. */
const SIN_FUTURAS = "NA";

export const formularioVacio = () => ({
    registered_on: "", start_date: "", months: "", days: "", description: "", method: "", source: "", total: null, current_year: null,
    future_years: "No", future_status: SIN_FUTURAS, responsible_name: "", responsible_position: "", codes: [],
});

/** @param {object} paa  Paa::toArray(), with its codes as {code, name} */
export const formularioDesdeServidor = (paa) => Object.fromEntries(Object.keys(formularioVacio()).map((campo) => [campo, campo === "codes" ? [...paa.codes] : paa[campo]]));

export const paraServidor = (form, aceptaRepetido = false) => ({
    ...form, total: form.total ?? 0, current_year: form.current_year ?? 0,
    codes: form.codes.map(({ code }) => code).join(" "), accepts_existing: aceptaRepetido ? 1 : 0,
});

export function elegirFuturas(form, opcion) {
    if (form.future_years !== opcion) {
        form.future_years = opcion;
        form.future_status = opcion === "Si" ? "" : SIN_FUTURAS;
    }
}

/** Of a list {field: [name, whether it is missing]}, the names of the missing ones by their field. */
export const soloFaltantes = (campos) => Object.fromEntries(Object.entries(campos).filter(([, [, falta]]) => falta).map(([campo, [nombre]]) => [campo, nombre]));

/** What is still missing, by its field. The server checks it all again. */
export const faltantesDe = (form) => soloFaltantes({
    registered_on: ["la fecha de creación", !form.registered_on],
    start_date: ["la fecha de inicio", !form.start_date],
    months: ["la duración", !Number(form.months) && !Number(form.days)],
    method: ["la modalidad", !form.method],
    source: ["la fuente", !form.source],
    description: ["la descripción", !form.description.trim()],
    total: ["el valor total", !form.total],
    current_year: ["el valor en la vigencia", !form.current_year],
    future_status: ["el estado de las vigencias futuras", !form.future_status],
    responsible_name: ["el responsable", !form.responsible_name.trim()],
    codes: ["un código UNSPSC", !form.codes.length],
});

/** "Falta la modalidad, la fuente." */
export const avisoFaltantes = (faltantes) => `Falta ${Object.values(faltantes).join(", ")}.`;

/** The error of a field once saving was tried. */
export const errorDe = (faltantes, campo) => (faltantes[campo] ? `Falta ${faltantes[campo]}` : "");
