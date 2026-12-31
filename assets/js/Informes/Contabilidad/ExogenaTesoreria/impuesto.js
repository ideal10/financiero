/** Exógena Tesorería > Formatos 1476 y 1481: el informe de una vigencia y su Excel (docs/es/contabilidad/exogena-tesoreria.md). */
import { formatNumber, mountScreen, page } from "../../../stylebook/index.js";
import { pedidos } from "../../../Contabilidad/Reportes/comun/reporte.js";
import { InformeContable } from "../comun/informe.js";
import { leerInforme } from "../Exogena/columnas_informe.js";
import { RUTA, apiDe } from "./comun/api.js";

const { reactive } = Vue;

/** Las columnas que son valores. */
const MONTOS = new Set([
    "Valor del Avalúo Catastral", "Valor Autoevalúo Predio", "Valor Impuesto a Cargo",
    "Ingresos Brutos Jurisdicción", "Ingresos Brutos Otras jurisdicciones", "Devoluciones Deducciones Exenciones Jurisdicción",
    "Ingresos Netos Jurisdicción", "Impuesto Industria y Comercio a cargo", "Impuesto Industria y Comercio pagado",
    "Avisos y tableros", "Bomberil",
]);

/** Sin redondear a centavos: el impuesto predial lleva hasta seis decimales. */
const DECIMALES = 6;

function escribirMonto(valor) {
    if (valor === "") {
        return "";
    }
    const numero = Number(Number(valor).toFixed(DECIMALES));
    return formatNumber(numero, String(numero).split(".")[1]?.length ?? 0);
}

function leer({ columnas, filas }) {
    const informe = leerInforme({ columnas: columnas.map((name) => ({ name, amount: MONTOS.has(name) })), filas, totales: [] });
    return {
        lineas: informe.lineas,
        columnas: informe.columnas.map((columna) => (MONTOS.has(columna.label) ? { ...columna, format: escribirMonto, align: "right", nowrap: true } : columna)),
    };
}

mountScreen({
    components: { InformeContable },
    setup() {
        const filtros = reactive({ vigencia: pedidos.get("vigencia") ?? "" });

        return {
            filtros,
            vigencias: page.screen.vigencias.map(String),
            informe: {
                api: apiDe(page.screen.ruta), base: RUTA, filtros, leer,
                obligatorios: { vigencia: "Escoja la vigencia" },
                pendiente: "Genere el informe para ver las filas.",
                notas: { inicial: "Escoja la vigencia y pulse Generar.", generado: "El Excel se arma con la plantilla de la alcaldía." },
                formatos: ["excel"],
                nombres: ["fila", "filas"],
                detalle: ({ filtros: { vigencia } }) => [`Vigencia ${vigencia}`],
                vistas: [{ clave: "unica", nombre: "", columnas: (reporte) => reporte?.columnas ?? [], filas: ({ lineas }) => lineas, vacio: "No hay datos para esta vigencia." }],
            },
        };
    },
    template: `
        <informe-contable v-bind="informe">
            <template #filtros="{ errores }"><ui-select v-model="filtros.vigencia" label="Vigencia" required placeholder="Seleccione" :options="vigencias" :error="errores.vigencia" /></template>
        </informe-contable>`,
});
