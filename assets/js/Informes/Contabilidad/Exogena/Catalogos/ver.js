/** Información Exógena > Formatos, Conceptos y Columnas calculadas: Ver, y Editar para quien tiene permiso (docs/es/contabilidad/informacion-exogena.md). */
import { montarVer } from "../../../../Parametrizacion/Nomina/comun/pantallas.js";
import { CATALOGO, isColumna, isConcepto } from "./catalogo.js";
import { FormularioCatalogo } from "./formulario.js";

montarVer(CATALOGO, {
    Formulario: FormularioCatalogo,
    nota: "Uno inactivo no se ofrece en configuraciones nuevas; las guardadas no cambian.",
    notaLectura: "Solo consulta: no tiene permiso para actualizar.",
    datos: ({ format, concept, name, used }) => [
        ...(isColumna ? [] : [{ label: "Formato", value: format }]),
        ...(isConcepto ? [{ label: "Concepto", value: concept }] : []),
        { label: "Nombre", value: name, wide: true },
        { label: "Uso", value: used ? "En uso" : "Sin usar" },
    ],
    etiqueta: "Registro",
});
