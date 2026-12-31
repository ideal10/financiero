/**
 * Los conceptos contables de un tipo: sus datos y lo que hace falta para guardar. Todos los tipos
 * son la misma pantalla; el servidor dice cuál es y qué lleva (page.screen).
 * Reglas: docs/es/contabilidad/programacion-contable.md; las revisa ConceptoRecorder.
 */
import { page, server } from "../../../stylebook/index.js";
import { nuevaFila } from "../../Nomina/comun/filas.js";
import { faltantes } from "../../Nomina/comun/guardar.js";
import { escogida } from "../comun/cuentas.js";
import { fechaPropuesta, filaGuardada, isCambiada, paraEnviar } from "../comun/filas_vigentes.js";

export const { ruta: RUTA, tipo: TIPO, conPorcentaje, conDestino, isPresupuesto, exigeCuentas } = page.screen;

export const DEBITO = "D";
export const CREDITO = "C";
export const LADOS = [{ value: DEBITO, label: "Débito" }, { value: CREDITO, label: "Crédito" }];

const CAMPOS = ["fecha", "lado", "cuenta", "centro", "destino", "asociada"];

/** Los créditos de presupuesto siempre se han guardado en este centro de costo. */
const CENTRO_CREDITO = "01";

export const lineaVacia = (filas, lado = "") => nuevaFila({
    linea: 0, fecha: fechaPropuesta(filas), lado, cuenta: null, destino: "", asociada: "",
    centro: isPresupuesto && lado === CREDITO ? CENTRO_CREDITO : filas.at(-1)?.centro ?? "",
});

/** El destino y la cuenta asociada van juntos: en presupuesto siempre, en nómina solo si se llena uno. */
export const pideDestino = ({ lado, destino, asociada }) => conDestino && lado === DEBITO && (isPresupuesto || destino !== "" || asociada !== "");

/** Si a una fila nueva o cambiada le falta ese campo. */
export function falta(fila, campo) {
    if (!isCambiada(fila, CAMPOS)) {
        return false;
    }
    return ["destino", "asociada"].includes(campo) ? pideDestino(fila) && fila[campo] === "" : !fila[campo];
}

const hay = (filas, lado) => filas.some((fila) => fila.lado === lado);

export const CONCEPTO = {
    api: server(RUTA), icono: "book", el: "el concepto", plural: `conceptos contables: ${TIPO}`,
    vacio: () => ({ nombre: "", porcentaje: "", filas: [] }),
    desdeServidor: ({ nombre, porcentaje, filas }) => ({ nombre, porcentaje, filas: filas.map((fila) => filaGuardada({ ...fila, cuenta: escogida(fila.cuenta) }, CAMPOS)) }),
    paraServidor: ({ nombre, porcentaje, filas }) => ({ nombre, porcentaje, filas: JSON.stringify(filas.map((fila) => paraEnviar(fila, CAMPOS))) }),
    faltantesDe: ({ nombre, porcentaje, filas }) => faltantes([
        ["nombre", "Escriba el nombre", nombre.trim() === ""],
        ["porcentaje", "Escriba el porcentaje", conPorcentaje && String(porcentaje).trim() === ""],
        ["filas", "Complete los datos de cada fila o quítela.", filas.some((fila) => CAMPOS.some((campo) => falta(fila, campo)))],
        ["filas", "Agregue al menos una cuenta débito y una crédito.", isPresupuesto && !(hay(filas, DEBITO) && hay(filas, CREDITO))],
        ["filas", "Agregue al menos una cuenta.", exigeCuentas && filas.length === 0],
    ]),
};
