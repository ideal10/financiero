/**
 * Cómo se dibuja cada columna del informe. Los formatos escogen las suyas, así que ninguna tiene un
 * ancho propio: se decide por lo más largo que trae. Los códigos, los textos cortos y los valores
 * toman lo que necesitan; lo demás queda para los textos largos (nombre, dirección).
 */

/** Hasta cuántas letras es un código, que va centrado, y un texto corto, que va en una línea. */
const CODIGO = 4;
const TEXTO_CORTO = 20;

/** Cuántas letras lleva un renglón del título: los títulos de la DIAN pasan de cien. */
const RENGLON = 26;

export function renglonesDe(titulo) {
    return titulo.split(/\s+/).reduce((renglones, palabra) => {
        const ultimo = renglones.at(-1);
        return ultimo !== undefined && `${ultimo} ${palabra}`.length <= RENGLON ? [...renglones.slice(0, -1), `${ultimo} ${palabra}`] : [...renglones, palabra];
    }, []);
}

function formaDe(largo) {
    if (largo <= CODIGO) {
        return { align: "center", fit: true };
    }
    return largo <= TEXTO_CORTO ? { nowrap: true, fit: true } : {};
}

const claveDe = (indice) => `c${indice}`;

/** Un renglón del informe, [valor, valor…], como lo lee <ui-table>. */
const filaDe = (valores) => Object.fromEntries(valores.map((valor, indice) => [claveDe(indice), valor]));

/**
 * @param {{columnas: {name: string, amount: boolean}[], filas: any[][], totales: any[]}} respuesta
 * @returns {{columnas: object[], lineas: object[], totales: object}}  las columnas de los valores van siempre después de las del tercero
 */
export function leerInforme({ columnas, filas, totales }) {
    return {
        columnas: columnas.map(({ name, amount }, indice) => ({
            key: claveDe(indice), label: name,
            ...(amount ? { format: "money", fit: true } : formaDe(Math.max(0, ...filas.map((fila) => String(fila[indice] ?? "").length)))),
        })),
        lineas: filas.map((fila, id) => ({ id, ...filaDe(fila) })),
        totales: filaDe(columnas.map(({ amount }, indice) => {
            if (amount) {
                return totales[indice];
            }
            return indice === 0 ? "Totales" : "";
        })),
    };
}
