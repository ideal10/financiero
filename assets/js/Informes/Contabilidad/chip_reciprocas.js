/**
 * CHIP > CGN2005_002 Operaciones recíprocas, automáticas and acumuladas. Data:
 * app/Http/Controllers/Informes/Contabilidad/ReciprocasChipController.php.
 */
import { montar } from "./chip_comun.js";
import { formato, reporteChip, urlChip } from "./chip_reporte.js";

const variante = window.location.pathname.includes("reciprocas-acumuladas") ? "reciprocas-acumuladas" : "reciprocas";

montar({
    mixins: [reporteChip(urlChip + variante + "/")],
    avisos: {
        inicial: "Las operaciones con las cuentas marcadas como recíprocas, con el código de la entidad recíproca.",
        generado: "El archivo CGN lleva las cuentas de seis dígitos o más.",
        exportaciones: " y las exportaciones",
    },
    data() {
        return { intTotal: 0 };
    },
    methods: {
        dinero: formato("en-US"),
        limpiar() {
            this.arrFilas = [];
        },
        mostrar(objData) {
            this.arrFilas = objData.data;
            this.intTotal = objData.total;
        },
    },
});
