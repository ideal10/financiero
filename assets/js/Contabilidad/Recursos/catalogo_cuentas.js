/**
 * Contabilidad > Recursos > Catálogo de cuentas NICSP > Crear and Ver.
 * Buscar has its own script, catalogo_cuentas_buscar.js.
 *
 * The server checks the account again when saving; the check on the code
 * field only fills the nature and type and warns early.
 */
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
        };
    },

    mounted() {
        if (this.$refs.pageType.value == PAGE_VIEW) {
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
            }
        },
    },
};

const App = Vue.createApp(app);
App.mount("#myapp");
