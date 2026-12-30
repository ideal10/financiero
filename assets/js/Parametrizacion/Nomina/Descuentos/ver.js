/** Parametrización > Nómina > Variables de descuentos: Ver, y Editar para quien tiene permiso (docs/es/gestion-humana/variables-descuentos.md). */
import { montarVer } from "../comun/pantallas.js";
import { DESCUENTO } from "./descuento.js";
import { FormularioDescuento } from "./formulario.js";

montarVer(DESCUENTO, {
    Formulario: FormularioDescuento,
    nota: "Es un descuento para pagarle a un tercero. No se inactiva mientras haya cuotas sin pagar.",
    notaLectura: "Es un descuento para pagarle a un tercero. Solo puede consultarlo.",
    datos: ({ nombre }, usos) => [{ label: "Nombre", value: nombre }, { label: "Descuentos con cuotas sin pagar", value: usos }],
});
