/** Contabilidad > Estado de comprobantes > Cuentas no existentes en el catálogo (docs/es/contabilidad/chequeos-comprobantes.md). */
import { montarEstructura } from "./comun/informe.js";

montarEstructura({
    controlador: "CuentasNoExistentes",
    columnas: [{ key: "account", label: "Cuenta" }],
    vacio: "No hay comprobantes con cuentas no existentes en el periodo.",
    nombre: ["movimiento", "movimientos"],
});
