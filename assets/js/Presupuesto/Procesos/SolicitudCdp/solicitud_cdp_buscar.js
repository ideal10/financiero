/**
 * Presupuesto > Solicitud de CDP: Buscar, con la búsqueda estándar
 * (assets/js/utils/buscador.js), en la vigencia del usuario.
 */
import Button from "../../../Components/button.js";
import { buscador } from "../../../utils/buscador.js";
import { formatNumber, urlBase } from "./solicitud_cdp_comun.js";

const App = Vue.createApp({
    components: { "app-button": Button },
    mixins: [buscador({
        urlBase,
        desde: "",
        articulo: "la solicitud",
        plural: "solicitudes",
        filtros: { cdp: "", certificado_paa: "", certificado: "", area: "", tipo: "" },
        sinFechas: ["cdp", "certificado_paa", "certificado"],
    })],
    data() {
        return { clases: { S: "badge-warning", A: "badge-success", N: "badge-danger" } };
    },
    mounted() {
        this.getBusqueda(this.intPagina);
    },
    methods: {
        urlCdp(solicitud) {
            return base_url + "/presupuesto/procesos/cdp/ver/" + solicitud.cdp + "?vigencia=" + solicitud.fiscalYear;
        },
    },
});
App.config.globalProperties.$formatNumber = formatNumber;
App.mount("#myapp");
