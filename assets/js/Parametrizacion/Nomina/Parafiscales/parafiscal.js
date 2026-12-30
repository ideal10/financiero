/** Los parafiscales: sus datos y lo que hace falta para guardar. Reglas: docs/es/gestion-humana/parafiscales.md; las revisa Parafiscal::fromInput(). */
import { server } from "../../../stylebook/index.js";
import { nuevaFila, sinId } from "../comun/filas.js";
import { faltantes } from "../comun/guardar.js";

export const TIPOS = [{ value: "A", label: "Aporte" }, { value: "D", label: "Descuento" }];

export const CONCEPTOS = [
    { campo: "funcionamiento", nombre: "Funcionamiento", requerido: true },
    { campo: "temp_funcionamiento", nombre: "Temporal funcionamiento", requerido: true },
    { campo: "inversion", nombre: "Inversión", requerido: true },
    { campo: "temp_inversion", nombre: "Inversión temporal", requerido: true },
    { campo: "comercio", nombre: "Gastos de comercialización", requerido: false },
    { campo: "temp_comercio", nombre: "Temporal gastos de comercialización", requerido: false },
];

export const lineaVacia = (sector) => nuevaFila({ sector, ...Object.fromEntries(CONCEPTOS.map(({ campo }) => [campo, ""])) });

export const PARAFISCAL = {
    api: server("parametrizacion/nomina/parafiscales"),
    el: "el parafiscal", plural: "parafiscales", icono: "shield",
    vacio: () => ({ nombre: "", tipo: "", porcentaje: null, lineas: [lineaVacia("N/A")] }),
    desdeServidor: ({ nombre, tipo, porcentaje, lineas }) => ({ nombre, tipo, porcentaje: Number(porcentaje), lineas: lineas.map(nuevaFila) }),
    paraServidor: (form) => ({ ...form, lineas: JSON.stringify(form.lineas.map(sinId)) }),
    faltantesDe: (form) => faltantes([
        ["nombre", "Escriba el nombre", form.nombre.trim() === ""],
        ["tipo", "Escoja si es un aporte o un descuento", form.tipo === ""],
        ["porcentaje", "Debe ser de 0 a 100", form.porcentaje === null || form.porcentaje > 100],
        ["lineas", "Escoja los conceptos obligatorios de cada sector.", !form.lineas.length || form.lineas.some((linea) => CONCEPTOS.some(({ campo, requerido }) => requerido && linea[campo] === ""))],
    ]),
};
