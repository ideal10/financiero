/** Parametrización > Nómina > Variables de descuentos: Crear (docs/es/gestion-humana/variables-descuentos.md). */
import { montarCrear } from "../comun/pantallas.js";
import { DESCUENTO } from "./descuento.js";
import { FormularioDescuento } from "./formulario.js";

montarCrear(DESCUENTO, { Formulario: FormularioDescuento, nota: "Es un descuento para pagarle a un tercero: una libranza, un embargo, una cuota sindical. Los campos con * son obligatorios." });
