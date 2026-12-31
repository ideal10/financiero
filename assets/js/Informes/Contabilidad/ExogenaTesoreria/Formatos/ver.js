/** Exógena Tesorería > Formatos 1001, 1009 y 2276: Ver, y cambiar los códigos para quien tiene permiso (docs/es/contabilidad/exogena-tesoreria-formatos.md). */
import { formatDate } from "../../../../stylebook/index.js";
import { montarVer } from "../../../../Parametrizacion/Nomina/comun/pantallas.js";
import { DOCUMENTO, abrirArchivo, estadoDe } from "./formato.js";
import { FormularioDocumento } from "./formulario.js";

montarVer(DOCUMENTO, {
    Formulario: FormularioDocumento,
    nota: "Puede cambiar el código de las líneas y guardar. Lo demás queda como se generó.",
    notaLectura: "Solo consulta: no tiene permiso para actualizar.",
    datos: ({ fecha, vigencia, descripcion }) => [
        { label: "Fecha", value: formatDate(fecha) },
        { label: "Vigencia", value: vigencia },
        { label: "Concepto", value: descripcion, wide: true },
    ],
    etiqueta: "Documento",
    estadoDe,
    acciones: {
        pdf: { hacer: ({ id }) => abrirArchivo("pdf", { id }) },
        excel: { hacer: ({ id }) => abrirArchivo("excel", { id }) },
    },
});
