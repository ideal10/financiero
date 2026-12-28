/**
 * Información Exógena > Generar exógena: the report of a format in a year and
 * its Excel. Data:
 * app/Http/Controllers/Informes/Contabilidad/InformacionExogenaController.php
 * (see docs/es/contabilidad/informacion-exogena.md).
 */
import { filtrosReporte } from "../../Contabilidad/Reportes/filtros_reporte.js";
import { pantallaComun } from "../../Tesoreria/pantalla_comun.js";
import { montar, urlExogena } from "./exogena_comun.js";

const urlBase = urlExogena + "generar/";
const formatoDinero = new Intl.NumberFormat("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

/** Up to how many characters a column is a code (centered), and a short text (in one line). */
const CODIGO = 4;
const TEXTO_CORTO = 20;

/**
 * How a column is drawn, by the longest thing in it: the formats choose their
 * columns, so none has a width of its own. Codes, short texts and amounts take
 * what they need; the space left goes to the long texts (name, address). The
 * titles break into lines, which the tables' style does not let them do.
 */
const formaDe = (columna, i, filas) => {
    if (columna.amount) {
        return { clase: "text-right text-nowrap", ancho: { whiteSpace: "normal", width: "1%", minWidth: columna.name.length > 60 ? "220px" : "130px" } };
    }
    const largo = Math.max(0, ...filas.map((fila) => String(fila[i]).length));
    if (largo <= CODIGO) {
        return { clase: "text-center", ancho: { whiteSpace: "normal", width: "1%" } };
    }
    return largo <= TEXTO_CORTO ? { clase: "text-nowrap", ancho: { whiteSpace: "normal", width: "1%" } } : { clase: "", ancho: { minWidth: "180px" } };
};

montar({
    mixins: [pantallaComun(urlBase), filtrosReporte],
    avisos: {
        inicial: "Escoja el formato y el año. Solo aparecen los formatos configurados.",
        generado: "Una fila por tercero y concepto. El Excel lleva las mismas columnas.",
        exportaciones: " y el Excel",
    },
    data() {
        return {
            arrFormatos: [],
            objFiltros: { formato: "", anio: "" },
            objGenerado: null,
            arrColumnas: [],
            arrFilas: [],
            arrTotales: [],
        };
    },
    computed: {
        arrFormas() {
            return this.arrColumnas.map((columna, i) => formaDe(columna, i, this.arrFilas));
        },
        /** The third party's columns, always before the amounts. */
        intFijas() {
            return this.arrColumnas.filter((columna) => !columna.amount).length;
        },
        strVacio() {
            return this.objGenerado ? "Ningún tercero tiene valores para este formato en el año." : "Genere el informe para ver los terceros.";
        },
    },
    async mounted() {
        this.objFiltros.anio = this.$refs.anioActual.value;
        const objData = await this.post("formatos");
        if (!objData.status) {
            this.alerta(objData.msg);
            return;
        }
        this.arrFormatos = objData.formatos;
    },
    methods: {
        filtros() {
            return { formato: this.objFiltros.formato, anio: this.objFiltros.anio.trim() };
        },
        dinero: (valor) => formatoDinero.format(valor),

        async generar() {
            const filtros = this.filtros();
            if (this.isLoading) {
                return;
            }
            if (filtros.formato === "" || !/^\d{4}$/.test(filtros.anio)) {
                this.alerta("Escoja el formato y escriba el año.", "warning");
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
            this.arrTotales = objData.totales;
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
            Object.entries(this.objGenerado).forEach(([clave, valor]) => {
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
