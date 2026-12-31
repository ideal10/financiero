/** Las categorías de comprobantes: sus datos y lo que hace falta para guardar. Reglas: docs/es/contabilidad/parametros-categorias-comprobantes.md; las revisa CategoriaRecorder. */
import { server } from "../../../stylebook/index.js";
import { faltantes } from "../../Nomina/comun/guardar.js";

export const CATEGORIA = {
    api: server("parametrizacion/contabilidad/categorias-comprobantes"), icono: "folder", el: "la categoría", plural: "categorías de comprobantes", femenino: true,
    vacio: () => ({ nombre: "" }),
    desdeServidor: ({ nombre }) => ({ nombre }),
    paraServidor: ({ nombre }) => ({ nombre }),
    faltantesDe: ({ nombre }) => faltantes([["nombre", "Escriba el nombre", nombre.trim() === ""]]),
};
