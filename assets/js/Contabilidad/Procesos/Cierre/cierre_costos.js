/** Contabilidad > Procesos > Cierre de costos (docs/es/contabilidad/cierre-costos.md). */
import { montarCierre } from "./cierre.js";

const CIERRE = "Resultados cierre";
const TRASLADO = "Traslado de las cuentas de cierre";

montarCierre({
    titulo: "Cierre de Costos",
    ruta: "Contabilidad/Procesos/CierreCostos",
    nota: "Genere los saldos del mes y cierre las cuentas. El traslado de las cuentas de cierre se puede calcular y guardar en cualquier momento.",
    filtro: {
        clave: "mes", label: "Mes", falta: "Escoja el mes",
        opciones: ({ meses }) => meses.map(({ number, name }) => ({ value: String(number), label: name })),
    },
    pasos: [
        { clave: "generar", label: "Generar", ruta: "getCierre", titulo: CIERRE },
        {
            clave: "cerrar", label: "Cerrar cuentas", ruta: "guardarCierre", titulo: CIERRE, puede: (hechos) => hechos.includes("generar"),
            confirma: ({ vigencia, filtro }) => ({ title: "¿Cerrar las cuentas de costos?", message: `Se guardará el comprobante de cierre de costos de ${filtro} de ${vigencia}.` }),
        },
        { clave: "calcular", label: "Calcular resultado", ruta: "getTraslado", titulo: TRASLADO },
        {
            clave: "trasladar", label: "Trasladar resultado", ruta: "guardarTraslado", titulo: TRASLADO,
            confirma: ({ vigencia, filtro }) => ({ title: "¿Trasladar las cuentas de cierre?", message: `Se guardará el comprobante de traslado de costos de ${filtro} de ${vigencia}.` }),
        },
    ],
});
