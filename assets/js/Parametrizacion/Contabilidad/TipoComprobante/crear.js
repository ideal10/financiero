/** Parametrización > Contabilidad > Tipo Comprobantes: Crear (docs/es/contabilidad/parametros-tipos-comprobantes.md). */
import { montarCrear } from "../../Nomina/comun/pantallas.js";
import { FormularioTipo } from "./formulario.js";
import { TIPO } from "./tipo.js";

montarCrear(TIPO, { Formulario: FormularioTipo, nota: "También se crea el que lo reversa, con el mismo código más 2000: el 90 se reversa con el 2090. Los campos con * son obligatorios." });
