/** Contabilidad > Estado de comprobantes > Cabeceras repetidas (docs/es/contabilidad/chequeos-comprobantes.md). */
import { montarEstructura } from "./comun/informe.js";

montarEstructura({
    controlador: "CabecerasRepetidas",
    columnas: [{ key: "concept", label: "Objeto" }],
    vacio: "No hay comprobantes con cabeceras repetidas en el periodo.",
    nombre: ["cabecera", "cabeceras"],
    isReflejable: false,
});
