/**
 * Lo que comparten las pantallas de Información Exógena, y Exógena Tesorería en sus formularios: sus direcciones, el estado de un registro y
 * las respuestas del servidor como las esperan montarCrear() y montarVer().
 */
import { server } from "../../../../stylebook/index.js";
import { opcionDe } from "../../../../Contabilidad/Reportes/comun/reporte.js";

export const RUTA = "informes/contabilidad/informacion-exogena";

/** @param {string} parte  "formatos", "configurar-conceptos"… */
export const apiDe = (parte) => server(`${RUTA}/${parte}`);

/** Para <ui-combobox>: las que se ofrecen, con la que ya estaba guardada aunque no sea de ellas. */
export function opcionesCon(lista, guardada) {
    const opciones = lista.map(opcionDe);
    const isPerdida = guardada !== "" && !opciones.some(({ value }) => value === guardada);
    return isPerdida ? [{ value: guardada, label: `${guardada} - (inactivo o eliminado)` }, ...opciones] : opciones;
}

/** El número de la ficha, que solo lleva números: un formato con letras se abre desde Buscar. */
const numeroDe = (codigo) => (codigo !== null && String(Number(codigo)) === String(codigo) ? Number(codigo) : null);

/**
 * @param {object} api  lo que da apiDe()
 * @param {{clave?: string, registroDe?: (respuesta: object) => object}} [opciones]
 *   clave, el campo con que el servidor identifica el registro; registroDe, el registro que hay en su respuesta
 */
export function apiDeFormulario(api, { clave = "id", registroDe = ({ registro }) => ({ ...registro, estado: registro.active ? "S" : "N" }) } = {}) {
    const rutas = {
        async getDatosIniciales() {
            const respuesta = await api.post("datos");
            return { ...respuesta, opciones: respuesta };
        },
        async getDatos({ id }) {
            const respuesta = await api.post("datos", { [clave]: id });
            if (!respuesta.status) {
                return respuesta;
            }
            const { previous, next } = respuesta.vecinos;
            return { status: true, data: { registro: registroDe(respuesta), opciones: respuesta, vecinos: { anterior: numeroDe(previous), siguiente: numeroDe(next) } } };
        },
        /** Sin `id` lo crea. */
        guardar: ({ id, ...datos }) => (id === "" ? api.post("guardar", datos) : api.post("actualizar", { ...datos, [clave]: id })),
        cambiarEstado: ({ id, activo }) => api.post("estado", { [clave]: id, estado: activo ? "S" : "N" }),
    };
    return { ...api, post: (ruta, datos) => rutas[ruta](datos) };
}
