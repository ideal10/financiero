/**
 * Pasa los filtros a un FormData o a un URLSearchParams; una lista va como
 * `clave[]`, una vez por valor.
 */
export const parametros = (destino, filtros) => {
    Object.entries(filtros).forEach(([clave, valor]) => {
        if (Array.isArray(valor)) {
            valor.forEach((item) => destino.append(clave + "[]", item));
        } else {
            destino.append(clave, valor);
        }
    });
    return destino;
};
