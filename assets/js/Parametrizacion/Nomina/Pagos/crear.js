/** Parametrización > Nómina > Variables de pago: Crear (docs/es/gestion-humana/variables-pago.md). */
import { montarCrear } from "../comun/pantallas.js";
import { ConceptosPago, FormularioPago } from "./formulario.js";
import { PAGO } from "./pago.js";

montarCrear(PAGO, { Formulario: FormularioPago, Lateral: ConceptosPago, nota: "Diga sobre cuáles aportes cotiza el pago y a qué concepto contable va. Los campos con * son obligatorios." });
