/** Los periodos de pago: sus datos y lo que hace falta para guardar. Reglas: docs/es/gestion-humana/periodos.md; las revisa PeriodoPago::fromInput(). */
import { server } from "../../../stylebook/index.js";
import { faltantes } from "../comun/guardar.js";

export const PERIODO = {
    api: server("parametrizacion/nomina/periodos"),
    el: "el periodo", plural: "periodos", icono: "clock",
    vacio: () => ({ nombre: "", dias: "" }),
    desdeServidor: ({ nombre, dias }) => ({ nombre, dias: Number(dias) }),
    paraServidor: (form) => ({ ...form }),
    faltantesDe: (form) => faltantes([
        ["nombre", "Escriba el nombre", form.nombre.trim() === ""],
        ["dias", "Debe ser mayor que cero", !(Number(form.dias) > 0)],
    ]),
};
