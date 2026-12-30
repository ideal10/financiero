/** A line of the plan file, as LineaPaa::toArray() gives it, with its `errors` by field, `warning`, `existing_number` and whether it is being edited. */
import { matchesWords, sumOf } from "../../../stylebook/index.js";

export const MESES = ["Enero", "Febrero", "Marzo", "Abril", "Mayo", "Junio", "Julio", "Agosto", "Septiembre", "Octubre", "Noviembre", "Diciembre"].map((label, index) => ({ value: String(index + 1), label }));

export const tieneErrores = ({ errors }) => Object.keys(errors).length > 0;

export const estadoDeLinea = (linea) => {
    if (linea.excluded) {
        return { label: "Excluida", tone: "warning" };
    }
    return tieneErrores(linea) ? { label: "Incorrecta", tone: "danger" } : { label: "Correcta", tone: "success" };
};

/** The groups the lines are seen by. */
export const GRUPOS = {
    todas: { label: "Todas", incluye: () => true },
    correctas: { label: "Correctas", incluye: (linea) => !linea.excluded && !tieneErrores(linea) },
    incorrectas: { label: "Incorrectas", incluye: (linea) => !linea.excluded && tieneErrores(linea) },
    excluidas: { label: "Excluidas", incluye: ({ excluded }) => excluded },
};

export const coincide = ({ row, codes, description, responsible }, texto) => matchesWords(`${row} ${codes} ${description} ${responsible}`, texto);

export const sumar = (lineas) => sumOf(lineas.map(({ total }) => ({ value: Number(total) || 0 })));

const contar = (cantidad, uno, varios) => (Number(cantidad) ? `${cantidad} ${Number(cantidad) === 1 ? uno : varios}` : "");

export const duracionDe = ({ months, days }) => [contar(months, "mes", "meses"), contar(days, "día", "días")].filter(Boolean).join(" y ");

/** As LineaPaa::fromInput() reads them. */
export const paraEnviar = (lineas) => JSON.stringify(lineas.map(({ errors, warning, existing_number, editing, ...linea }) => ({ ...linea, total: linea.total ?? "", current_year: linea.current_year ?? "" })));
