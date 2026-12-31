/** CHIP > CGN2005_002 Operaciones recíprocas, automáticas y acumuladas (docs/es/contabilidad/chip-informes.md). */
import { mountScreen } from "../../../stylebook/index.js";
import { COLUMNAS_CUENTA, InformeChip, tabla, valor } from "./comun/informe.js";

/** De seis dígitos: las demás suman a las suyas y no llevan entidad. */
const isDetalle = ({ account }) => account.length === 6;

const leerLinea = ({ comprobante: account, nombre: name, tercero, saldo, saldo_chip: saldoChip, tipo }) => ({
    account, name, saldo,
    entidad: isDetalle({ account }) ? tercero : "",
    corriente: tipo === 0 ? saldoChip : 0,
    noCorriente: tipo === 1 ? saldoChip : 0,
});

mountScreen({
    components: { InformeChip },
    setup: () => ({
        informe: {
            notas: {
                inicial: "Las operaciones con las cuentas marcadas como recíprocas, con el código de la entidad recíproca.",
                generado: "El archivo CGN lleva las cuentas de seis dígitos o más.",
            },
            formatos: ["excel", "csv"],
            leer: ({ data, total }) => ({ lineas: data.map(leerLinea), totales: { name: "Total", saldo: total } }),
            vistas: tabla([
                ...COLUMNAS_CUENTA,
                { key: "entidad", label: "Código entidad", align: "center", nowrap: true, fit: true },
                valor("saldo", "Saldo final"), valor("corriente", "Corriente"), valor("noCorriente", "No corriente"),
            ]),
            negrita: ({ account }) => account.length < 6,
        },
    }),
    template: `<informe-chip v-bind="informe" />`,
});
