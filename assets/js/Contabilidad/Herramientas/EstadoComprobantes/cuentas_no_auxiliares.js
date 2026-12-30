/** Contabilidad > Estado de comprobantes > Cuentas no auxiliares (docs/es/contabilidad/chequeos-comprobantes.md). */
import { montarEstructura, valor } from "./comun/informe.js";

montarEstructura({
    controlador: "CuentasNoAuxiliares",
    columnas: [{ key: "account", label: "Cuenta", fit: true }, valor("debit", "Débito"), valor("credit", "Crédito")],
    vacio: "No hay comprobantes con cuentas no auxiliares en el periodo.",
    nombre: ["movimiento", "movimientos"],
    totales: ({ debit, credit }) => ({ account: "Total", debit, credit }),
});
