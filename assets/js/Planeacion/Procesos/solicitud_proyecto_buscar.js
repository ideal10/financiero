/**
 * Planeación > Solicitud de proyecto: Buscar, con la búsqueda estándar
 * (assets/js/utils/buscador.js).
 */
import Button from "../../Components/button.js";
import { buscador, ymd } from "../../utils/buscador.js";
import { claseEstado, dinero } from "./ciclo_comun.js";

const urlBase = base_url + "/planeacion/procesos/solicitud-proyecto/";

Vue.createApp({
    components: { "app-button": Button },
    mixins: [buscador({
        urlBase,
        desde: ymd(new Date(new Date().getFullYear(), 0, 1)),
        articulo: "la solicitud",
        plural: "solicitudes",
        filtros: { certificado: "", area: "", programa: "" },
        sinFechas: ["certificado"],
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
