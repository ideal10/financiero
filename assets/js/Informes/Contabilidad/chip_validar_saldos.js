/**
 * CHIP > Validar saldos. Data:
 * app/Http/Controllers/Informes/Contabilidad/ValidarSaldosChipController.php.
 */
import { montar } from "./chip_comun.js";
import { formato, reporteChip, urlChip } from "./chip_reporte.js";

const dinero = formato("es-CO");
const TRIMESTRES = { 1: "Ene-Mar", 2: "Abr-Jun", 3: "Jul-Sep", 4: "Oct-Dic" };

montar({
    mixins: [reporteChip(urlChip + "validar-saldos/")],
    avisos: {
        inicial: "El saldo inicial de cada cuenta en el periodo frente al saldo final CHIP cargado del trimestre anterior.",
        generado: "En amarillo, las cuentas de detalle cuyo saldo inicial no coincide con el CHIP.",
        exportaciones: ", el PDF y el Excel",
    },
    data() {
        return { dblTotal: 0, strPeriodoChip: "" };
    },
    computed: {
        intDiferencias() {
            return this.arrFilas.filter((fila) => fila.differs).length;
        },
        strPeriodoBalance() {
            return `${TRIMESTRES[this.objGenerado.periodo] ?? ""} ${this.objGenerado.vigencia}`;
        },
    },
    methods: {
        dinero,
        limpiar() {
            this.arrFilas = [];
        },
        mostrar(objData) {
            this.arrFilas = objData.lines;
            this.dblTotal = objData.totalOpening;
            this.strPeriodoChip = objData.chipPeriod;
        },
    },
});
