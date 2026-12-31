/** Programación contable > Conceptos contables de un tipo: Crear (docs/es/contabilidad/programacion-contable.md). */
import { montarCrear } from "../../Nomina/comun/pantallas.js";
import { CONCEPTO, TIPO, isPresupuesto } from "./concepto.js";
import { FormularioConcepto } from "./formulario.js";

montarCrear(CONCEPTO, {
    Formulario: FormularioConcepto,
    nota: `${TIPO}. El código se asigna al guardar. ${isPresupuesto ? "Agregue primero las cuentas crédito: cada débito se asocia a una de ellas. " : ""}Los campos con * son obligatorios.`,
});
