/** Los parámetros de nómina: sus datos y lo que hace falta para guardar. Reglas: docs/es/gestion-humana/parametros-nomina.md; las revisa ParametrosNomina::fromInput(). */
import { server } from "../../../stylebook/index.js";
import { faltantes } from "../comun/guardar.js";

/** El nombre, la lista y la norma de cada campo los da el servidor (ParametrosNomina::formulario()). */
export const PAGOS = [
    { titulo: "Pagos", campos: ["sueldo", "alimentacion", "transporte", "aprendiz", "interes_cesantias"] },
    { titulo: "Retroactivos", campos: ["sueldo_retroactivo", "alimentacion_retroactivo", "transporte_retroactivo"] },
    { titulo: "Retención en la fuente", campos: ["retencion"] },
];

export const APORTES = [
    { titulo: "Seguridad social", campos: ["salud_empleador", "salud_empleado", "pension_empleador", "pension_empleado", "arl"] },
    { titulo: "Parafiscales y cesantías", campos: ["caja", "icbf", "sena", "esap", "instituto", "cesantias"] },
];

export const PARAMETROS = {
    api: server("parametrizacion/nomina/parametros"),
    icono: "settings",
    vacio: () => ({}),
    desdeServidor: (registro) => ({ ...registro, aprueba: registro.aprueba.code ? registro.aprueba : null }),
    paraServidor: (form) => ({ ...form, aprueba: form.aprueba?.code }),
    faltantesDe: (form) => faltantes([["sueldo", "Escoja la variable del sueldo", form.sueldo === ""]]),
};
