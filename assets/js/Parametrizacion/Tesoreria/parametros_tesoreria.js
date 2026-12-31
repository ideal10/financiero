/**
 * Parametrización > Parámetros Tesorería. The data comes from
 * app/Http/Controllers/Parametrizacion/Tesoreria/ParametrosTesoreriaController.php, which reads and
 * saves it through Modules\Tesoreria\Parametros. Saving sends the whole list of
 * cash boxes; a saved box cannot be removed, only deactivated.
 */
import { EstadoFormulario, huella, protegerSalida } from "../../utils/cambios_sin_guardar.js";
import { enMiles, parseNumber } from "../../utils/numeros.js";

const urlControlador = base_url + "/Parametrizacion/Tesoreria/ParametrosTesoreria";

/** The account fields, by their key in the settings, with what the system uses them for. */
const camposCuenta = [
    { clave: "transfer_account", etiqueta: "Cuenta traslados bancarios", ayuda: "Se usa al contabilizar los traslados entre cuentas bancarias." },
    { clave: "thousands_account", etiqueta: "Cuenta a miles", ayuda: "Recibe el ajuste por redondeo a los miles en pagos a terceros y recibos de caja." },
    { clave: "bridge_account", etiqueta: "Cuenta puente", ayuda: "Se usa en los abonos a los acuerdos de pago de predial." },
    { clave: "short_account", etiqueta: "Cuenta menor valor pagado", ayuda: "Recibe lo que falta cuando un recibo de caja se paga por menos de lo liquidado, hasta el tope." },
    { clave: "credit_account", etiqueta: "Cuenta saldos a favor", ayuda: "Recibe lo que sobra cuando un recibo de caja lo deja a favor del contribuyente." },
];

const opcionesRetenciones = [
    { valor: "1", texto: "Cuentas por pagar" },
    { valor: "2", texto: "Egresos" },
];

/** A key for each row of the boxes, also for those not saved yet. */
let siguienteClave = 1;

/** Milliseconds to wait after the last keystroke before searching. */
const PAUSA_BUSQUEDA = 350;

const parametrosVacios = () => ({
    treasurer: "",
    treasurer_name: "",
    withholdings_posted_in: "",
    transfer_account: "",
    thousands_account: "",
    bridge_account: "",
    short_account: "",
    short_limit: 0,
    excess_income: "",
    credit_account: "",
    cash_boxes: [],
});

/** What the server saves, to tell whether the screen has unsaved changes. */
const huellaParametros = (parametros) => huella({
    treasurer: parametros.treasurer,
    withholdings_posted_in: parametros.withholdings_posted_in,
    transfer_account: parametros.transfer_account,
    thousands_account: parametros.thousands_account,
    bridge_account: parametros.bridge_account,
    short_account: parametros.short_account,
    short_limit: parametros.short_limit,
    excess_income: parametros.excess_income,
    credit_account: parametros.credit_account,
    cash_boxes: parametros.cash_boxes.map(({ id, name, account, is_primary, is_active }) => ({ id, name: name.trim(), account, is_primary, is_active })),
});

const app = {
    data() {
        return {
            isLoading: false,
            isCargado: false,
            isBuscando: false,
            isPuedeGuardar: false,
            /** Whether a save was tried, so empty new rows are not marked before that. */
            isIntentoGuardar: false,
            strModal: "",
            strBuscarModal: "",
            arrModal: [],
            intMaximoFilas: 200,
            temporizadorBusqueda: null,
            /** Where the account picked goes: a key of camposCuenta or the index of a box. */
            destinoCuenta: null,
            arrCamposCuenta: camposCuenta,
            arrOpcionesRetenciones: opcionesRetenciones,
            objParametros: parametrosVacios(),
            /** Los ingresos activos, para el del mayor valor pagado. */
            arrIngresos: [],
            /** El tope como se escribe, con comas; el número está en short_limit. */
            strTope: "",
            objNombresCuentas: {},
            strGuardado: huellaParametros(parametrosVacios()),
        };
    },
    computed: {
        hayCambios() {
            return this.isCargado && this.isPuedeGuardar && huellaParametros(this.objParametros) !== this.strGuardado;
        },
        intCajasActivas() {
            return this.objParametros.cash_boxes.filter((caja) => caja.is_active).length;
        },
        intCajasInactivas() {
            return this.objParametros.cash_boxes.length - this.intCajasActivas;
        },
        /** The field or box the account picker is choosing for. */
        strDestinoCuenta() {
            if (typeof this.destinoCuenta === "number") {
                const caja = this.objParametros.cash_boxes[this.destinoCuenta];
                return caja ? caja.name.trim() || "caja nueva" : "";
            }
            const campo = camposCuenta.find((campo) => campo.clave === this.destinoCuenta);
            return campo ? campo.etiqueta : "";
        },
        /** A list-wide problem of the boxes, shown under the table after a save was tried. */
        strErrorCajas() {
            const cajas = this.objParametros.cash_boxes;
            if (!this.isIntentoGuardar || !cajas.length) {
                return "";
            }
            const principal = cajas.find((caja) => caja.is_primary);
            if (!principal) {
                return "Marque cuál es la caja principal.";
            }
            if (!principal.is_active) {
                return "La caja principal no puede estar inactiva.";
            }
            return "";
        },
    },
    mounted() {
        protegerSalida(() => this.hayCambios);
        this.getDatos();
        document.addEventListener("keyup", (event) => {
            if (event.key === "Escape" && this.strModal) {
                this.cerrarModal();
            }
        });
    },
    methods: {
        enMiles,
        parseNumber,

        async post(metodo, datos = {}) {
            const formData = new FormData();
            Object.entries(datos).forEach(([clave, valor]) => formData.append(clave, valor));
            try {
                const response = await fetch(urlControlador + "/" + metodo, { method: "POST", body: formData });
                return await response.json();
            } catch (error) {
                return { status: false, msg: "No se pudo comunicar con el servidor." };
            }
        },

        alerta(texto, icono = "error") {
            Swal.fire({ icon: icono, title: icono === "error" ? "Error!" : "", text: texto, confirmButtonText: "Continuar" });
        },

        /** Shows the settings as the server answered them. */
        mostrar(objData) {
            this.objParametros = {
                ...objData.parametros,
                cash_boxes: objData.parametros.cash_boxes.map((caja) => ({ ...caja, key: siguienteClave++ })),
            };
            this.objNombresCuentas = objData.nombres_cuentas;
            this.strTope = this.objParametros.short_limit ? this.objParametros.short_limit.toLocaleString("en-US", { maximumFractionDigits: 2 }) : "";
            this.strGuardado = huellaParametros(this.objParametros);
            this.isIntentoGuardar = false;
            this.isCargado = true;
        },

        async getDatos() {
            this.isLoading = true;
            const objData = await this.post("getDatos");
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.isPuedeGuardar = objData.puede_guardar;
            this.arrIngresos = objData.ingresos;
            this.mostrar(objData);
        },

        async descartar() {
            const result = await Swal.fire({
                icon: "question",
                title: "¿Descartar los cambios sin guardar?",
                showDenyButton: true,
                confirmButtonText: "Descartar",
                denyButtonText: "Cancelar",
            });
            if (result.isConfirmed) {
                this.getDatos();
            }
        },

        nombreCuenta(codigo) {
            return codigo ? this.objNombresCuentas[codigo] || "" : "";
        },

        /**
         * The name of another box that already has the account, so the picker
         * can mark it. The box being edited does not count.
         */
        cajaConCuenta(codigo) {
            if (typeof this.destinoCuenta !== "number") {
                return "";
            }
            const caja = this.objParametros.cash_boxes.find((caja, index) => index !== this.destinoCuenta && caja.account === codigo);
            return caja ? caja.name.trim() || "otra caja" : "";
        },

        /** The problem of one field of a box, once a save was tried. */
        errorCaja(caja, campo) {
            if (!this.isIntentoGuardar) {
                return "";
            }
            const cajas = this.objParametros.cash_boxes;
            if (campo === "name") {
                const nombre = caja.name.trim().toLowerCase();
                if (nombre === "") {
                    return "Escriba el nombre.";
                }
                return cajas.some((otra) => otra !== caja && otra.name.trim().toLowerCase() === nombre) ? "Otra caja tiene este nombre." : "";
            }
            if (caja.account === "") {
                return "Elija la cuenta.";
            }
            return cajas.some((otra) => otra !== caja && otra.account === caja.account) ? "Otra caja tiene esta cuenta." : "";
        },

        cerrarModal() {
            clearTimeout(this.temporizadorBusqueda);
            this.strModal = "";
        },

        /** Searches when the user stops typing. */
        buscarConPausa(buscar) {
            clearTimeout(this.temporizadorBusqueda);
            this.temporizadorBusqueda = setTimeout(buscar, PAUSA_BUSQUEDA);
        },

        abrirModal(modal, referencia) {
            this.strModal = modal;
            this.strBuscarModal = "";
            this.arrModal = [];
            this.$nextTick(() => this.$refs[referencia]?.focus());
        },

        abrirTerceros() {
            if (!this.isPuedeGuardar) {
                return;
            }
            this.abrirModal("terceros", "buscarTercero");
            this.buscarTerceros();
        },

        async buscarTerceros() {
            clearTimeout(this.temporizadorBusqueda);
            this.isBuscando = true;
            const objData = await this.post("getTerceros", { buscar: this.strBuscarModal });
            this.isBuscando = false;
            this.arrModal = objData.status ? objData.data : [];
        },

        elegirTercero(tercero) {
            this.objParametros.treasurer = tercero.document;
            this.objParametros.treasurer_name = tercero.name;
            this.cerrarModal();
        },

        /** @param {string|number} destino a key of camposCuenta, or the index of a box */
        abrirCuentas(destino) {
            if (!this.isPuedeGuardar) {
                return;
            }
            this.destinoCuenta = destino;
            this.abrirModal("cuentas", "buscarCuenta");
            this.buscarCuentas();
        },

        async buscarCuentas() {
            clearTimeout(this.temporizadorBusqueda);
            this.isBuscando = true;
            const objData = await this.post("getCuentas", { buscar: this.strBuscarModal });
            this.isBuscando = false;
            this.arrModal = objData.status ? objData.data : [];
        },

        elegirCuenta(cuenta) {
            if (this.cajaConCuenta(cuenta.code)) {
                return;
            }
            if (typeof this.destinoCuenta === "number") {
                const caja = this.objParametros.cash_boxes[this.destinoCuenta];
                caja.account = cuenta.code;
                caja.account_name = cuenta.name;
            } else {
                this.objParametros[this.destinoCuenta] = cuenta.code;
                this.objNombresCuentas[cuenta.code] = cuenta.name;
            }
            this.cerrarModal();
        },

        /** A new box is the primary one when it is the first. Its name gets the focus. */
        agregarCaja() {
            const cajas = this.objParametros.cash_boxes;
            const caja = {
                id: null,
                key: siguienteClave++,
                name: cajas.length ? "" : "Caja principal",
                account: "",
                account_name: "",
                is_primary: cajas.length === 0,
                is_active: true,
            };
            cajas.push(caja);
            this.$nextTick(() => {
                const campo = this.$refs["nombreCaja" + caja.key];
                (Array.isArray(campo) ? campo[0] : campo)?.focus();
            });
        },

        quitarCaja(index) {
            const [caja] = this.objParametros.cash_boxes.splice(index, 1);
            if (caja.is_primary) {
                const activa = this.objParametros.cash_boxes.find((otra) => otra.is_active);
                if (activa) {
                    activa.is_primary = true;
                }
            }
        },

        /** The primary box must be active, so the one marked is activated. */
        marcarPrincipal(index) {
            this.objParametros.cash_boxes.forEach((caja, i) => {
                caja.is_primary = i === index;
            });
            this.objParametros.cash_boxes[index].is_active = true;
        },

        async save() {
            if (!this.isPuedeGuardar) {
                return;
            }
            this.isIntentoGuardar = true;
            const parametros = this.objParametros;
            const cajas = parametros.cash_boxes;
            if (parametros.withholdings_posted_in === "") {
                this.alerta("Seleccione dónde se contabilizan las retenciones.");
                return;
            }
            if (cajas.some((caja) => this.errorCaja(caja, "name") || this.errorCaja(caja, "account")) || this.strErrorCajas) {
                this.alerta("Revise las cajas marcadas en rojo.");
                return;
            }
            if (!this.hayCambios) {
                this.alerta("No hay cambios por guardar.", "info");
                return;
            }
            const result = await Swal.fire({
                icon: "question",
                title: "¿Guardar los parámetros de tesorería?",
                showDenyButton: true,
                confirmButtonText: "Guardar",
                denyButtonText: "Cancelar",
            });
            if (!result.isConfirmed) {
                return;
            }

            this.isLoading = true;
            const objData = await this.post("guardar", {
                treasurer: parametros.treasurer,
                withholdings_posted_in: parametros.withholdings_posted_in,
                transfer_account: parametros.transfer_account,
                thousands_account: parametros.thousands_account,
                bridge_account: parametros.bridge_account,
                short_account: parametros.short_account,
                short_limit: parametros.short_limit || "",
                excess_income: parametros.excess_income,
                credit_account: parametros.credit_account,
                cash_boxes: JSON.stringify(cajas.map(({ id, name, account, is_primary, is_active }) => ({ id, name, account, is_primary, is_active }))),
            });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.mostrar(objData);
            Swal.fire({ icon: "success", title: objData.msg, confirmButtonText: "Continuar", timer: 2500 });
        },
    },
};

const App = Vue.createApp(app);
App.component("estado-formulario", EstadoFormulario);
App.mount("#myapp");
