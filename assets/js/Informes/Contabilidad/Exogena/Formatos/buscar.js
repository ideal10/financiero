/** Información Exógena > Configurar formatos: Buscar (docs/es/contabilidad/informacion-exogena.md). */
import { montarBuscar } from "../comun/buscar.js";
import { LISTA } from "./formato.js";

montarBuscar({
    ...LISTA,
    columnas: [
        { key: "code", label: "Formato", align: "center", nowrap: true, fit: true },
        { key: "name", label: "Nombre" },
        { key: "columns", label: "Columnas visibles", align: "center", fit: true },
        { key: "accounts", label: "Cuentas", align: "center", fit: true },
    ],
});
