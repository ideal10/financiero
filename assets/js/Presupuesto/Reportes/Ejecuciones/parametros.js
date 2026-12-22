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

/**
 * Pone en `filtros` los que trae la URL (los mismos nombres de parametros())
 * y dice si traía las fechas, para generar el reporte sin pulsar el botón. Así
 * lo abren las gráficas del tablero presupuestal.
 */
export const tomarDeUrl = (filtros) => {
    const consulta = new URLSearchParams(location.search);
    Object.keys(filtros).forEach((clave) => {
        if (Array.isArray(filtros[clave])) {
            if (consulta.has(clave + "[]")) {
                filtros[clave] = consulta.getAll(clave + "[]");
            }
        } else if (consulta.has(clave)) {
            filtros[clave] = consulta.get(clave);
        }
    });
    return consulta.has("fecha_inicial") && consulta.has("fecha_final");
};
