/** Los colores de las líneas de la cadena: uno por contrato, para seguir cada uno sin confundirlo con otro. */

/** En este orden, dos seguidos se distinguen también con daltonismo. */
export const COLORES = ["#257de0", "#f47230", "#00b894", "#f2a600", "#ee7fac", "#008a17", "#6a4ce2", "#ec4647"];

/** El de un contrato solo, y el de lo que comparten varios o no es de ninguno. */
export const NEUTRO = "#94a3b8";

/** Los que se conectan con uno hacia un lado, y él mismo: 0 hacia atrás, 1 hacia adelante. */
export function seguir(id, uniones, lado) {
    const vistos = new Set([id]);
    const cola = [id];
    while (cola.length) {
        const actual = cola.pop();
        uniones.filter((union) => union[1 - lado] === actual && !vistos.has(union[lado])).forEach((union) => { vistos.add(union[lado]); cola.push(union[lado]); });
    }
    return vistos;
}

/**
 * El color de cada contrato o adición (id => color), en el orden en que llegan.
 * Con uno solo no hay nada que distinguir y queda vacío.
 */
export function coloresDeContratos(nodos) {
    const contratos = nodos.filter(({ columna }) => columna === "Contrato");
    return new Map(contratos.length > 1 ? contratos.map(({ id }, indice) => [id, COLORES[indice % COLORES.length]]) : []);
}

/** El de una línea: el del contrato al que llega, o el del único del que viene. */
export function colorDeUnion([de, a], uniones, colores) {
    const suyos = colores.has(a) ? [a] : [...seguir(de, uniones, 0)].filter((id) => colores.has(id));
    return suyos.length === 1 ? colores.get(suyos[0]) : NEUTRO;
}
