/** Parametrización > Nómina > Parafiscales: Crear (docs/es/gestion-humana/parafiscales.md). */
import { montarCrear } from "../comun/pantallas.js";
import { FormularioParafiscal } from "./formulario.js";
import { PARAFISCAL } from "./parafiscal.js";

montarCrear(PARAFISCAL, { Formulario: FormularioParafiscal, nota: "Escriba el porcentaje y escoja los conceptos contables de cada sector. Los campos con * son obligatorios." });
