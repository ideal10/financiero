/**
 * Presupuesto > Solicitud de CDP > Buscar: lists the CDP requests of the
 * user's fiscal year, opens one, links to its CDP and exports the search
 * to Excel. The data comes from
 * app/Http/Controllers/Presupuesto/Procesos/SolicitudCdp/SolicitudCdpController.php
 * (BusquedaSolicitudCdpQuery; see docs/es/presupuesto/solicitud-cdp.md). Replaces
 * plan-buscaSolicitudCdp.php.
 */
import { formatNumber, post, urlBase } from "./solicitud_cdp_comun.js";

/** How many page buttons the pager shows. */
const BOTONES_PAGINA = 8;

const app = {
    data() {
        return {
            isLoading: false,
            strTexto: "",
            strNumero: "",
            strFechaInicial: "",
            strFechaFinal: "",
            strEstado: "",
            strPorPagina: "25",
            estados: {
                S: { nombre: "Pendiente", clase: "badge-warning" },
                A: { nombre: "Aprobado", clase: "badge-success" },
                N: { nombre: "Anulado", clase: "badge-danger" },
            },
            arrResultados: [],
            intTotal: 0,
            intPagina: 1,
            intPaginas: 1,
            pausa: null,
        };
    },
    computed: {
        arrBotones() {
            let inicio = Math.max(1, this.intPagina - Math.floor(BOTONES_PAGINA / 2));
            inicio = Math.max(1, Math.min(inicio, this.intPaginas - BOTONES_PAGINA + 1));
            const fin = Math.min(this.intPaginas, inicio + BOTONES_PAGINA - 1);
            return Array.from({ length: fin - inicio + 1 }, (_, i) => inicio + i);
        },
    },
    mounted() {
        this.buscar();
    },
    methods: {
        buscarConPausa() {
            clearTimeout(this.pausa);
            this.pausa = setTimeout(() => this.buscar(), 300);
        },

        /** The filters on screen, as the search and the Excel read them. */
        filtros() {
            return { text: this.strTexto, number: this.strNumero, date_from: this.strFechaInicial, date_to: this.strFechaFinal, status: this.strEstado };
        },

        async buscar(pagina = 1) {
            this.intPagina = pagina;
            this.isLoading = true;
            const objData = await post("busqueda", { ...this.filtros(), per_page: this.strPorPagina, page: pagina });
            this.isLoading = false;
            if (!objData.status) {
                this.arrResultados = [];
                this.intTotal = 0;
                this.intPaginas = 1;
                Swal.fire({ icon: "error", title: "Error!", text: objData.msg, confirmButtonText: "Continuar" });
                return;
            }
            this.arrResultados = objData.data;
            this.intTotal = objData.total;
            this.intPaginas = objData.paginas;
        },

        /** Filtra por un estado; vacío, todos. */
        elegirEstado(estado) {
            this.strEstado = estado;
            this.buscar();
        },

        /** La dirección del ver de una solicitud. */
        enlace(solicitud) {
            return urlBase + "ver/" + solicitud.number + "?vigencia=" + solicitud.fiscalYear;
        },

        ver(solicitud) {
            window.location.href = this.enlace(solicitud);
        },

        /** The CDP made from the request (the legacy link looked it up by the request number instead of its id). */
        urlCdp(solicitud) {
            return base_url + "/presupuesto/procesos/cdp/ver/" + solicitud.cdp + "?vigencia=" + solicitud.fiscalYear;
        },

        /** The Excel of every request the filters find, made by the server. */
        excel() {
            if (!this.arrResultados.length) {
                Swal.fire("Atención!", "No puede exportar sin datos", "warning");
                return;
            }
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = urlBase + "excel";
            Object.entries(this.filtros()).forEach(([nombre, valor]) => {
                const input = document.createElement("input");
                input.type = "hidden";
                input.name = nombre;
                input.value = valor ?? "";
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
