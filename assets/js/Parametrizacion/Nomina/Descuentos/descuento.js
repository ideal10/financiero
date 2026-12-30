/** Las variables de descuentos: sus datos y lo que hace falta para guardar. Reglas: docs/es/gestion-humana/variables-descuentos.md; las revisa VariableDescuento::fromInput(). */
import { server } from "../../../stylebook/index.js";
import { nuevaFila, sinId } from "../comun/filas.js";
import { faltantes } from "../comun/guardar.js";

/** ClaseDescuento: de ella depende el límite. */
export const CLASES = [{ value: "L", label: "Libranza" }, { value: "E", label: "Embargo" }, { value: "O", label: "Otro" }];

export const NATURALEZAS = [{ value: "C", label: "Crédito" }, { value: "D", label: "Débito" }];

export const cuentaVacia = () => nuevaFila({ fecha: "", cuenta: null, naturaleza: "C" });

export const creditosDe = (cuentas) => cuentas.filter(({ naturaleza }) => naturaleza === "C").length;

const escogido = (dato) => (dato.code ? dato : null);

export const DESCUENTO = {
    api: server("parametrizacion/nomina/descuentos"),
    el: "la variable de descuento", plural: "variables de descuentos", icono: "calculator", femenino: true,
    vacio: () => ({ nombre: "", clase: "", beneficiario: null, cuentas: [cuentaVacia()] }),
    desdeServidor: ({ nombre, clase, tercero, cuentas }) => ({
        nombre, clase, beneficiario: escogido(tercero), cuentas: cuentas.map((linea) => nuevaFila({ ...linea, cuenta: escogido(linea.cuenta) })),
    }),
    paraServidor: (form) => ({
        nombre: form.nombre, clase: form.clase, beneficiario: form.beneficiario?.code,
        cuentas: JSON.stringify(form.cuentas.map((linea) => ({ ...sinId(linea), cuenta: linea.cuenta?.code }))),
    }),
    faltantesDe: (form) => faltantes([
        ["nombre", "Escriba el nombre", form.nombre.trim() === ""],
        ["clase", "Escoja la clase", form.clase === ""],
        ["beneficiario", "Escoja el tercero al que se le paga", !form.beneficiario],
        ["cuentas", "Agregue al menos una cuenta crédito: con ella se contabiliza el descuento.", creditosDe(form.cuentas) === 0],
        ["cuentas", "Escoja la cuenta contable de cada fila.", form.cuentas.some(({ cuenta }) => !cuenta)],
    ]),
};
