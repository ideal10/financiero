/** Contabilidad > Procesos > Cierre de resultados (docs/es/contabilidad/cierre-resultados.md). */
import { CENTRO_COSTO, montarCierre } from "./cierre.js";

const CIERRE = "Resultados cierre";
const TRASLADO = "Traslado del resultado";

montarCierre({
    titulo: "Cierre de Resultados",
    ruta: "Contabilidad/Procesos/CierreResultados",
    nota: "Genere los saldos y cierre las cuentas; después calcule y traslade el resultado. El sistema no revisa si la vigencia ya se cerró: cerrarla otra vez guarda otro comprobante y duplica el resultado.",
    filtro: CENTRO_COSTO,
    pasos: [
        { clave: "generar", label: "Generar", ruta: "getCierre", titulo: CIERRE, reinicia: true },
        {
            clave: "cerrar", label: "Cerrar cuentas", ruta: "guardarCierre", titulo: CIERRE, puede: (hechos) => hechos.includes("generar") && !hechos.includes("cerrar"),
            confirma: ({ vigencia, filtro }) => ({ title: `¿Cerrar las cuentas de ${vigencia}?`, message: `Se guardará el comprobante de cierre de cuentas de resultados de la vigencia ${vigencia}, centro de costo ${filtro}.` }),
        },
        { clave: "calcular", label: "Calcular resultado", ruta: "getTraslado", titulo: TRASLADO, puede: (hechos) => hechos.includes("cerrar") },
        {
            clave: "trasladar", label: "Trasladar resultado", ruta: "guardarTraslado", titulo: TRASLADO, puede: (hechos) => hechos.includes("cerrar"),
            confirma: ({ vigencia, filtro }) => ({ title: `¿Trasladar el resultado de ${vigencia}?`, message: `Se guardará el comprobante de traslado de la utilidad o pérdida de la vigencia ${vigencia}, centro de costo ${filtro}.` }),
        },
    ],
});
