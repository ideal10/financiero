/** CHIP > Validar cuentas CGN (docs/es/contabilidad/chip-parametros.md). */
import { mountScreen } from "../../../stylebook/index.js";
import { COLUMNAS_CUENTA, InformeChip, valor } from "./comun/informe.js";

const COLUMNAS_BALANCE = [...COLUMNAS_CUENTA, valor("opening", "Saldo anterior"), valor("debit", "Débito"), valor("credit", "Crédito"), valor("closing", "Saldo final")];

mountScreen({
    components: { InformeChip },
    setup: () => ({
        vista: Vue.ref("balance"),
        informe: {
            notas: {
                inicial: "El balance de prueba del periodo a seis dígitos, y las cuentas que no están en el catálogo de la CGN.",
                generado: "Las cuentas inexistentes se corrigen en el catálogo de cuentas, o cargando el de la CGN.",
            },
            conEntidad: true,
            leer: ({ lines: lineas, totals, missing: faltantes }) => ({ lineas, totales: { name: "Totales", ...totals }, faltantes }),
            negrita: ({ detail }) => detail === false,
            vistas: [
                { clave: "balance", nombre: "Balance de prueba", columnas: () => COLUMNAS_BALANCE, filas: ({ lineas }) => lineas, totales: ({ totales }) => totales, vacio: "No hay saldos ni movimientos en el periodo." },
                { clave: "faltantes", nombre: "Cuentas inexistentes en la CGN", columnas: () => COLUMNAS_CUENTA, filas: ({ faltantes }) => faltantes, vacio: "Todas las cuentas están en el catálogo de la CGN." },
            ],
        },
    }),
    template: `<informe-chip v-bind="informe" v-model:vista="vista" />`,
});
