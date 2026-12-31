/** Información Exógena > Configurar conceptos: Ver, y Editar para quien tiene permiso (docs/es/contabilidad/informacion-exogena.md). */
import { formatDate } from "../../../../stylebook/index.js";
import { montarVer } from "../../../../Parametrizacion/Nomina/comun/pantallas.js";
import { CONCEPTO } from "./concepto.js";
import { FormularioConcepto } from "./formulario.js";

montarVer(CONCEPTO, {
    Formulario: FormularioConcepto,
    nota: "Si cambia las cuentas, revise y guarde también el formato: el informe usa las que tenía al guardarlo.",
    notaLectura: "Solo consulta: no tiene permiso para actualizar.",
    datos: ({ format, concept, name, date }) => [
        { label: "Formato", value: format },
        { label: "Concepto", value: concept },
        { label: "Nombre", value: name || "Ya no está en el catálogo", wide: true },
        { label: "Creado", value: date ? formatDate(date) : "" },
    ],
    etiqueta: "Registro",
});
