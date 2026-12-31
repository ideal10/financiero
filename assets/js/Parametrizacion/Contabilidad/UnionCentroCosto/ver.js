/** Parametrización > Contabilidad > Union Centro Costos y Presupuesto: una sola pantalla, porque es una sola lista (docs/es/contabilidad/parametros-union-centro-costo.md). */
import { montarVer } from "../../Nomina/comun/pantallas.js";
import { FormularioUnion } from "./formulario.js";
import { UNION } from "./union.js";

montarVer(UNION, {
    Formulario: FormularioUnion,
    nota: "Diga con qué centro de costo va cada sección presupuestal. Si una tiene varios, los procesos que necesitan uno solo toman el primero de la lista; los nuevos quedan al final.",
    notaLectura: "Solo puede consultar las uniones.",
    etiqueta: null,
});
