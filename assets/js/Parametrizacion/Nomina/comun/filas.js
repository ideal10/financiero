/** Las filas que se agregan y se quitan en un formulario. */
import { confirm } from "../../../stylebook/index.js";

let ultima = 0;

/** Con un `id` que solo sirve en la pantalla: al quitar una, las demás conservan sus campos. */
export const nuevaFila = (datos) => ({ id: ++ultima, ...datos });

/** Como la espera el servidor. */
export const sinId = ({ id, ...datos }) => datos;

/**
 * Quita la fila; si tiene algo escrito, pregunta antes.
 *
 * @param {string} pregunta  "¿Quitar el año?"
 * @param {string} contenido  lo que se perdería; vacío si no hay nada
 */
export async function quitarFila(filas, fila, pregunta, contenido) {
    if (!contenido || await confirm({ title: pregunta, message: contenido, tone: "danger", confirmText: pregunta.replace(/[¿?]/g, "") })) {
        filas.splice(filas.findIndex(({ id }) => id === fila.id), 1);
    }
}
