/** La búsqueda estándar (useSearch) sobre el `getBuscar` de las pantallas de parámetros, que responde {data: {filas, total, paginas}}. */
export const apiDeBusqueda = (api) => ({
    ...api,
    async post(_ruta, datos, opciones) {
        const respuesta = await api.post("getBuscar", { ...datos, por_pagina: datos.por_pagina || 0 }, opciones);
        return respuesta.status ? { status: true, data: respuesta.data.filas, total: respuesta.data.total, paginas: respuesta.data.paginas, estados: {} } : respuesta;
    },
});
