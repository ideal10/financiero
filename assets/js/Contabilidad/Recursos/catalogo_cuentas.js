/**
 * Contabilidad > Recursos > Catálogo de cuentas NICSP > Crear and Ver.
 * Buscar has its own script, catalogo_cuentas_buscar.js.
 *
 * The server checks the account again when saving; the check on the code
 * field only fills the nature and type and warns early.
 */
import { CREAR, VER, pantallaComun } from "../../Tesoreria/pantalla_comun.js";
import { EstadoFormulario, huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";

/** The actions of cambioEstado. */
const ANULAR = "0";
const ELIMINAR = "1";

const NATURALEZAS = { DEBITO: "Débito", CREDITO: "Crédito" };

const app = {
    mixins: [pantallaComun(base_url + "/Contabilidad/Recursos/CatalogoCuentas/")],
    data() {
        return {
            NATURALEZAS,
            intPagina: 0,
            txtCuenta: "",
            txtDescripcion: "",
            selectNaturaleza: "",
            /** Mayor or Auxiliar: the code gives it. */
            strTipo: "",
            strErrorCuenta: "",
            /** The code check in flight, so Guardar waits for it. */
            validacion: null,
            /** The account as loaded or last saved (Ver only). */
            objGuardada: { descripcion: "", naturaleza: "", estado: "" },
        };
    },

    computed: {
        /** Crear: something was typed; Ver: the description or nature differs from the saved one. */
        hayCambios() {
            if (this.intPagina === CREAR) {
                return this.txtCuenta.trim() !== "" || this.txtDescripcion.trim() !== "";
            }
            return this.isCargado && huella(this.editables()) !== this.strGuardado;
        },

        /** Only these can be deactivated or deleted. */
        isAuxiliar() {
            return this.strTipo === "Auxiliar";
        },

        requisitos() {
            return [
                ...(this.intPagina === CREAR ? [{ nombre: "Número de cuenta válido", listo: this.strTipo !== "" }] : []),
                { nombre: "Descripción", listo: this.txtDescripcion.trim() !== "" },
                { nombre: "Naturaleza", listo: this.selectNaturaleza in NATURALEZAS },
            ];
        },
    },

    mounted() {
        this.intPagina = Number(this.$refs.pageType.value);
        protegerSalida(() => this.hayCambios);
        if (this.intPagina === VER) {
            this.getView();
        }
    },

    methods: {
        nombreNaturaleza: (naturaleza) => NATURALEZAS[naturaleza] ?? naturaleza,

        /** The values Ver lets the user change. */
        editables() {
            return { descripcion: this.txtDescripcion, naturaleza: this.selectNaturaleza };
        },

        /** Another code: what the previous one gave no longer counts, nor does its answer if it is still coming. */
        olvidarRevision() {
            this.intPeticion++;
            this.validacion = null;
            this.strTipo = "";
            this.strErrorCuenta = "";
        },

        validaCuentaContable() {
            this.txtCuenta = this.txtCuenta.trim();
            this.olvidarRevision();
            this.selectNaturaleza = "";
            if (this.txtCuenta !== "") {
                this.validacion = this.revisarCuenta();
            }
        },

        async revisarCuenta() {
            const peticion = this.intPeticion;
            const objData = await this.post("validaCuenta", { cuenta: this.txtCuenta });
            if (peticion !== this.intPeticion) {
                return;
            }
            if (objData.status) {
                this.selectNaturaleza = objData.nature;
                this.strTipo = objData.type;
            } else {
                this.strErrorCuenta = objData.msg;
            }
        },

        async getView() {
            const cuenta = this.$refs.intConsecutivo.value;
            const objData = await this.post("getInitialView", { cuenta });
            if (!objData.status) {
                this.strError = objData.msg;
                return;
            }
            const { nombre: descripcion, naturaleza, tipo, estado } = objData.data;
            this.strCodigo = cuenta;
            this.txtCuenta = cuenta;
            this.strTipo = tipo;
            this.txtDescripcion = descripcion;
            this.selectNaturaleza = naturaleza;
            this.marcarGuardada(estado);
            this.isCargado = true;
        },

        marcarGuardada(estado) {
            this.objGuardada = { ...this.editables(), estado };
            this.strGuardado = huella(this.editables());
        },

        /** The account stays, inactive; what is being edited is not lost. */
        async anular() {
            if (await this.cambiarEstado(ANULAR, "¿Anular la cuenta?", "Queda en el catálogo, inactiva.")) {
                this.objGuardada.estado = "N";
                this.avisarHecho("Cuenta anulada.");
            }
        },

        async eliminar() {
            if (await this.cambiarEstado(ELIMINAR, "¿Eliminar la cuenta?", "Solo se elimina si nunca se ha usado; no se puede deshacer.")) {
                await this.avisarHecho("Cuenta eliminada.");
                permitirSalida();
                window.location.href = base_url + "/contabilidad/recursos/catalogo-cuentas/buscar";
            }
        },

        /** Asks and does it; whether it was done. */
        async cambiarEstado(accion, titulo, texto) {
            if (this.isLoading || !(await this.confirmar(titulo, `Cuenta ${this.txtCuenta} - ${this.objGuardada.descripcion}. ${texto}`))) {
                return false;
            }
            this.isLoading = true;
            const objData = await this.post("cambioEstado", { cuenta: this.txtCuenta, tipo: accion });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg, "warning");
            }
            return objData.status;
        },

        avisarHecho(titulo) {
            return Swal.fire({ icon: "success", title: titulo, showConfirmButton: false, timer: 1500 });
        },

        /** Crear saves a new account and opens it; Ver saves the changes and stays. */
        async save() {
            await this.validacion;
            const isNueva = this.intPagina === CREAR;
            if (this.isLoading || (!isNueva && !this.isCargado) || !(await this.estaCompleto())) {
                return;
            }
            if (!(await this.confirmar(isNueva ? "¿Guardar la cuenta?" : "¿Guardar los cambios?", `Cuenta ${this.txtCuenta}.`)) || this.isLoading) {
                return;
            }

            this.isLoading = true;
            const objData = await this.post(isNueva ? "save" : "update", { cuenta: this.txtCuenta, ...this.editables() });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            if (!isNueva) {
                this.txtDescripcion = this.txtDescripcion.trim().replace(/\s+/g, " ");
                this.marcarGuardada(this.objGuardada.estado);
            }
            await this.avisarHecho(objData.msg);
            if (isNueva) {
                permitirSalida();
                window.location.href = base_url + "/contabilidad/recursos/catalogo-cuentas/ver/" + encodeURIComponent(objData.cuenta);
            }
        },
    },
};

const App = Vue.createApp(app);
App.component("estado-formulario", EstadoFormulario);
App.mount("#myapp");
