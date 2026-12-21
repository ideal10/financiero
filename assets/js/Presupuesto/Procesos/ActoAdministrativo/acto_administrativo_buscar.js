/**
 * Presupuesto > Actos administrativos > Buscar: lista los actos por rango de
 * fechas, texto y estado, abre uno y su documento, y exporta la búsqueda a
 * Excel y PDF. Los datos vienen de
 * app/Http/Controllers/Presupuesto/Procesos/ActoAdministrativo/ActoAdministrativoController.php
 * (ver docs/es/presupuesto/acto-administrativo.md).
 */
import { ESTADOS, formatNumber, post, urlBase, ymd } from "./acto_administrativo_comun.js";

/** Cuántos botones de página muestra el paginador. */
const BOTONES_PAGINA = 8;

const app = {
    data() {
        const hoy = new Date();
        return {
            isLoading: false,
            strTexto: "",
            strFechaInicial: ymd(new Date(hoy.getFullYear(), 0, 1)),
            strFechaFinal: ymd(hoy),
            strEstado: "",
            strPorPagina: "25",
            estados: ESTADOS,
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

        /** Los filtros en pantalla, como los leen la búsqueda, el Excel y el PDF. */
        filtros() {
            return { text: this.strTexto, date_from: this.strFechaInicial, date_to: this.strFechaFinal, status: this.strEstado };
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

        ver(acto) {
            window.location.href = urlBase + "ver/" + acto.id;
        },

        excel() {
            this.exportar("excel");
        },

        pdf() {
            this.exportar("listado-pdf");
        },

        /** El Excel o el PDF de todos los actos que encuentran los filtros, hecho por el servidor. */
        exportar(ruta) {
            if (!this.arrResultados.length) {
                Swal.fire("Atención!", "No puede exportar sin datos", "warning");
                return;
            }
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = urlBase + ruta;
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
