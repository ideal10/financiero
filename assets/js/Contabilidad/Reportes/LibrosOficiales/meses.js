/** The month and the year that both books are of. */

/** "Marzo": the catalog has them in capitals. */
export const enOracion = (texto) => texto.charAt(0).toUpperCase() + texto.slice(1).toLowerCase();

/** The options of the month, {number, name}. */
export const opcionesDeMes = (meses) => meses.map(({ number, name }) => ({ value: String(number), label: enOracion(name) }));

/** "Marzo 2026" */
export const nombreDelMes = (opciones, { periodo1, anio }) => `${opciones.find(({ value }) => value === periodo1)?.label ?? periodo1} ${anio}`;

/** What the fields say while they are empty. */
export const OBLIGATORIOS = { periodo1: "Escoja el mes", anio: "Escoja el año" };
