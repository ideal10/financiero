/**
 * El reparto de los rubros de un CDP de nómina entre varias cuentas y
 * fuentes. Cada línea de la nómina (key) puede quedar en varias partes: una
 * copia de la línea por cada cuenta y fuente, con su valor. `rubroBase` y
 * `accountBase` son los de la nómina, y no cambian al repartir.
 */
const centavos = (valor) => Math.round(Number(valor || 0) * 100);

const claveParte = (linea) => [linea.key, linea.account, linea.source].join("|");

/** Junta las partes de una misma línea que quedaron en la misma cuenta y fuente. */
export function unir(lineas) {
    const partes = new Map();
    lineas.forEach((linea) => {
        const clave = claveParte(linea);
        const anterior = partes.get(clave);
        partes.set(clave, anterior ? { ...anterior, value: (centavos(anterior.value) + centavos(linea.value)) / 100 } : linea);
    });
    return [...partes.values()];
}

/**
 * Reparte las líneas entre los rubros, en orden: llena el primero, sigue con
 * el segundo… Así solo queda en dos rubros el pago que cae en el límite.
 * Los valores de los rubros tienen que sumar lo mismo que las líneas.
 *
 * @param {object[]} lineas
 * @param {{rubro: string, balanceKey: string, account: string, source: string, value: number}[]} rubros
 */
export function repartir(lineas, rubros) {
    const cupos = rubros.map((rubro) => ({ ...rubro, resta: centavos(rubro.value) })).filter((rubro) => rubro.resta > 0);
    const enteras = new Map();
    lineas.forEach((linea) => {
        const anterior = enteras.get(linea.key);
        enteras.set(linea.key, { linea, valor: (anterior?.valor ?? 0) + centavos(linea.value) });
    });

    const partes = [];
    enteras.forEach(({ linea, valor }) => {
        let falta = valor;
        while (falta > 0 && cupos.length) {
            const [cupo] = cupos;
            const toma = Math.min(falta, cupo.resta);
            partes.push({ ...linea, rubro: cupo.rubro, balanceKey: cupo.balanceKey, account: cupo.account, source: cupo.source, value: toma / 100 });
            falta -= toma;
            cupo.resta -= toma;
            if (cupo.resta === 0) {
                cupos.shift();
            }
        }
    });
    return partes;
}

/** Lo que se envía: la fuente de las líneas completas y las partes de las repartidas o cambiadas de cuenta. */
export function paraGuardar(lineas) {
    const porLinea = new Map();
    lineas.forEach((linea) => porLinea.set(linea.key, [...(porLinea.get(linea.key) ?? []), linea]));
    const sources = {};
    const splits = {};
    porLinea.forEach((partes, key) => {
        if (partes.length === 1 && partes[0].account === partes[0].accountBase) {
            sources[key] = partes[0].source;
            return;
        }
        splits[key] = partes.map((parte) => ({ account: parte.account, source: parte.source, value: Number(parte.value).toFixed(2) }));
    });
    return { sources, splits };
}
