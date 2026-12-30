/** Parametrización > Nómina > Periodos: Ver, y Editar para quien tiene permiso (docs/es/gestion-humana/periodos.md). */
import { montarVer } from "../comun/pantallas.js";
import { FormularioPeriodo } from "./formulario.js";
import { PERIODO } from "./periodo.js";

montarVer(PERIODO, {
    Formulario: FormularioPeriodo,
    nota: "Cambiar los días afecta las liquidaciones nuevas de los contratos que tienen este periodo. No se inactiva el que está en uso.",
    notaLectura: "Solo puede consultar el periodo.",
    datos: ({ nombre }, usos) => [{ label: "Nombre", value: nombre }, { label: "En uso", value: usos || "No" }],
});
