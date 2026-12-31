/** Las direcciones de Exógena Tesorería. */
import { server } from "../../../../stylebook/index.js";

export const RUTA = "informes/contabilidad/exogena-tesoreria";

/** @param {string} parte  "columnas-2276", "formato-1001"… */
export const apiDe = (parte) => server(`${RUTA}/${parte}`);
