/** Exógena Tesorería > Columnas 2276: Ver, y Editar para quien tiene permiso (docs/es/contabilidad/exogena-tesoreria-formatos.md). */
import { montarVer } from "../../../../Parametrizacion/Nomina/comun/pantallas.js";
import { COLUMNA, eliminar } from "./columna.js";
import { FormularioColumna } from "./formulario.js";

montarVer(COLUMNA, {
    Formulario: FormularioColumna,
    nota: "Una inactiva no se ofrece en configuraciones nuevas; las guardadas no cambian.",
    notaLectura: "Solo consulta: no tiene permiso para actualizar.",
    datos: ({ codigo, nombre }) => [{ label: "Código", value: codigo }, { label: "Nombre", value: nombre, wide: true }],
    etiqueta: "Columna",
    acciones: { delete: { hacer: eliminar } },
});
