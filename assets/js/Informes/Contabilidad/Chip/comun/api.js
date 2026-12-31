/** Las direcciones de las pantallas CHIP. */
import { server } from "../../../../stylebook/index.js";

export const RUTA = "informes/contabilidad/saldos-movimientos-chip";

/** @param {string} parte  "importar-cuentas", "validar-saldos"… */
export const apiDe = (parte) => server(`${RUTA}/${parte}`);
