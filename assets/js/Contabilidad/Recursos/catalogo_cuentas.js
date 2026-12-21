/**
 * Contabilidad > Recursos > Catálogo de cuentas NICSP > Crear and Ver.
 * Buscar has its own script, catalogo_cuentas_buscar.js.
 *
 * The server checks the account again when saving; the check on the code
 * field only fills the nature and type and warns early.
 */
import { EstadoFormulario, huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
const CONTROLLER_URL = base_url + "/Contabilidad/Recursos/CatalogoCuentas";
const PAGE_CREATE = 1;
const PAGE_VIEW = 2;

const app = {
    data() {
        return {
            isLoading: false,
            txtCuenta: "",
            txtDescripcion: "",
            selectNaturaleza: "",
            selectTipo: "",
            /** The code check in flight, so Guardar waits for it. */
            validacion: null,
            intPagina: 0,
            /** The editable values as loaded or last saved (Ver only). */
            strGuardado: huella({ descripcion: "", naturaleza: "" }),
        };
    },

    computed: {
        /** Crear: something was typed; Ver: the description or nature differs from the saved one. */
        hayCambios() {
            if (this.intPagina == PAGE_CREATE) {
                return this.txtCuenta.trim() !== "" || this.txtDescripcion.trim() !== "";
            }
            return this.intPagina == PAGE_VIEW && huella(this.editables()) !== this.strGuardado;
        },
    },

    mounted() {
        this.intPagina = Number(this.$refs.pageType.value);
        protegerSalida(() => this.hayCambios);
        if (this.intPagina == PAGE_VIEW) {
            this.getView();
        }
    },

    methods: {
        post(action, fields) {
            const formData = new FormData();
            for (const [name, value] of Object.entries(fields)) {
                formData.append(name, value);
            }
            return fetch(CONTROLLER_URL + "/" + action, { method: "POST", body: formData }).then((response) => response.json());
        },

        /** The values Ver lets the user change. */
        editables() {
            return { descripcion: this.txtDescripcion, naturaleza: this.selectNaturaleza };
        },

        view(code) {
            window.location.href = base_url + "/contabilidad/recursos/catalogo-cuentas/ver/" + encodeURIComponent(code);
        },

        /* --------------------------
            CREAR
        --------------------------- */
        validaCuentaContable() {
            this.txtCuenta = this.txtCuenta.trim();
            this.selectNaturaleza = "";
            this.selectTipo = "";
            if (this.txtCuenta == "") {
                this.validacion = null;
                return null;
            }

            this.validacion = this.post("validaCuenta", { cuenta: this.txtCuenta }).then((objData) => {
                if (objData.status) {
                    this.selectNaturaleza = objData.nature;
                    this.selectTipo = objData.type;
                } else {
                    Swal.fire(objData.msg, "", "warning");
                    this.txtCuenta = "";
                }
                return objData.status;
            });
            return this.validacion;
        },

        async save() {
            if (this.validacion) {
                await this.validacion;
            }
            if (this.txtCuenta == "" || this.txtDescripcion.trim() == "" || this.selectNaturaleza == "" || this.selectTipo == "") {
                Swal.fire("Todos los campos con (*) son obligatorios", "", "warning");
                return;
            }

            const result = await mostrarConfirmacion("guardar esta cuenta contable", "guardar");
            if (!result.isConfirmed || this.isLoading) {
                return;
            }

            this.isLoading = true;
            const objData = await this.post("save", {
                cuenta: this.txtCuenta,
                descripcion: this.txtDescripcion,
                naturaleza: this.selectNaturaleza,
            });
            this.isLoading = false;

            Swal.fire(objData.msg, "", objData.status ? "success" : "warning");
            if (objData.status) {
                permitirSalida();
                setTimeout(() => this.view(objData.cuenta), 1500);
            }
        },

        /* --------------------------
            VER
        --------------------------- */
        async getView() {
            const cuenta = this.$refs.intConsecutivo.value;
            const objData = await this.post("getInitialView", { cuenta });
            if (objData.status) {
                this.txtCuenta = cuenta;
                this.txtDescripcion = objData.data.nombre;
                this.selectNaturaleza = objData.data.naturaleza;
                this.selectTipo = objData.data.tipo;
                this.strGuardado = huella(this.editables());
            } else {
                Swal.fire(objData.msg, "", "warning");
            }
        },

        async update() {
            if (this.txtCuenta == "" || this.txtDescripcion.trim() == "" || this.selectNaturaleza == "") {
                Swal.fire("Todos los campos con (*) son obligatorios", "", "warning");
                return;
            }

            const result = await mostrarConfirmacion("actualizar datos de la cuenta contable", "actualizar");
            if (!result.isConfirmed || this.isLoading) {
                return;
            }

            this.isLoading = true;
            const objData = await this.post("update", {
                cuenta: this.txtCuenta,
                descripcion: this.txtDescripcion,
                naturaleza: this.selectNaturaleza,
            });
            this.isLoading = false;

            Swal.fire(objData.msg, "", objData.status ? "success" : "warning");
            if (objData.status) {
                this.txtDescripcion = this.txtDescripcion.trim().replace(/\s+/g, " ");
                this.strGuardado = huella(this.editables());
            }
        },
    },
};

const App = Vue.createApp(app);
App.component("estado-formulario", EstadoFormulario);
App.mount("#myapp");
