/**
 * Presupuesto > Modificación a la programación presupuestal > Buscar: lista
 * las adiciones, reducciones y traslados de los actos de una vigencia con lo
 * que suman sus rubros en la red, abre una y exporta la búsqueda a Excel y
 * PDF. Los datos vienen de
 * app/Http/Controllers/Presupuesto/Procesos/ModificacionPresupuestal/ModificacionPresupuestalController.php
 * (ver docs/es/presupuesto/modificacion-presupuestal.md).
 */
import { ESTADOS, TIPOS_MODIFICACION, alerta, enviarFormulario, formatNumber, post, urlBase } from "./modificacion_presupuestal_comun.js";

/** Cuántos botones de página muestra el paginador. */
const BOTONES_PAGINA = 8;

const app = {
    data() {
        const vigencia = new Date().getFullYear();
        return {
            isLoading: false,
            strTexto: "",
            strVigencia: String(vigencia),
            arrVigencias: Array.from({ length: 6 }, (_, i) => String(vigencia - i)),
            strTipo: "",
            strEstado: "",
            strPorPagina: "25",
            tiposModificacion: TIPOS_MODIFICACION,
            estados: ESTADOS,
            arrResultados: [],
            arrSinLeer: [],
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
            return { texto: this.strTexto, vigencia: this.strVigencia, tipo: this.strTipo, estado: this.strEstado };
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
                alerta(objData.msg, "error");
                return;
            }
            this.arrResultados = objData.data;
            this.arrSinLeer = objData.sin_leer;
            this.intTotal = objData.total;
            this.intPaginas = objData.paginas;
        },

        ver(fila) {
            window.location.href = urlBase + "ver/" + fila.tipo + "/" + fila.id;
        },

        /** Si los rubros no suman lo mismo de ambos lados o no llegan al valor del acto. */
        descuadre(fila) {
            return fila.credito !== null && (Math.abs(fila.credito - fila.contracredito) > 0.004 || Math.abs(fila.credito - fila.valor) > 0.004);
        },

        excel() {
            this.exportar("listado-excel");
        },

        pdf() {
            this.exportar("listado-pdf");
        },

        exportar(ruta) {
            if (!this.arrResultados.length) {
                alerta("No puede exportar sin datos");
                return;
            }
            enviarFormulario(ruta, this.filtros());
        },
    },
};

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.mount("#myapp");
