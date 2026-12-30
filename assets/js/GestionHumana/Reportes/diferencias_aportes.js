/**
 * Gestión Humana > Informes > Diferencias en aportes. Los datos salen de
 * app/Http/Controllers/GestionHumana/Reportes/DiferenciasAportesController.php.
 */
import { NormaConsulta } from "../../Components/norma_consulta.js";
import { filtrosReporte } from "../../Contabilidad/Reportes/filtros_reporte.js";
import { formatNumber } from "../../utils/generales.js";

const urlControlador = base_url + "/GestionHumana/Reportes/DiferenciasAportes";

const app = {
    components: { "norma-consulta": NormaConsulta },
    mixins: [filtrosReporte],
    avisos: {
        inicial: "Compara los aportes liquidados con el cálculo de hoy. Escoja el año y el mes y pulse Generar.",
        generado: "Se recalcula con los parámetros, contratos y novedades de hoy. Es solo una consulta: no cambia lo liquidado ni genera ajustes. Diferencia positiva: faltó; negativa: se liquidó de más.",
        exportaciones: " y el Excel",
    },
    data() {
        return {
            isLoading: false,
            arrPeriodos: [],
            objMeses: {},
            objNormas: {},
            objFiltros: { vigencia: "", mes: "0", paga: "", redondeo: false },
            objGenerado: null,
            arrDiferencias: [],
        };
    },
    computed: {
        arrMesesVigencia() {
            return this.arrPeriodos.find((periodo) => String(periodo.vigencia) === this.objFiltros.vigencia)?.meses ?? [];
        },
        intEmpleados() {
            return new Set(this.arrDiferencias.map((fila) => fila.documento)).size;
        },
    },
    async mounted() {
        const objData = await this.post("/getDatos", {});
        if (objData?.status) {
            this.arrPeriodos = objData.periodos;
            this.objMeses = objData.meses;
            this.objNormas = objData.normas;
            this.objFiltros.vigencia = String(objData.periodos[0]?.vigencia ?? "");
        }
    },
    methods: {
        textoNombrePropio,

        /** Los filtros como los lee el controlador. */
        filtros() {
            return { ...this.objFiltros, redondeo: this.objFiltros.redondeo ? "1" : "0" };
        },

        /** formatNumber() con el signo antes del peso. */
        pesos: (valor) => (valor < 0 ? "-" : "") + formatNumber(Math.abs(valor)),

        suma(campo) {
            return Math.round(this.arrDiferencias.reduce((total, fila) => total + fila[campo], 0) * 100) / 100;
        },

        async generar() {
            const filtros = this.filtros();
            this.isLoading = true;
            const objData = await this.post("/getReporte", filtros);
            this.isLoading = false;
            if (!objData) {
                return;
            }
            if (!objData.status) {
                Swal.fire("Atención!", objData.msg, "warning");
                return;
            }
            this.objGenerado = filtros;
            this.arrDiferencias = objData.data;
        },

        /** El Excel de lo que está en pantalla. */
        exportar() {
            if (!this.objGenerado) {
                Swal.fire("Atención!", "Genere el informe primero.", "warning");
                return;
            }
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = urlControlador + "/exportar";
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

        async post(ruta, datos) {
            const formData = new FormData();
            Object.entries(datos).forEach(([clave, valor]) => formData.append(clave, valor));
            try {
                const response = await fetch(urlControlador + ruta, { method: "POST", body: formData });
                return await response.json();
            } catch (error) {
                Swal.fire("Error", "No se pudo consultar el informe.", "error");
                return null;
            }
        },
    },
};

Vue.createApp(app).mount("#myapp");
