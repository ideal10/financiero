/**
 * Planeación > Actos administrativos: Buscar, con la búsqueda estándar
 * (assets/js/utils/buscador.js).
 */
import Button from "../../Components/button.js";
import { buscador, ymd } from "../../utils/buscador.js";
import { claseEstado, dinero } from "./ciclo_comun.js";

const urlBase = base_url + "/planeacion/procesos/acto-administrativo/";

Vue.createApp({
    components: { "app-button": Button },
    mixins: [buscador({
        urlBase,
        desde: ymd(new Date(new Date().getFullYear(), 0, 1)),
        articulo: "el acto",
        plural: "actos",
        filtros: { modificacion: "" },
        sinFechas: [],
    })],
    mounted() {
        this.getBusqueda(this.intPagina);
    },
    methods: {
        claseEstado,
        dinero,

        imprimir(documento) {
            window.open(urlBase + "pdf/" + documento, "_blank");
        },
    },
}).mount("#myapp");
