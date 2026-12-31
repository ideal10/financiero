/** Parametrización > Contabilidad > Centro Costos: Crear (docs/es/contabilidad/parametros-centro-costo.md). */
import { montarCrear } from "../../Nomina/comun/pantallas.js";
import { CENTRO } from "./centro.js";
import { FormularioCentro } from "./formulario.js";

montarCrear(CENTRO, { Formulario: FormularioCentro, nota: "Los campos con * son obligatorios." });
