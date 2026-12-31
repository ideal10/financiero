/** Los tipos de comprobante: sus datos y lo que hace falta para guardar. Reglas: docs/es/contabilidad/parametros-tipos-comprobantes.md; las revisa TipoComprobante::fromInput(). */
import { server } from "../../../stylebook/index.js";
import { faltantes } from "../../Nomina/comun/guardar.js";

/** Desde este código, el tipo reversa a otro (TipoComprobante::REVERSIONES). */
const REVERSIONES = 2000;

export const isReversion = (codigo) => Number(codigo) >= REVERSIONES;

export const TIPO = {
    api: server("parametrizacion/contabilidad/tipos-comprobantes"), icono: "document", el: "el tipo de comprobante", plural: "tipos de comprobante",
    vacio: () => ({ codigo: "", nombre: "", categoria: "", movimiento: "" }),
    desdeServidor: ({ codigo, nombre, categoria, movimiento }) => ({ codigo, nombre, categoria, movimiento }),
    paraServidor: (form) => ({ ...form }),
    faltantesDe: ({ codigo, nombre, categoria, movimiento }) => faltantes([
        ["codigo", `Escriba un número del 1 al ${REVERSIONES - 1}`, !/^\d{1,4}$/.test(codigo.trim())],
        ["nombre", "Escriba el nombre", nombre.trim() === ""],
        ["categoria", "Escoja la categoría", categoria === ""],
        ["movimiento", "Escoja el movimiento", movimiento === ""],
    ]),
};
