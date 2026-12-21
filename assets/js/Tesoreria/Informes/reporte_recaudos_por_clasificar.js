/**
 * Tesorería > Informes > Reporte de recaudos por clasificar. The data comes
 * from app/Http/Controllers/Tesoreria/Informes/ReporteRecaudosPorClasificarController.php,
 * which builds it with Modules\Tesoreria\RecaudoPorClasificar\IdentificacionReport
 * like the legacy teso-reporteidentificados.php (see
 * docs/es/tesoreria/reporte-recaudos-por-clasificar.md). Without dates the report lists
 * every collection, so it opens blank and waits for Buscar, as the legacy one.
 */
const urlControlador = base_url + "/Tesoreria/Informes/ReporteRecaudosPorClasificar";
const urlRecaudo = base_url + "/tesoreria/recaudos/por-clasificar/ver/";
const urlIdentificacion = base_url + "/tesoreria/recaudos/identificar/ver/";

/** Two decimals and comma thousands, as number_format() showed the amounts. */
const formatNumber = (valor) => Number(valor || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

const app = {
    data() {
        return {
            isLoading: false,
            urlRecaudo,
            urlIdentificacion,
            objFiltros: { fecha_inicial: "", fecha_final: "", estado: "" },
            objBuscado: null,
            isBuscado: false,
            arrData: [],
            floatTotal: 0,
        };
    },
    methods: {
        async post(metodo, datos = {}) {
            const formData = new FormData();
            Object.entries(datos).forEach(([clave, valor]) => formData.append(clave, valor));
            try {
                const response = await fetch(urlControlador + "/" + metodo, { method: "POST", body: formData });
                return await response.json();
            } catch (error) {
                return { status: false, msg: "No se pudo comunicar con el servidor." };
            }
        },

        alerta(texto, icono = "error") {
            Swal.fire({ icon: icono, title: icono === "error" ? "Error!" : "", text: texto, confirmButtonText: "Continuar", timer: 2500 });
        },

        async getReporte() {
            this.isLoading = true;
            const objData = await this.post("getReporte", this.objFiltros);
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrData = objData.data;
            this.floatTotal = objData.total;
            this.objBuscado = { ...this.objFiltros };
            this.isBuscado = true;
        },

        /**
         * The Excel recomputes the report on the server with the filters of
         * the last Buscar, so it lists every collection found.
         */
        excel() {
            if (!this.objBuscado) {
                this.alerta("Realice una búsqueda primero.", "warning");
                return;
            }
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = urlControlador + "/excel";
            Object.entries(this.objBuscado).forEach(([clave, valor]) => {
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
};

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.mount("#myapp");
