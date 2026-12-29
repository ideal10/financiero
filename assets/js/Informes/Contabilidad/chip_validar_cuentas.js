/**
 * CHIP > Validar cuentas CGN. Data:
 * app/Http/Controllers/Informes/Contabilidad/ValidarCuentasChipController.php.
 */
import { pantallaComun } from "../../Tesoreria/pantalla_comun.js";
import { montar, urlChip } from "./chip_comun.js";

const formatoDinero = new Intl.NumberFormat("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

montar({
    mixins: [pantallaComun(urlChip + "validar-cuentas/")],
    data() {
        return {
            objFiltros: { vigencia: "", periodo: "" },
            intPestana: 1,
            isGenerado: false,
            arrFilas: [],
            arrFaltantes: [],
            objTotales: { opening: 0, debit: 0, credit: 0, closing: 0 },
        };
    },
    computed: {
        strVacio() {
            if (this.isLoading) {
                return "Calculando…";
            }
            return this.isGenerado ? "No hay saldos ni movimientos en el periodo." : "Seleccione la vigencia y el periodo, y valide.";
        },
    },
    methods: {
        dinero: (valor) => formatoDinero.format(valor),

        async validar() {
            if (this.isLoading) {
                return;
            }
            if (this.objFiltros.vigencia === "" || this.objFiltros.periodo === "") {
                this.alerta("Seleccione la vigencia y el periodo.", "warning");
                return;
            }
            this.isLoading = true;
            this.isGenerado = false;
            this.arrFilas = [];
            this.arrFaltantes = [];
            const objData = await this.post("datos", this.objFiltros);
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrFilas = objData.lines;
            this.arrFaltantes = objData.missing;
            this.objTotales = objData.totals;
            this.isGenerado = true;
        },
    },
});
