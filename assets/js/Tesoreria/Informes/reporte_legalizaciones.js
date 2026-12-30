/**
 * Tesorería > Informes > Reporte de legalizaciones: las obligaciones de comisión con
 * lo legalizado, lo devuelto y el saldo, con la búsqueda estándar
 * (assets/js/utils/buscador.js). Guía: docs/es/tesoreria/reporte-legalizaciones.md.
 */
import Button from "../../Components/button.js";
import { formatNumber } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { buscador } from "../../utils/buscador.js";

const urlPagos = base_url + "/tesoreria/pagos/";

/** Los de Comision::STATUSES, con su color. */
const estados = {
    PENDIENTE: { texto: "Sin legalizar", clase: "badge-warning" },
    PARCIAL: { texto: "Con saldo", clase: "badge-warning" },
    CERRADA: { texto: "Sin saldo", clase: "badge-success" },
    EXCEDIDA: { texto: "Excedida", clase: "badge-danger" },
};

const App = Vue.createApp({
    components: { "app-button": Button },
    mixins: [buscador({
        urlBase: base_url + "/tesoreria/informes/reporte-legalizaciones/",
        desde: new Date().getFullYear() + "-01-01",
        articulo: "la comisión de la obligación",
        plural: "comisiones",
        filtros: { legalizacion: "", devolucion: "" },
        sinFechas: ["legalizacion", "devolucion"],
    })],
    data() {
        return {
            estados,
            urlLegalizacion: urlPagos + "legalizacion-comision/ver/",
            urlDevolucion: urlPagos + "devolucion-comision/ver/",
            objTotales: { net: 0, settled: 0, refunded: 0, balance: 0 },
        };
    },
    mounted() {
        this.getBusqueda(1);
    },
    methods: {
        alBuscar(objData) {
            this.objTotales = objData.totales;
        },
        abrir(numero) {
            window.open(urlPagos + "obligaciones/ver/" + numero, "_blank");
        },
    },
});
App.config.globalProperties.$formatNumber = formatNumber;
App.mount("#myapp");
