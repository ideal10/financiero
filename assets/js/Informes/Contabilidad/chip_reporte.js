/**
 * What the CHIP reports share: the fiscal year and period, generating and
 * exporting (see docs/es/contabilidad/chip-informes.md). The screen brings
 * limpiar(), mostrar(respuesta) and the option `avisos`.
 */
import { filtrosReporte } from "../../Contabilidad/Reportes/filtros_reporte.js";
import { pantallaComun } from "../../Tesoreria/pantalla_comun.js";
import { urlChip } from "./chip_comun.js";

/**
 * @param {string} urlBase the screen's URL, ending in "/"
 */
export const reporteChip = (urlBase) => ({
    mixins: [pantallaComun(urlBase), filtrosReporte],
    data() {
        return { objFiltros: { vigencia: "", periodo: "" }, objGenerado: null, arrFilas: [] };
    },
    computed: {
        strVacio() {
            if (this.isLoading) {
                return "Calculando…";
            }
            return this.objGenerado ? "No hay cuentas con datos en el periodo." : "Seleccione la vigencia y el periodo, y genere el informe.";
        },
    },
    mounted() {
        this.objFiltros.vigencia = this.$refs.vigenciaActual.value;
    },
    methods: {
        filtros() {
            return { ...this.objFiltros };
        },

        async generar() {
            const filtros = this.filtros();
            if (this.isLoading) {
                return;
            }
            if (filtros.vigencia === "" || filtros.periodo === "") {
                this.alerta("Seleccione la vigencia y el periodo.", "warning");
                return;
            }
            this.isLoading = true;
            this.objGenerado = null;
            this.limpiar();
            const objData = await this.post("datos", filtros);
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.mostrar(objData);
            this.objGenerado = filtros;
        },

        /** What the screen exports with, besides the filters of the last Generar. */
        parametrosExportacion() {
            return {};
        },

        /** A download of what was generated, in another tab. */
        exportar(metodo) {
            if (!this.objGenerado) {
                this.alerta("Genere el informe primero.", "warning");
                return;
            }
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = urlBase + metodo;
            Object.entries({ ...this.objGenerado, ...this.parametrosExportacion() }).forEach(([clave, valor]) => {
                const input = document.createElement("input");
                input.type = "hidden";
                input.name = clave;
                input.value = valor;
                form.appendChild(input);
            });
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },
    },
});

export { urlChip };

export const formato = (locale, decimales = 2) => {
    const numero = new Intl.NumberFormat(locale, { minimumFractionDigits: decimales, maximumFractionDigits: decimales });
    return (valor) => numero.format(valor);
};
