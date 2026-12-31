/**
 * Las cuentas de un estado financiero, las que se clasifican y las que las agrupan
 * (Clasificacion::cuentas()). La clase de una que agrupa es la de las suyas, si todas tienen la misma.
 */
import { matchesWords } from "../../../stylebook/index.js";

/** La clase de una cuenta que agrupa a otras de clases distintas. */
export const VARIAS = "varias";

/** El campo de una cuenta en el formulario; con la "c", el objeto conserva el orden. */
export const campoDe = (cuenta) => `c${cuenta}`;

/** Las cuentas que la agrupan: 1105 y 11 a 110501, entre las que haya. */
const superiores = (cuenta, porCodigo) => Array.from(cuenta, (_cifra, indice) => porCodigo.get(cuenta.slice(0, indice))).filter(Boolean);

/**
 * Las que cumplen, con las que las agrupan. Buscar una que agrupa trae todas las suyas.
 *
 * @param {object[]} cuentas  en el orden del plan
 * @param {string} texto  el comienzo del código o palabras del nombre
 * @param {(cuenta: object) => boolean} isPedida  si está entre las del filtro de clase
 */
export function filtrar(cuentas, texto, isPedida) {
    const buscado = texto.trim();
    const porCodigo = new Map(cuentas.map((fila) => [fila.cuenta, fila]));
    const visibles = new Set();
    for (const fila of cuentas.filter((cuenta) => cuenta.clasifica && isPedida(cuenta))) {
        const grupo = superiores(fila.cuenta, porCodigo);
        if (buscado === "" || fila.cuenta.startsWith(buscado) || [fila, ...grupo].some(({ nombre }) => matchesWords(nombre, buscado))) {
            [fila, ...grupo].forEach(({ cuenta }) => visibles.add(cuenta));
        }
    }
    return cuentas.filter(({ cuenta }) => visibles.has(cuenta));
}

/** La clase de cada fila, por su código. */
export function clasesDe(filas, clases) {
    const porCodigo = new Map(filas.map((fila) => [fila.cuenta, fila]));
    const resultado = {};
    for (const { cuenta } of filas.filter(({ clasifica }) => clasifica)) {
        const clase = clases[campoDe(cuenta)];
        resultado[cuenta] = clase;
        for (const grupo of superiores(cuenta, porCodigo)) {
            resultado[grupo.cuenta] = (resultado[grupo.cuenta] ?? clase) === clase ? clase : VARIAS;
        }
    }
    return resultado;
}
