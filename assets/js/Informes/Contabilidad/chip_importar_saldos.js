/**
 * CHIP > Importar saldos del trimestre anterior. Data:
 * app/Http/Controllers/Informes/Contabilidad/ImportacionesChipController.php.
 */
import { cargaChip, montar, urlChip } from "./chip_comun.js";

montar({
    mixins: [cargaChip(urlChip + "importar-saldos/")],
    data() {
        return { objFiltros: { vigencia: "", trimestre: "" } };
    },
    computed: {
        isPeriodo() {
            return this.objFiltros.vigencia !== "" && this.objFiltros.trimestre !== "";
        },
        strVacio() {
            if (!this.isPeriodo) {
                return "Seleccione la vigencia y el trimestre.";
            }
            return this.isLoading ? "Buscando…" : "No hay saldos cargados en este trimestre.";
        },
    },
    methods: {
        parametros() {
            return { ...this.objFiltros };
        },
        aviso() {
            return `los saldos del trimestre ${this.objFiltros.trimestre} de ${this.objFiltros.vigencia}`;
        },
        cambiarPeriodo() {
            this.arrData = [];
            this.strError = "";
            this.objResultado = null;
            if (this.isPeriodo) {
                this.listar();
            }
        },
        completo() {
            if (!this.isPeriodo) {
                this.alerta("Seleccione la vigencia y el trimestre.", "warning");
            }
            return this.isPeriodo;
        },
    },
});
