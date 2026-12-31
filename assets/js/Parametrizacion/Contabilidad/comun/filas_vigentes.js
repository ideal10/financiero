/**
 * Las filas de cuentas con fecha de Programación contable. Hay filas antiguas incompletas o con
 * cuentas que ya no existen: mientras no se cambien no se revisan, igual que en el servidor.
 */
import { nuevaFila } from "../../Nomina/comun/filas.js";

/** Lo que va en la cuenta de una fila es {code, name}; lo demás, texto. */
export const valorDe = (dato) => (dato && typeof dato === "object" ? dato.code : dato ?? "");

const huella = (fila, campos) => JSON.stringify(campos.map((campo) => valorDe(fila[campo])));

/** La que llega del servidor; `linea` es su id en la base y `original`, como estaba. */
export function filaGuardada(datos, campos) {
    const fila = nuevaFila(datos);
    return { ...fila, original: huella(fila, campos) };
}

export const isCambiada = (fila, campos) => !fila.linea || fila.original !== huella(fila, campos);

/** Como la espera el servidor: con el código de cada cuenta. */
export const paraEnviar = (fila, campos) => ({ linea: fila.linea ?? 0, ...Object.fromEntries(campos.map((campo) => [campo, valorDe(fila[campo])])) });

/** La fecha de una fila nueva: la de la primera o, sin filas, el 1 de enero. */
export const fechaPropuesta = (filas) => filas.find(({ fecha }) => fecha)?.fecha ?? `${new Date().getFullYear()}-01-01`;
