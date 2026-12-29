/**
 * Formatos Exógena Tesorería > 1476 and 1481: the report of a year and its
 * Excel. Data:
 * app/Http/Controllers/Informes/Contabilidad/ImpuestosExogenaController.php
 * (see docs/es/contabilidad/exogena-tesoreria.md).
 */
import { filtrosReporte } from "../../Contabilidad/Reportes/filtros_reporte.js";
import { pantallaComun } from "../../Tesoreria/pantalla_comun.js";
import { montar } from "./exogena_comun.js";

const formato = document.querySelector("input[data-formato]").value;
const urlBase = base_url + "/informes/contabilidad/exogena-tesoreria/" + formato + "/";
const formatoDinero = new Intl.NumberFormat("en-US", { maximumFractionDigits: 6 });

/** The columns that are amounts. */
const MONTOS = [
    "Valor del Avalúo Catastral", "Valor Autoevalúo Predio", "Valor Impuesto a Cargo",
    "Ingresos Brutos Jurisdicción", "Ingresos Brutos Otras jurisdicciones", "Devoluciones Deducciones Exenciones Jurisdicción",
    "Ingresos Netos Jurisdicción", "Impuesto Industria y Comercio a cargo", "Impuesto Industria y Comercio pagado",
    "Avisos y tableros", "Bomberil",
];

/** The columns with long texts, which keep a width of their own. */
const TEXTOS = ["Razón Social", "Dirección", "Dirección de Notificación", "Primer Apellido", "Segundo Apellido", "correo"];

montar({
    mixins: [pantallaComun(urlBase), filtrosReporte],
    avisos: {
        inicial: "Escoja la vigencia y pulse Generar.",
        generado: "El Excel se arma con la plantilla de la alcaldía.",
        exportaciones: " y el Excel",
    },
    data() {
        return {
            objFiltros: { vigencia: "" },
            objGenerado: null,
            arrColumnas: [],
            arrFilas: [],
        };
    },
    computed: {
        arrClases() {
            return this.arrColumnas.map((columna) => {
                if (MONTOS.includes(columna)) {
                    return "text-right text-nowrap";
                }
                return TEXTOS.includes(columna) ? "" : "text-nowrap";
            });
        },
        strVacio() {
            return this.objGenerado ? "No hay datos para esta vigencia." : "Genere el informe para ver las filas.";
        },
    },
    methods: {
        filtros() {
            return { vigencia: this.objFiltros.vigencia };
        },
        dinero: (valor) => (valor === "" ? "" : formatoDinero.format(Number(valor))),

        async generar() {
            const filtros = this.filtros();
            if (this.isLoading) {
                return;
            }
            if (filtros.vigencia === "") {
                this.alerta("Escoja la vigencia.", "warning");
                return;
            }
            this.isLoading = true;
            const objData = await this.post("datos", filtros);
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrColumnas = objData.columnas;
            this.arrFilas = objData.filas;
            this.objGenerado = filtros;
        },

        /** Of what the table shows, in another tab. */
        excel() {
            if (!this.objGenerado) {
                this.alerta("Genere el informe primero.", "warning");
                return;
            }
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = urlBase + "excel";
            const input = document.createElement("input");
            input.type = "hidden";
            input.name = "vigencia";
            input.value = this.objGenerado.vigencia;
            form.appendChild(input);
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },
    },
});
