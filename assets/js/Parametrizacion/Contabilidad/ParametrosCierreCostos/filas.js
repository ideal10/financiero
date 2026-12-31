/** Qué cuentas de costos se cierran, contra cuál y a dónde pasa el resultado. Reglas: docs/es/contabilidad/parametros-cierre-costos.md; las revisa ParametrosCierreCostos::guardar(). */
import { server } from "../../../stylebook/index.js";
import { nuevaFila } from "../../Nomina/comun/filas.js";
import { faltantes } from "../../Nomina/comun/guardar.js";
import { escogida } from "../comun/cuentas.js";

/** Las tres cuentas de una fila. */
export const CUENTAS = [
    { key: "cerrar", label: "Cuenta a cerrar" },
    { key: "cierre", label: "Cuenta de cierre" },
    { key: "traslado", label: "Cuenta de traslado" },
];

const deCada = (dato) => Object.fromEntries(CUENTAS.map(({ key }) => [key, dato(key)]));

export const filaVacia = () => nuevaFila(deCada(() => null));

export const CIERRE_COSTOS = {
    api: server("parametrizacion/contabilidad/parametros-cierre-costos"),
    icono: "settings",
    vacio: () => ({ filas: [] }),
    desdeServidor: ({ filas }) => ({ filas: filas.map((fila) => nuevaFila(deCada((key) => escogida(fila[key])))) }),
    paraServidor: ({ filas }) => ({ filas: JSON.stringify(filas.map((fila) => deCada((key) => fila[key]?.code ?? ""))) }),
    faltantesDe: ({ filas }) => faltantes([["filas", "Complete cada fila o quítela.", filas.some((fila) => CUENTAS.some(({ key }) => !fila[key]))]]),
};
