/** Información Exógena > Configurar conceptos: Crear (docs/es/contabilidad/informacion-exogena.md). */
import { montarCrear } from "../../../../Parametrizacion/Nomina/comun/pantallas.js";
import { CONCEPTO } from "./concepto.js";
import { FormularioConcepto } from "./formulario.js";

montarCrear(CONCEPTO, { Formulario: FormularioConcepto, nota: "Escoja el concepto y agregue las cuentas con las que se reporta. Los campos con * son obligatorios." });
