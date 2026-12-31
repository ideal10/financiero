/** Información Exógena > Configurar formatos: Ver, y Editar para quien tiene permiso (docs/es/contabilidad/informacion-exogena.md). */
import { montarVer } from "../../../../Parametrizacion/Nomina/comun/pantallas.js";
import { FORMATO } from "./formato.js";
import { FormularioFormato } from "./formulario.js";

/** Lo mismo que dice Buscar. */
function estadoDe({ anomalias }) {
    if (anomalias.length === 0) {
        return { label: "Completo", tone: "success" };
    }
    return anomalias.some(({ error }) => error) ? { label: "Con error", tone: "danger" } : { label: "Por revisar", tone: "warning" };
}

montarVer(FORMATO, {
    Formulario: FormularioFormato,
    nota: "Lo que guarde se usa la próxima vez que genere el informe.",
    notaLectura: "Solo consulta: no tiene permiso para actualizar.",
    datos: ({ nombre }) => [{ label: "Nombre", value: nombre || "Ya no está en el catálogo", wide: true }],
    etiqueta: "Formato",
    estadoDe,
});
