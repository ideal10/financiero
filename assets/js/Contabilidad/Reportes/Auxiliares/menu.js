/** Contabilidad > Reportes > Auxiliares: the reports of the option, in groups. */
import { montarMenu, reporte } from "../comun/menu_reportes.js";

montarMenu("Auxiliares de Contabilidad", [
    {
        titulo: "Por cuenta",
        reportes: [
            reporte("auxiliar-cuenta", "Auxiliar por cuenta", "book", "Los movimientos de una cuenta, con su saldo línea a línea."),
            reporte("auxiliar-cuentas", "Auxiliar de varias cuentas", "list", "Los movimientos de un rango de cuentas, cuenta por cuenta."),
            reporte("auxiliar-cuenta-tercero", "Auxiliar por cuenta y tercero", "grid", "El saldo de cada tercero en un rango de cuentas."),
        ],
    },
    {
        titulo: "Por tercero",
        reportes: [
            reporte("auxiliar-tercero", "Auxiliar por tercero", "user", "Los movimientos de un tercero en todas las cuentas."),
            reporte("auxiliar-tercero-cuenta", "Auxiliar por tercero y cuenta", "document", "Los movimientos de un tercero en un rango de cuentas."),
        ],
    },
    {
        titulo: "Del periodo",
        reportes: [
            reporte("movimientos-periodo", "Movimientos por periodo", "calendar", "Todas las líneas de los comprobantes entre dos fechas."),
            reporte("balance-prueba-terceros", "Balance de prueba por tercero", "users", "Los saldos de las cuentas, con los terceros de cada una."),
        ],
    },
]);
