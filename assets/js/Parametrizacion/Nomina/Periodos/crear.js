/** Parametrización > Nómina > Periodos: Crear (docs/es/gestion-humana/periodos.md). */
import { montarCrear } from "../comun/pantallas.js";
import { FormularioPeriodo } from "./formulario.js";
import { PERIODO } from "./periodo.js";

montarCrear(PERIODO, { Formulario: FormularioPeriodo, nota: "Los días dividen el salario para saber cuánto vale uno. Después, el periodo se escoge en cada contrato." });
