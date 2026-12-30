/** Parametrización > Nómina > Variables de pago: Ver, y Editar para quien tiene permiso (docs/es/gestion-humana/variables-pago.md). */
import { montarVer } from "../comun/pantallas.js";
import { ConceptosPago, FormularioPago } from "./formulario.js";
import { PAGO } from "./pago.js";

montarVer(PAGO, {
    Formulario: FormularioPago,
    Lateral: ConceptosPago,
    nota: "Lo que guarde se usa en las liquidaciones nuevas; las guardadas no cambian. No se inactiva la que está en Parámetros de nómina.",
    notaLectura: "Solo puede consultar la variable de pago.",
    datos: ({ nombre }, usos) => [{ label: "Nombre", value: nombre }, { label: "En parámetros de nómina", value: usos.join(", ") || "No está" }],
});
