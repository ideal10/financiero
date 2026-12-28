/**
 * Tesorería > Informes > Reporte de actividad ICA > Declaraciones: Buscar y Ver,
 * de solo consulta. Los datos vienen de
 * app/Http/Controllers/Tesoreria/Informes/InformeIcaActividadController.php (ver
 * docs/es/tesoreria/informe-actividad-ica.md).
 */
import { documentoComun, montar } from "../documento_comun.js";

const clases = {
    pendiente: "badge-warning",
    pagada: "badge-success",
    sin_valor: "badge-success",
    anulada: "badge-danger",
};

montar({
    mixins: [documentoComun({
        urlBase: base_url + "/tesoreria/informes/informe-ica-actividad/declaraciones/",
        parametro: "declaracion",
        articulo: "la declaración",
        plural: "declaraciones",
        desde: new Date().getFullYear() + "-01-01",
        filtros: { recibo: "", anio: "", actividad: "" },
        sinFechas: ["recibo"],
    })],
    data() {
        return {
            isCeros: false,
        };
    },
    methods: {
        claseEstado(estado) {
            return clases[estado];
        },
        urlRecibo(numero) {
            return base_url + "/tesoreria/recaudos/recibos-caja/ver/" + numero;
        },
        /** Los totales salen siempre. */
        visibles(renglones) {
            return this.isCeros ? renglones : renglones.filter((renglon) => renglon.is_total || renglon.value !== 0);
        },
        suma(filas, campo) {
            return filas.reduce((total, fila) => total + fila[campo], 0);
        },
    },
});
