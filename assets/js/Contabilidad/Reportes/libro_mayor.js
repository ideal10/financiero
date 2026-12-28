/**
 * Contabilidad > Libros oficiales > Libro mayor y balances. The numbers come
 * from app/Http/Controllers/Contabilidad/Reportes/LibroMayorController.php, which computes them
 * through Modules\Contabilidad\LibroMayor like the legacy cont-mayorybalance.php.
 * Opened with ?nivel=&periodo1=&anio= (as the screen leaves its URL after
 * Generar) it generates right away. A double click on an account at the
 * chosen level opens its ledger for the month, as the legacy screen did.
 */
import { filtrosReporte } from "./filtros_reporte.js";

const urlControlador = base_url + "/Contabilidad/Reportes/LibroMayor";
const urlReporte = base_url + "/contabilidad/reportes/libro-mayor";
const urlAuxiliar = base_url + "/contabilidad/reportes/auxiliar-cuenta";

/** Y-m-d of the first and last day of a month. */
const rangoMes = (anio, mes) => {
    const ultimo = new Date(Number(anio), Number(mes), 0).getDate();
    const mm = String(mes).padStart(2, "0");
    return [`${anio}-${mm}-01`, `${anio}-${mm}-${String(ultimo).padStart(2, "0")}`];
};

const app = {
    mixins: [filtrosReporte],
    avisos: {
        inicial: "Escoja el mes, el año y el nivel, y pulse Generar.",
        generado: "Doble clic en una cuenta del nivel escogido para abrir su auxiliar del mes.",
        exportaciones: ", el PDF, el Excel y el CSV",
    },
    data() {
        const params = new URLSearchParams(window.location.search);
        return {
            isLoading: false,
            arrNiveles: [],
            arrMeses: [],
            arrAnios: [],
            arrCentros: [],
            objFiltros: {
                nivel: params.get("nivel") ?? "",
                periodo1: params.get("periodo1") ?? "",
                anio: params.get("anio") ?? "",
                cc: params.get("cc") ?? "",
                consolidado: params.get("consolidado") === "1",
                cierre: params.get("cierre") === "1",
            },
            objGenerado: null,
            arrLineas: [],
            objTotales: null,
        };
    },
    computed: {
        /** The month generated, e.g. "Marzo 2026 (01/03/2026 al 31/03/2026)". */
        strPeriodo() {
            if (!this.objGenerado) {
                return "";
            }
            const { periodo1, anio } = this.objGenerado;
            const mes = this.arrMeses.find((item) => String(item.number) === periodo1);
            const [desde, hasta] = rangoMes(anio, periodo1).map((fecha) => fecha.split("-").reverse().join("/"));
            return `${mes ? textoOracion(mes.name) : periodo1} ${anio} (${desde} al ${hasta})`;
        },
    },
    async mounted() {
        await this.getDatos();
        if (new URLSearchParams(window.location.search).has("periodo1")) {
            this.generar();
        }
    },
    methods: {
        /** Shared text formatters (funciones_generales.js), so the tables do not show everything in capitals. */
        textoOracion,

        async getDatos() {
            const objData = await this.post("/getDatos", new FormData());
            if (objData?.status) {
                this.arrNiveles = objData.niveles;
                this.arrMeses = objData.meses;
                this.arrAnios = objData.anios;
                this.arrCentros = objData.centros;
                if (this.objFiltros.nivel === "" && this.arrNiveles.length) {
                    this.objFiltros.nivel = String(this.arrNiveles[0]);
                }
            }
        },

        /** The filters as the controller reads them (see Modules\Contabilidad\LibroMayor\LibroMayorRequest). */
        filtros() {
            return {
                nivel: this.objFiltros.nivel,
                periodo1: this.objFiltros.periodo1,
                anio: this.objFiltros.anio,
                cc: this.objFiltros.consolidado ? "" : this.objFiltros.cc,
                consolidado: this.objFiltros.consolidado ? "1" : "0",
                cierre: this.objFiltros.cierre ? "1" : "0",
            };
        },

        async generar() {
            const filtros = this.filtros();
            const formData = new FormData();
            Object.entries(filtros).forEach(([clave, valor]) => formData.append(clave, valor));

            this.isLoading = true;
            const objData = await this.post("/getReporte", formData);
            this.isLoading = false;
            if (!objData) {
                return;
            }
            if (!objData.status) {
                Swal.fire("Atención!", objData.msg, "warning");
                return;
            }
            this.objGenerado = filtros;
            this.arrLineas = objData.lines;
            this.objTotales = objData.totals;
            const params = new URLSearchParams(Object.entries(filtros).filter(([, valor]) => valor !== "" && valor !== "0"));
            window.history.replaceState(null, "", urlReporte + "?" + params.toString());
        },

        /** The PDF, the Excel or the CSV, recomputed on the server with the filters of the last Generar. */
        exportar(formato) {
            if (!this.objGenerado) {
                Swal.fire("Atención!", "Genere el libro primero.", "warning");
                return;
            }
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = urlControlador + "/exportar";
            Object.entries({ ...this.objGenerado, formato }).forEach(([clave, valor]) => {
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

        /** The ledger of an account at the chosen level, for the month generated, in another tab. */
        abrirAuxiliar(linea) {
            if (!linea.report_level || !this.objGenerado) {
                return;
            }
            const [fecha, fecha2] = rangoMes(this.objGenerado.anio, this.objGenerado.periodo1);
            window.open(urlAuxiliar + "?" + new URLSearchParams({ cuenta: linea.code, fecha, fecha2 }).toString());
        },

        async post(ruta, formData) {
            try {
                const response = await fetch(urlControlador + ruta, { method: "POST", body: formData });
                return await response.json();
            } catch (error) {
                Swal.fire("Error", "No se pudo consultar el libro mayor.", "error");
                return null;
            }
        },
    },
};

Vue.createApp(app).mount("#myapp");
