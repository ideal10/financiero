/**
 * Contabilidad > Procesos > Radicar destino de compra > Buscar.
 *
 * The data comes from app/Http/Controllers/Contabilidad/Procesos/RadicarDestinoController.php,
 * which searches through Modules\Contabilidad\DestinoCompra. The screen opens
 * on the current year up to today; every filter change searches again from
 * the first page, and a double click opens Ver.
 */
import { viewFormatNumber, exportarPost } from "../../utils/generales.js";

const CONTROLLER_URL = base_url + "/Contabilidad/Procesos/RadicarDestino";

/** Y-m-d of a Date, in local time. */
const ymd = (fecha) => [fecha.getFullYear(), String(fecha.getMonth() + 1).padStart(2, "0"), String(fecha.getDate()).padStart(2, "0")].join("-");

const filtrosIniciales = () => {
    const hoy = new Date();
    return {
        codigo: "",
        rp: "",
        objeto: "",
        tercero: "",
        fecha_inicial: `${hoy.getFullYear()}-01-01`,
        fecha_final: ymd(hoy),
        estado: "",
        limite_pagina: "25",
    };
};

const app = {
    data() {
        return {
            isLoading: false,
            /** Whether a search has finished, so the empty table can say so. */
            isBuscado: false,
            objBuscar: filtrosIniciales(),
            arrData: [],
            arrBotones: [],
            intPagina: 1,
            intTotalPaginas: 1,
        };
    },
    mounted() {
        this.getSearch(1);
    },
    methods: {
        async getSearch(pagina = 1) {
            this.isLoading = true;
            try {
                const formData = new FormData();
                Object.entries(this.objBuscar).forEach(([clave, valor]) => formData.append(clave, valor));
                formData.append("pagina_actual", pagina);
                const response = await fetch(CONTROLLER_URL + "/getDataSearch", { method: "POST", body: formData });
                const objData = await response.json();
                this.arrData = objData.data;
                this.intPagina = objData.page;
                this.intTotalPaginas = objData.total_pages;
                this.arrBotones = [];
                for (let i = objData.start_page; i < objData.limit_page; i++) {
                    this.arrBotones.push(i);
                }
            } catch (error) {
                console.error("Error al buscar radicados:", error);
                Swal.fire("Error", "Error al buscar los radicados", "error");
            } finally {
                this.isLoading = false;
                this.isBuscado = true;
            }
        },

        /** The page size stays as the user left it. */
        limpiarBusqueda() {
            this.objBuscar = { ...filtrosIniciales(), limite_pagina: this.objBuscar.limite_pagina };
            this.getSearch(1);
        },

        elegirEstado(estado) {
            this.objBuscar.estado = estado;
            this.getSearch(1);
        },

        ver(id) {
            window.location.href = base_url + "/contabilidad/procesos/radicar-destino/ver/" + id;
        },

        /** Every filing of the current search, not only the page on screen. */
        exportExcel() {
            const { limite_pagina, ...filtros } = this.objBuscar;
            exportarPost(CONTROLLER_URL + "/excelBuscar", filtros);
        },

        formatNumber(valor) {
            return viewFormatNumber(valor);
        },

        formatFecha(fecha) {
            return fecha ? formatFecha(fecha) : "";
        },
    },
};

const App = Vue.createApp(app);
App.mount("#myapp");
