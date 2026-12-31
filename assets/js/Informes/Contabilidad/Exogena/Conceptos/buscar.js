/** Información Exógena > Configurar conceptos: Buscar (docs/es/contabilidad/informacion-exogena.md). */
import { montarBuscar } from "../comun/buscar.js";
import { LISTA } from "./concepto.js";

montarBuscar({
    ...LISTA,
    conRevision: true,
    columnas: [
        { key: "format", label: "Formato", align: "center", nowrap: true, fit: true, format: (formato) => formato || "—" },
        { key: "concept", label: "Concepto", align: "center", nowrap: true, fit: true },
        { key: "name", label: "Nombre" },
        { key: "date", label: "Fecha", format: "date", fit: true },
        { key: "accounts", label: "Cuentas", align: "center", fit: true },
    ],
});
