/**
 * Las filas del modo detallado: una por proyecto y meta, con sus fuentes
 * juntas y su total.
 *
 * @param {object[]} proyectos  los de PoaiController::getDatos()
 */
export const filasPorMeta = (proyectos) => proyectos.flatMap((proyecto) => {
    const { bpin, objeto, dependencia, linea, sector, programa, subprograma } = proyecto;
    const metas = new Map();
    proyecto.renglones.forEach((renglon) => {
        const id = [proyecto.id, renglon.indicador, renglon.meta].join("|");
        if (!metas.has(id)) {
            metas.set(id, {
                id, bpin, objeto, dependencia, linea, sector, programa, subprograma,
                producto: renglon.producto,
                actividades: renglon.actividades,
                indicador: `${renglon.indicador} - ${renglon.nombre_indicador}`,
                unidad: renglon.unidad,
                meta: `${renglon.meta} - ${renglon.nombre_meta}`,
                linea_base: renglon.linea_base,
                cuatrienio: renglon.cuatrienio,
                programado: renglon.programado,
                fuentes: [],
                total: 0,
            });
        }
        metas.get(id).fuentes.push(renglon);
        metas.get(id).total += renglon.valor;
    });
    return [...metas.values()];
});
