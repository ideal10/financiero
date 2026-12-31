/**
 * Las cuentas de un tipo de activo en su creación, su depreciación o su deterioro: sus datos y lo
 * que hace falta para guardar. Las tres son la misma pantalla; el servidor dice cuál es (page.screen).
 * Reglas: docs/es/contabilidad/programacion-contable.md; las revisa ActivoRecorder.
 */
import { page, server } from "../../../stylebook/index.js";
import { nuevaFila } from "../../Nomina/comun/filas.js";
import { faltantes } from "../../Nomina/comun/guardar.js";
import { escogida } from "../comun/cuentas.js";
import { fechaPropuesta, filaGuardada, isCambiada, paraEnviar } from "../comun/filas_vigentes.js";

export const { cuentas: CUENTAS, tipo: TIPO, conDisposicion } = page.screen;

const LLAVES = CUENTAS.map(({ key }) => key);
const CAMPOS = ["fecha", "centro", ...(conDisposicion ? ["disposicion"] : []), ...LLAVES];

const deCada = (dato) => Object.fromEntries(LLAVES.map((key) => [key, dato(key)]));

/** Copia el centro de costo y la disposición de la anterior. */
export const filaVacia = (filas) => nuevaFila({ linea: 0, fecha: fechaPropuesta(filas), centro: filas.at(-1)?.centro ?? "", disposicion: filas.at(-1)?.disposicion ?? "", ...deCada(() => null) });

/** Si a una fila nueva o cambiada le falta ese campo. */
export const falta = (fila, campo) => isCambiada(fila, CAMPOS) && !fila[campo];

/** "104001 - Edificios y casas (Edificaciones)". */
export const escribirTipo = ({ codigo, nombre, grupo }) => `${codigo} - ${nombre}${grupo ? ` (${grupo})` : ""}`;

export const ACTIVO = {
    api: server(page.screen.ruta), icono: "home", el: "el registro", plural: TIPO.toLowerCase(),
    vacio: () => ({ tipo: "", filas: [filaVacia([])] }),
    desdeServidor: ({ tipo, filas }) => ({ tipo, filas: filas.map((fila) => filaGuardada({ ...fila, ...deCada((key) => escogida(fila[key])) }, CAMPOS)) }),
    paraServidor: ({ tipo, filas }) => ({ tipo, filas: JSON.stringify(filas.map((fila) => paraEnviar(fila, CAMPOS))) }),
    faltantesDe: ({ tipo, filas }) => faltantes([
        ["tipo", "Escoja el tipo de activo", tipo === ""],
        ["filas", "Complete los datos de cada fila o quítela.", filas.some((fila) => CAMPOS.some((campo) => falta(fila, campo)))],
        ["filas", "Agregue al menos una fila de cuentas.", filas.length === 0],
    ]),
};
