/** Lo que comparten las pantallas del kardex (docs/es/almacen/kardex.md). */
import { formatNumber, page } from "../../../stylebook/index.js";

export const URL_KARDEX = `${page.url}/almacen/movimientos/kardex`;
export const urlDocumento = (id) => `${URL_KARDEX}/documentos/ver/${id}`;

/** Con los decimales que tenga, hasta dos; vacío si no hay. */
export const cantidadDe = (cantidad) => (cantidad === null || cantidad === undefined ? "" : formatNumber(cantidad, Number.isInteger(Number(cantidad)) ? 0 : 2));

/** {valor: nombre}, como los da el servidor, para un selector. */
export const comoOpciones = (nombres) => Object.entries(nombres).map(([value, label]) => ({ value, label }));

/** Un catálogo, para un selector. */
export const deCatalogo = ({ id, codigo, nombre }) => ({ value: id, label: codigo ? `${codigo} - ${nombre}` : nombre });
