/**
 * Presupuesto > Registro de contratos > Buscar: lists the contract
 * registrations, opens one and annuls a pending one. The data comes from
 * RegistroContratoController (BusquedaRegistroContratoQuery; see
 * docs/es/presupuesto/registro-contrato.md). Replaces ccp-registroContratoBuscar.php.
 */
import { alerta, botones, estados, formatNumber, post, urlBase } from "./registro_contrato_comun.js";

const hoy = new Date();
const ymd = (fecha) => [fecha.getFullYear(), String(fecha.getMonth() + 1).padStart(2, "0"), String(fecha.getDate()).padStart(2, "0")].join("-");

const app = {
    data() {
        return {
            isLoading: false,
            strNumero: "",
            strCdp: "",
            strContrato: "",
            strSecop: "",
            strTercero: "",
            strObjeto: "",
            /* The legacy search started at January 1 of this year, until today. */
            strFechaInicial: hoy.getFullYear() + "-01-01",
            strFechaFinal: ymd(hoy),
            strEsAdicion: "",
            strPorPagina: "25",
            estados,
            arrResultados: [],
            intTotal: 0,
            intPagina: 1,
            intPaginas: 1,
            blnPuedeAnular: false,
            pausa: null,
        };
    },
    mounted() {
        this.buscar();
    },
    methods: {
        botones,

        buscarConPausa() {
            clearTimeout(this.pausa);
            this.pausa = setTimeout(() => this.buscar(), 300);
        },

        async buscar(pagina = 1) {
            this.intPagina = pagina;
            this.isLoading = true;
            const objData = await post("busqueda", {
                number: this.strNumero,
                cdp: this.strCdp,
                contract: this.strContrato,
                secop_code: this.strSecop,
                third_party: this.strTercero,
                purpose: this.strObjeto,
                date_from: this.strFechaInicial,
                date_to: this.strFechaFinal,
                is_addition: this.strEsAdicion,
                per_page: this.strPorPagina,
                page: pagina,
            });
            this.isLoading = false;
            if (!objData.status) {
                this.arrResultados = [];
                this.intTotal = 0;
                this.intPaginas = 1;
                alerta(objData.msg);
                return;
            }
            this.arrResultados = objData.data;
            this.intTotal = objData.total;
            this.intPaginas = objData.paginas;
            this.blnPuedeAnular = Boolean(objData.puede_anular);
        },

        elegirAdicion(valor) {
            this.strEsAdicion = valor;
            this.buscar();
        },

        enlace(registro) {
            return urlBase + "editar/" + registro.id;
        },

        abrir(registro) {
            window.location.href = this.enlace(registro);
        },

        async anular(registro) {
            const confirmacion = await Swal.fire({
                icon: "warning",
                title: "¿Está seguro de anular el registro " + registro.number + " de " + registro.fiscalYear + "?",
                showCancelButton: true,
                confirmButtonColor: "#d33",
                confirmButtonText: "Sí, anular",
                cancelButtonText: "Cancelar",
            });
            if (!confirmacion.isConfirmed) {
                return;
            }
            this.isLoading = true;
            const objData = await post("anular", { id: registro.id });
            this.isLoading = false;
            if (!objData.status) {
                alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: objData.msg, showConfirmButton: false, timer: 2000 });
            this.buscar(this.intPagina);
        },
    },
};

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.mount("#myapp");
