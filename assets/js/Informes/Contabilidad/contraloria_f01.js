/**
 * Informes Contraloría > F01 AGR. Data:
 * app/Http/Controllers/Informes/Contabilidad/FormatoF01ContraloriaController.php
 * (see docs/es/contabilidad/informes-contraloria.md).
 */
import { reporteContraloria } from "./contraloria_comun.js";

Vue.createApp({
    mixins: [reporteContraloria("f01-agr")],
    avisos: {
        inicial: "Escoja las fechas y pulse Generar. Suma la administración central y regalías.",
        generado: "Para el TXT, primero clasifique las cuentas.",
        exportaciones: ", el PDF y el TXT",
    },
    data() {
        return {
            objFiltros: { fecha: "", fecha2: "" },
            isSignosChip: true,
            intPestana: 1,
            arrFilas: [],
            objTotales: {},
            arrClasificadas: [],
            objTotalesClasificadas: {},
            strVigencia: "",
            strPeriodo: "",
            intGuardadas: 0,
        };
    },
    methods: {
        filtros() {
            return { ...this.objFiltros };
        },

        async generar() {
            const objData = await this.pedirReporte();
            if (!objData) {
                return;
            }
            this.arrFilas = objData.filas;
            this.objTotales = objData.totales;
            this.strVigencia = objData.vigencia;
            this.strPeriodo = objData.periodo;
            this.intGuardadas = objData.guardadas;
            this.arrClasificadas = [];
            this.intPestana = 1;
        },

        /** Saves the balance as the load of its year and period, as the legacy button did. */
        async clasificar() {
            const reemplazo = this.intGuardadas > 0 ? ` Reemplaza las ${this.intGuardadas} cuentas que ya tiene, aunque se hayan cargado para el CHIP.` : "";
            if (this.isLoading || !(await this.confirmar("¿Guardar y clasificar las cuentas?", `Vigencia ${this.strVigencia}, periodo ${this.strPeriodo}.${reemplazo}`))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("clasificar", this.objGenerado);
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrClasificadas = objData.clasificadas;
            this.objTotalesClasificadas = objData.totales_clasificadas;
            this.intGuardadas = objData.clasificadas.length;
            this.intPestana = 2;
            Swal.fire({ icon: "success", title: objData.msg, showConfirmButton: false, timer: 1800 });
        },

        exportarPdf() {
            this.enviar("pdf");
        },

        exportarTxt() {
            if (!this.arrClasificadas.length || this.isDesactualizado) {
                this.alerta("Primero genere el balance y clasifique las cuentas.", "warning");
                return;
            }
            this.enviar("txt", { reglas: this.isSignosChip ? "1" : "0" });
        },
    },
}).mount("#myapp");
