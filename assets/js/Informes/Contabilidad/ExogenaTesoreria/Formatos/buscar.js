/** Exógena Tesorería > Formatos 1001, 1009 y 2276: Buscar (docs/es/contabilidad/exogena-tesoreria-formatos.md). */
import { montarBuscar } from "../../Exogena/comun/buscar.js";
import { LISTA, abrirArchivo, estadoDe } from "./formato.js";

montarBuscar({
    ...LISTA,
    ejemplo: "Número o concepto",
    conEstado: false,
    estadoDe,
    exportar: (texto) => abrirArchivo("listado-csv", { texto }),
    columnas: [
        { key: "id", label: "Número", align: "center", fit: true },
        { key: "descripcion", label: "Concepto" },
        { key: "vigencia", label: "Vigencia", align: "center", fit: true },
        { key: "fecha", label: "Fecha", format: "date", fit: true },
    ],
});
