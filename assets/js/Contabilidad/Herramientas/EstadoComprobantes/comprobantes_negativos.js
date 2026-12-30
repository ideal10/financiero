/** Contabilidad > Estado de comprobantes > Comprobantes negativos (docs/es/contabilidad/chequeos-comprobantes.md). */
import { montarEstructura } from "./comun/informe.js";

montarEstructura({
    controlador: "ComprobantesNegativos",
    columnas: [{ key: "account", label: "Cuenta" }],
    vacio: "No hay comprobantes negativos en el periodo.",
    nombre: ["movimiento", "movimientos"],
});
