/**
 * CHIP > CGN2005_001 Saldos y movimientos. Data:
 * app/Http/Controllers/Informes/Contabilidad/SaldosMovimientosChipController.php.
 */
import { montar } from "./chip_comun.js";
import { formato, reporteChip, urlChip } from "./chip_reporte.js";

const totalesVacios = () => ({ opening: 0, debits: 0, credits: 0, closing: 0 });

montar({
    mixins: [reporteChip(urlChip + "saldos-movimientos/")],
    avisos: {
        inicial: "Genere el balance del periodo, clasifíquelo y guárdelo; los archivos salen de lo guardado.",
        generado: "El PDF es del balance calculado. El CSV, el TXT y el Excel, de la clasificación guardada.",
        exportaciones: " y las exportaciones",
    },
    data() {
        return {
            intPestana: 1,
            isReglas: true,
            puedeGuardar: false,
            objTotales: totalesVacios(),
            arrGuardadas: [],
            objTotalesGuardados: totalesVacios(),
        };
    },
    methods: {
        dinero: formato("en-US"),
        limpiar() {
            this.arrFilas = [];
            this.arrGuardadas = [];
        },
        mostrar(objData) {
            this.arrFilas = objData.lines;
            this.objTotales = objData.totals;
            this.puedeGuardar = objData.canSave;
            this.mostrarGuardadas(objData);
        },
        mostrarGuardadas(objData) {
            this.arrGuardadas = objData.saved;
            this.objTotalesGuardados = objData.savedTotals;
        },
        parametrosExportacion() {
            return { reglas: this.isReglas ? "1" : "2" };
        },

        async guardar() {
            if (this.isLoading) {
                return;
            }
            const reemplaza = this.arrGuardadas.length ? `Reemplaza las ${this.arrGuardadas.length} cuentas guardadas del periodo.` : "";
            if (!(await this.confirmar("¿Guardar la clasificación del periodo?", reemplaza))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("guardar", this.objGenerado);
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.mostrarGuardadas(objData);
            this.intPestana = 2;
            Swal.fire({ icon: "success", title: objData.msg, showConfirmButton: false, timer: 2000 });
        },
    },
});
