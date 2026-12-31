/** Exógena Tesorería > Formatos 1001, 1009 y 2276: Crear, que genera las líneas de un año y las guarda (docs/es/contabilidad/exogena-tesoreria-formatos.md). */
import { montarCrear } from "../../../../Parametrizacion/Nomina/comun/pantallas.js";
import { DOCUMENTO, abrirArchivo, isGenerado } from "./formato.js";
import { FormularioDocumento } from "./formulario.js";

const isVisible = ({ form }) => isGenerado(form) && form.conceptos.length > 0;

montarCrear(DOCUMENTO, {
    Formulario: FormularioDocumento,
    nota: "Genere las líneas del año desde Tesorería, escriba el código de las que lo necesiten y guarde.",
    acciones: {
        pdf: { isVisible, hacer: ({ form }) => abrirArchivo("pdf", { vigencia: form.generada, fecha: (form.fecha ?? "").split("-").reverse().join("/") }) },
        csv: { isVisible, hacer: ({ form }) => abrirArchivo("csv", { vigencia: form.generada }) },
    },
});
