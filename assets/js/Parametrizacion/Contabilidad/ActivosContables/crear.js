/** Programación contable > Activos fijos: Crear (docs/es/contabilidad/programacion-contable.md). */
import { montarCrear } from "../../Nomina/comun/pantallas.js";
import { ACTIVO, TIPO } from "./activo.js";
import { FormularioActivo } from "./formulario.js";

montarCrear(ACTIVO, { Formulario: FormularioActivo, nota: `${TIPO}. Cada tipo de activo tiene un solo registro, con las cuentas de todos sus centros de costo. Los campos con * son obligatorios.` });
