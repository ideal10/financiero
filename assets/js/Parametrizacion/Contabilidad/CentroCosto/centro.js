/** Los centros de costo: sus datos y lo que hace falta para guardar. Reglas: docs/es/contabilidad/parametros-centro-costo.md; las revisa CentroCosto::fromInput(). */
import { server } from "../../../stylebook/index.js";
import { faltantes } from "../../Nomina/comun/guardar.js";
import { escogida } from "../comun/cuentas.js";

export const TIPOS = [{ value: "S", label: "Entidad" }, { value: "N", label: "Externo" }];

export const nombreTipo = (tipo) => TIPOS.find(({ value }) => value === tipo)?.label ?? "Sin definir";

export const CENTRO = {
    api: server("parametrizacion/contabilidad/centro-costo"), conCero: true, icono: "building", el: "el centro de costo", plural: "centros de costo",
    vacio: () => ({ codigo: "", nombre: "", tipo: "", cuenta: null }),
    desdeServidor: ({ codigo, nombre, tipo, cuenta }) => ({ codigo, nombre, tipo, cuenta: escogida(cuenta) }),
    paraServidor: (form) => ({ ...form, cuenta: form.cuenta?.code }),
    faltantesDe: ({ codigo, nombre, tipo }) => faltantes([
        ["codigo", "Escriba un número del 01 al 99", !/^\d{1,2}$/.test(codigo.trim())],
        ["nombre", "Escriba el nombre", nombre.trim() === ""],
        ["tipo", "Escoja de quién es", tipo === ""],
    ]),
};
