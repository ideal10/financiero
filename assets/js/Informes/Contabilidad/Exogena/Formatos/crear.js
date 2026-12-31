/** Información Exógena > Configurar formatos: Crear (docs/es/contabilidad/informacion-exogena.md). */
import { montarCrear } from "../../../../Parametrizacion/Nomina/comun/pantallas.js";
import { faltantes } from "../../../../Parametrizacion/Nomina/comun/guardar.js";
import { FORMATO } from "./formato.js";
import { FormularioFormato } from "./formulario.js";

montarCrear({
    ...FORMATO,
    faltantesDe: (form) => ({ ...faltantes([["formato", "Escoja el formato", form.formato === ""]]), ...FORMATO.faltantesDe(form) }),
}, { Formulario: FormularioFormato, nota: "Escoja el formato, marque sus columnas y diga en cuál suma cada cuenta. Solo aparecen los formatos sin configurar." });
