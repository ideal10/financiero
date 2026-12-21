/**
 * Contabilidad > Reportes > Informe Conciliación. The report comes from
 * app/Http/Controllers/Contabilidad/Reportes/InformeConciliacionController.php, which computes
 * it through Modules\Contabilidad\ConciliacionBancaria like the legacy
 * cont-buscaconciliacion.php. Opened with ?fechai=&fechaf= (as the screen
 * leaves its URL after Buscar) it searches right away. The screen keeps the
 * legacy rules on purpose (see docs/es/tesoreria/informe-conciliacion.md).
 */
const urlControlador = base_url + "/Contabilidad/Reportes/InformeConciliacion";
const urlReporte = base_url + "/contabilidad/reportes/informe-conciliacion";

/** Y-m-d of a Date, in local time. */
const ymd = (fecha) => [fecha.getFullYear(), String(fecha.getMonth() + 1).padStart(2, "0"), String(fecha.getDate()).padStart(2, "0")].join("-");

const app = {
    data() {
        const params = new URLSearchParams(window.location.search);
        return {
            isLoading: false,
            objFiltros: {
                fechai: params.get("fechai") ?? "",
                fechaf: params.get("fechaf") ?? "",
            },
            arrLineas: null,
            /** The filters of the last Buscar, which the exports compute the report with. */
            objGenerado: null,
            /** The row colours of the legacy screen. */
            colores: { reconciled: "#e2e8f0", in_progress: "#fef3c7", not_reconciled: "" },
            insignias: { reconciled: "badge-success", in_progress: "badge-warning", not_reconciled: "badge-danger" },
        };
    },
    async mounted() {
        await this.getDatos();
        if (new URLSearchParams(window.location.search).has("fechai")) {
            this.generar();
        }
    },
    methods: {
        /** The legacy default dates (the first and the last day of this month) for the empty ones. */
        async getDatos() {
            const objData = await this.post("/getDatos", {});
            if (objData?.status) {
                this.objFiltros.fechai ||= objData.fechai;
                this.objFiltros.fechaf ||= objData.fechaf;
            }
        },

        /** As the legacy screen did when the start date changed: the end date is the last day of its month. */
        ultimoDiaMes() {
            const [anio, mes] = this.objFiltros.fechai.split("-").map(Number);
            this.objFiltros.fechaf = anio && mes ? ymd(new Date(anio, mes, 0)) : "";
        },

        async generar() {
            if (this.objFiltros.fechai === "" || this.objFiltros.fechaf === "") {
                Swal.fire({ icon: "info", title: "Debe ingresar fechas para el informe", confirmButtonText: "Continuar", timer: 2500 });
                return;
            }
            this.isLoading = true;
            const objData = await this.post("/getReporte", this.objFiltros);
            this.isLoading = false;
            if (!objData) {
                return;
            }
            if (!objData.status) {
                Swal.fire("Atención!", objData.msg, "warning");
                return;
            }
            this.arrLineas = objData.data;
            this.objGenerado = { ...this.objFiltros };
            window.history.replaceState(null, "", urlReporte + "?" + new URLSearchParams(this.objFiltros).toString());
        },

        /**
         * The account's reconciliation (Contabilidad > Procesos > Conciliación
         * bancaria, the legacy cont-conciliacionNuevo.php) in another
         * window, with the dates in the filters at the time of the double
         * click, as the legacy screen read them.
         */
        abrirConciliacion(linea) {
            if (this.objFiltros.fechai === "") {
                Swal.fire("Atención!", "Falta digitar las fechas", "warning");
                return;
            }
            const params = new URLSearchParams({ cod: linea.account, fec: this.objFiltros.fechai, fec1: this.objFiltros.fechaf });
            window.open(base_url + "/contabilidad/procesos/conciliacion-bancaria?" + params.toString());
        },

        /**
         * The PDF or the Excel, computed again on the server with the filters
         * of the last Buscar.
         */
        exportar(tipo) {
            if (!this.objGenerado) {
                Swal.fire("Atención!", "Genere el informe primero.", "warning");
                return;
            }
            const datos = { ...this.objGenerado };
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = urlControlador + "/" + (tipo === "pdf" ? "pdf" : "excel");
            Object.entries(datos).forEach(([clave, valor]) => {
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
                Swal.fire("Error", "No se pudo consultar el reporte.", "error");
                return null;
            }
        },
    },
};

Vue.createApp(app).mount("#myapp");
