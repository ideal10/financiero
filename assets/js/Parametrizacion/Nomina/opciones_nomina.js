/**
 * Las listas de los parámetros de nómina: se ofrece lo activo y se conserva lo
 * que ya estaba guardado, aunque esté inactivo o ya no exista.
 */
export function conElGuardado(opciones, codigo) {
    const todas = opciones ?? [];
    const visibles = todas.filter((opcion) => opcion.activo !== false || opcion.codigo === codigo)
        .map((opcion) => (opcion.activo === false ? { ...opcion, nombre: `${opcion.nombre} (inactivo)` } : opcion));

    return codigo === "" || visibles.some((opcion) => opcion.codigo === codigo) ? visibles : [...visibles, { codigo, nombre: "(ya no existe)" }];
}

/** Lo escogido, como texto, para quien solo consulta. */
export function textoEscogido(opciones, codigo) {
    const opcion = conElGuardado(opciones, codigo).find((una) => una.codigo === codigo);

    return opcion ? `${opcion.codigo} - ${opcion.nombre}` : "Ninguno";
}
