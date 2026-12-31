/** Con qué sección presupuestal va cada centro de costo. Reglas: docs/es/contabilidad/parametros-union-centro-costo.md; las revisa UnionRecorder. */
import { server } from "../../../stylebook/index.js";
import { nuevaFila, sinId } from "../../Nomina/comun/filas.js";
import { faltantes } from "../../Nomina/comun/guardar.js";

export const unionVacia = () => nuevaFila({ seccion: "", centro: "" });

/** Otra fila antes tiene lo mismo. */
export const isRepetida = (uniones, { id, seccion, centro }) => seccion !== "" && centro !== "" && uniones.find((otra) => otra.seccion === seccion && otra.centro === centro).id !== id;

export const UNION = {
    api: server("parametrizacion/contabilidad/union-centro-costo"),
    icono: "link",
    vacio: () => ({ uniones: [] }),
    desdeServidor: ({ uniones }) => ({ uniones: uniones.map(({ seccion, centro }) => nuevaFila({ seccion, centro })) }),
    paraServidor: ({ uniones }) => ({ uniones: JSON.stringify(uniones.map(sinId)) }),
    faltantesDe: ({ uniones }) => faltantes([
        ["uniones", "Hay filas repetidas. Quite una.", uniones.some((union) => isRepetida(uniones, union))],
        ["uniones", "Complete cada fila o quítela.", uniones.some(({ seccion, centro }) => !seccion || !centro)],
    ]),
};
