/**
 * CHIP > Razonabilidad del saldo. Data:
 * app/Http/Controllers/Informes/Contabilidad/RazonabilidadChipController.php.
 */
import { montar } from "./chip_comun.js";
import { formato, reporteChip, urlChip } from "./chip_reporte.js";

montar({
    mixins: [reporteChip(urlChip + "razonabilidad/")],
    avisos: {
        inicial: "El saldo final de cada cuenta en el periodo y si va en contra de su naturaleza.",
        generado: "En amarillo, los saldos por revisar. El Excel muestra el saldo inicial y el CHIP del trimestre anterior.",
        exportaciones: " y el Excel",
    },
    data() {
        return { objFechas: { from: "", to: "" } };
    },
    computed: {
        intRevisar() {
            return this.arrFilas.filter((fila) => fila.needsReview).length;
        },
    },
    methods: {
        dinero: formato("en-US"),
        limpiar() {
            this.arrFilas = [];
        },
        mostrar(objData) {
            this.arrFilas = objData.lines;
            this.objFechas = { from: objData.from, to: objData.to };
        },
        abrirAuxiliar(fila) {
            if (!fila.isDetail) {
                return;
            }
            const parametros = new URLSearchParams({ cod: fila.account, fec: this.objFechas.from, fec1: this.objFechas.to });
            window.open(`${base_url}/contabilidad/reportes/auxiliar-cuenta?${parametros}`);
        },
    },
});
