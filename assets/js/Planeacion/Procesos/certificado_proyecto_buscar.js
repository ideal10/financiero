/**
 * Planeación > Certificado de proyecto: Buscar, con la búsqueda estándar
 * (assets/js/utils/buscador.js).
 */
import Button from "../../Components/button.js";
import { buscador, ymd } from "../../utils/buscador.js";
import { claseEstado, dinero } from "./ciclo_comun.js";

const urlBase = base_url + "/planeacion/procesos/certificado-proyecto/";

Vue.createApp({
    components: { "app-button": Button },
    mixins: [buscador({
        urlBase,
        desde: ymd(new Date(new Date().getFullYear(), 0, 1)),
        articulo: "el certificado",
        plural: "certificados",
        filtros: { solicitud: "", area: "", programa: "" },
        sinFechas: ["solicitud"],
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

        /** El consecutivo empieza de nuevo cada año: lo identifican los dos. */
        documento(fila) {
            return `${fila.number}/${fila.year}`;
        },

        abrir(documento) {
            window.location.href = urlBase + "ver/" + documento;
        },
    },
}).mount("#myapp");
