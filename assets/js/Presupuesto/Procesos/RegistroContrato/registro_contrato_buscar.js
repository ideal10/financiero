/**
 * Presupuesto > Registro de contratos: Buscar, con la búsqueda estándar
 * (assets/js/utils/buscador.js), en todas las vigencias.
 */
import Button from "../../../Components/button.js";
import { buscador } from "../../../utils/buscador.js";
import { estados, formatNumber, urlBase } from "./registro_contrato_comun.js";

const App = Vue.createApp({
    components: { "app-button": Button },
    mixins: [buscador({
        urlBase,
        desde: new Date().getFullYear() + "-01-01",
        articulo: "el registro",
        plural: "registros",
        filtros: { cdp: "", rp: "", adicion: "" },
        sinFechas: ["cdp", "rp"],
    })],
    data() {
        return { estados };
    },
    mounted() {
        this.getBusqueda(this.intPagina);
    },
    methods: {
        /** Se abre por su id: el consecutivo se repite en cada vigencia. */
        abrir(id) {
            window.location.href = urlBase + "editar/" + id;
        },
        urlCdp(registro) {
            return base_url + "/presupuesto/procesos/cdp/ver/" + registro.cdp + "?vigencia=" + registro.fiscalYear;
        },
    },
});
App.config.globalProperties.$formatNumber = formatNumber;
App.mount("#myapp");
