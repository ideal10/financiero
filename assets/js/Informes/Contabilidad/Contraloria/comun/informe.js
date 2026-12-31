/** Lo que comparten los informes para la Contraloría (docs/es/contabilidad/informes-contraloria.md). */
import { page, server } from "../../../../stylebook/index.js";
import { pedidos } from "../../../../Contabilidad/Reportes/comun/reporte.js";
import { valor } from "../../comun/informe.js";

const { reactive } = Vue;

export const RUTA = "informes/contabilidad/informes-contraloria";

/** Las direcciones de esta pantalla. */
export const api = server(`${RUTA}/${page.screen.ruta}`);

export const COLUMNAS_BALANCE = [
    { key: "codigo", label: "Código", nowrap: true, fit: true },
    { key: "nombre", label: "Cuenta" },
    valor("saldo_anterior", "Saldo anterior"), valor("debitos", "Débito"), valor("creditos", "Crédito"), valor("saldo_final", "Saldo final"),
];

export const conRotulo = (totales) => ({ nombre: "Totales", ...totales });

/** Las cuentas mayores van en negrita. */
export const isMayor = ({ detalle }) => !detalle;

/** Los filtros y lo demás de un informe entre dos fechas. */
export function entreFechas() {
    const filtros = reactive({ fecha: pedidos.get("fecha") ?? "", fecha2: pedidos.get("fecha2") ?? "" });

    return {
        api, base: RUTA, filtros,
        obligatorios: { fecha: "Escoja la fecha inicial", fecha2: "Escoja la fecha final" },
        pendiente: "Escoja las fechas y genere el informe.",
    };
}
