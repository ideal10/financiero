/** Contraloría > F03 AGR, cuentas bancarias (docs/es/contabilidad/informes-contraloria.md). */
import { mountScreen } from "../../../stylebook/index.js";
import { InformeContable, tabla, valor } from "../comun/informe.js";
import { entreFechas } from "./comun/informe.js";

const COLUMNAS = [
    { key: "banco", label: "Banco o entidad financiera" },
    { key: "cuenta", label: "Código contable", nowrap: true, fit: true },
    { key: "numero", label: "Cuenta No.", nowrap: true, fit: true },
    { key: "destinacion", label: "Destinación de la cuenta" },
    valor("ingresos", "Ingresos"), valor("contabilidad", "Saldo libro contabilidad"), valor("extracto", "Saldo extracto bancario"), valor("tesoreria", "Saldo libro Tesorería"),
];

/** Las filas llegan en el orden de las columnas del archivo (CuentaBancariaF03::cells()). */
const leerFila = (celdas, id) => ({ id, ...Object.fromEntries(COLUMNAS.map(({ key }, i) => [key, celdas[i]])) });

mountScreen({
    components: { InformeContable },
    setup() {
        const fechas = entreFechas();

        return {
            filtros: fechas.filtros,
            informe: {
                ...fechas,
                notas: {
                    inicial: "Escoja las fechas. El saldo del extracto es el de la conciliación del mes de la fecha final, hasta ese día.",
                    generado: "Una fila por cuenta bancaria activa.",
                },
                formatos: ["excel", "txt"],
                leer: ({ filas }) => ({ lineas: filas.map(leerFila) }),
                vistas: tabla(COLUMNAS, "No hay cuentas bancarias activas."),
            },
        };
    },
    template: `
        <informe-contable v-bind="informe">
            <template #filtros="{ errores }"><period-field class="ui-span-3" v-model:from="filtros.fecha" v-model:to="filtros.fecha2" required :error="errores.fecha || errores.fecha2" /></template>
        </informe-contable>`,
});
