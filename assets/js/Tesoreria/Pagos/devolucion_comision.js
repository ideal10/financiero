/**
 * Tesorería > Devolución de comisión: crear, buscar y ver. Los datos vienen de
 * app/Http/Controllers/Tesoreria/Pagos/DevolucionComisionController.php (ver
 * docs/es/tesoreria/devolucion-comision.md). Buscar, Ver y Anular están en
 * documento_comun.js; aquí queda el formulario de Crear.
 */
import { enMiles, parseNumber } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { documentoComun, montar, ymd } from "../documento_comun.js";

const hoy = new Date();

montar({
    mixins: [documentoComun({
        urlBase: base_url + "/tesoreria/pagos/devolucion-comision/",
        parametro: "devolucion",
        articulo: "la devolución",
        desde: `${hoy.getFullYear()}-01-01`,
        alAnular: "También se anula su comprobante contable, y la obligación queda disponible para otra devolución.",
        plural: "devoluciones",
        filtros: { obligacion: "", cuenta: "" },
        sinFechas: ["obligacion"],
    })],
    data() {
        return {
            strFecha: ymd(hoy),
            strObligacion: "",
            objObligacion: null,
            objCuenta: null,
            strValor: "",
            strDetalle: "",
            arrCuentas: [],

            // Ventana de búsqueda: "obligaciones" se busca en el servidor; "cuentas", en la lista cargada.
            strModal: "",
            strBuscarModal: "",
            arrObligaciones: [],
            isBuscandoModal: false,
            intEspera: null,
            intPeticion: 0,
        };
    },
    computed: {
        /** La fecha viene puesta: no cuenta como cambio. */
        hayCambios() {
            return this.objObligacion !== null || this.objCuenta !== null || this.strValor !== "" || this.strDetalle.trim() !== "";
        },
        valorNumerico() {
            return parseNumber(this.strValor);
        },
        saldo() {
            return this.objObligacion ? this.objObligacion.value - this.valorNumerico : 0;
        },
        isValorExcedido() {
            return this.objObligacion !== null && this.saldo < -0.004;
        },
        cuentasFiltradas() {
            const buscar = this.strBuscarModal.trim().toLowerCase();
            return this.arrCuentas.filter((e) => [e.number, e.bank, e.type, e.account].some((valor) => String(valor).toLowerCase().includes(buscar)));
        },
        /** Lo que hace falta para guardar; DevolucionComisionRecorder lo revisa otra vez. */
        requisitos() {
            return [
                { nombre: "Fecha", listo: this.strFecha !== "" },
                { nombre: "Obligación", listo: this.objObligacion !== null },
                { nombre: "Cuenta bancaria", listo: this.objCuenta !== null },
                { nombre: "Valor mayor que cero y hasta el de la obligación", listo: this.valorNumerico > 0 && !this.isValorExcedido },
                { nombre: "Detalle", listo: this.strDetalle.trim() !== "" },
            ];
        },
    },
    methods: {
        enMiles,

        async iniciarCrear() {
            const objData = await this.post("datos-iniciales");
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrCuentas = objData.cuentas;
        },

        abrirModal(tipo) {
            this.strModal = tipo;
            this.strBuscarModal = "";
            if (tipo === "obligaciones") {
                this.arrObligaciones = [];
                this.buscarObligaciones();
            }
        },

        buscarModalAlEscribir() {
            if (this.strModal === "obligaciones") {
                clearTimeout(this.intEspera);
                this.intEspera = setTimeout(() => this.buscarObligaciones(), 300);
            }
        },

        async buscarObligaciones() {
            const peticion = ++this.intPeticion;
            this.isBuscandoModal = true;
            const objData = await this.post("obligaciones", { buscar: this.strBuscarModal });
            // Una respuesta que llega tarde no reemplaza la de la última búsqueda.
            if (peticion !== this.intPeticion) {
                return;
            }
            this.isBuscandoModal = false;
            this.arrObligaciones = objData.status ? objData.data : [];
            if (!objData.status) {
                this.alerta(objData.msg);
            }
        },

        /** El número de obligación digitado. */
        async buscarObligacion() {
            const obligacion = this.strObligacion.trim();
            this.objObligacion = null;
            if (obligacion === "") {
                return;
            }
            const objData = await this.post("obligacion", { obligacion });
            if (!objData.status) {
                this.strObligacion = "";
                this.alerta(objData.msg, "warning");
                return;
            }
            this.elegirObligacion(objData.obligacion);
        },

        elegirObligacion(obligacion) {
            this.objObligacion = obligacion;
            this.strObligacion = obligacion.number;
            this.strModal = "";
        },

        elegirCuenta(cuenta) {
            this.objCuenta = cuenta;
            this.strModal = "";
        },

        save() {
            this.guardarDocumento({
                fecha: this.strFecha,
                obligacion: this.objObligacion?.number ?? "",
                cuenta_bancaria: this.objCuenta?.number ?? "",
                valor: this.valorNumerico,
                detalle: this.strDetalle,
            });
        },
    },
});
