/** Exógena Tesorería > Columnas 2276: Buscar (docs/es/contabilidad/exogena-tesoreria-formatos.md). */
import { montarBuscar } from "../../Exogena/comun/buscar.js";
import { LISTA } from "./columna.js";

montarBuscar({
    ...LISTA,
    columnas: [
        { key: "id", label: "Id", align: "center", fit: true },
        { key: "code", label: "Código", align: "center", nowrap: true, fit: true },
        { key: "name", label: "Nombre" },
    ],
});
