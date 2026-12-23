/**
 * Planeación > Modificación al proyecto: Buscar, con la búsqueda estándar
 * (assets/js/utils/buscador.js).
 */
import Button from "../../Components/button.js";
import { buscador, ymd } from "../../utils/buscador.js";
import { claseEstado, dinero } from "./ciclo_comun.js";

const urlBase = base_url + "/planeacion/procesos/modificacion-proyecto/";

Vue.createApp({
    components: { "app-button": Button },
    mixins: [buscador({
        urlBase,
        desde: ymd(new Date(new Date().getFullYear(), 0, 1)),
        articulo: "la modificación del acto",
        plural: "modificaciones",
        filtros: { modificacion: "" },
        sinFechas: [],
    })],
    mounted() {
        this.getBusqueda(this.intPagina);
    },
    methods: {
        claseEstado,
        dinero,

        /** El de la búsqueda; el de cada modificación está en Ver. */
        excel() {
            if (!this.arrData.length) {
                this.alerta("No puede exportar sin datos.", "warning");
                return;
            }
            this.enviarFormulario("listado-excel", this.objBuscado);
        },

        /** documento: tipo/acto. */
        abrir(documento) {
            window.location.href = urlBase + "ver/" + documento;
        },

        imprimir(documento) {
            window.open(urlBase + "pdf/" + documento, "_blank");
        },
    },
}).mount("#myapp");
