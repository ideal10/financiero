/**
 * Informes Contraloría > F03 AGR, cuentas bancarias. Data:
 * app/Http/Controllers/Informes/Contabilidad/CuentasBancariasContraloriaController.php
 * (see docs/es/contabilidad/informes-contraloria.md).
 */
import { reporteContraloria } from "./contraloria_comun.js";

const formatoDinero = new Intl.NumberFormat("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

Vue.createApp({
    mixins: [reporteContraloria("f03-cuentas-bancarias")],
    avisos: {
        inicial: "Escoja las fechas. El saldo del extracto es el de la conciliación del mes de la fecha final, hasta ese día.",
        generado: "Una fila por cuenta bancaria activa.",
        exportaciones: ", el Excel y el TXT",
    },
    data() {
        return {
            objFiltros: { fecha: "", fecha2: "" },
            arrFilas: [],
        };
    },
    methods: {
        filtros() {
            return { ...this.objFiltros };
        },
        dinero: (valor) => formatoDinero.format(valor),

        async generar() {
            const objData = await this.pedirReporte();
            if (objData) {
                this.arrFilas = objData.filas;
            }
        },

        exportarExcel() {
            this.enviar("excel");
        },

        exportarTxt() {
            this.enviar("txt");
        },
    },
}).mount("#myapp");
