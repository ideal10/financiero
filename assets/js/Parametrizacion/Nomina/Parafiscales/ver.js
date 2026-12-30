/** Parametrización > Nómina > Parafiscales: Ver, y Editar para quien tiene permiso (docs/es/gestion-humana/parafiscales.md). */
import { montarVer } from "../comun/pantallas.js";
import { FormularioParafiscal } from "./formulario.js";
import { PARAFISCAL } from "./parafiscal.js";

montarVer(PARAFISCAL, {
    Formulario: FormularioParafiscal,
    nota: "Lo que guarde se usa en las liquidaciones nuevas; las guardadas no cambian. No se inactiva el que está en Parámetros de nómina.",
    notaLectura: "Solo puede consultar el parafiscal.",
    datos: ({ nombre }, usos) => [{ label: "Nombre", value: nombre }, { label: "En parámetros de nómina", value: usos.join(", ") || "No está" }],
});
