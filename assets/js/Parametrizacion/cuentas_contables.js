/**
 * La ventana para escoger una cuenta contable
 * (Vistas/Parametrizacion/Tesoreria/_ventana_cuentas.php), como mixin. La comparten
 * Medios de Pago, Cuentas Bancarias y Variables de descuentos. La pantalla pone
 * `post(metodo, datos)` y la ruta POST `cuentas-contables`, que responde
 * {status, data: [{code, name}], total}.
 */
export const vacio = () => ({ code: "", name: "" });

export const ventanaCuentasContables = {
    data: () => ({
        objCuenta: vacio(),
        isModalCuentas: false,
        strBuscarCuenta: "",
        arrCuentas: [],
        intTotalCuentas: 0,
        isBuscandoCuentas: false,
        intPeticionCuentas: 0,
    }),
    methods: {
        abrirCuentas() {
            this.strBuscarCuenta = "";
            this.arrCuentas = [];
            this.intTotalCuentas = 0;
            this.isModalCuentas = true;
            this.buscarCuentas();
            this.$nextTick(() => this.$refs.buscarCuenta?.focus());
        },

        buscarCuentasAlEscribir() {
            clearTimeout(this.intEsperaCuentas);
            this.intEsperaCuentas = setTimeout(() => this.buscarCuentas(), 300);
        },

        async buscarCuentas() {
            clearTimeout(this.intEsperaCuentas);
            const peticion = ++this.intPeticionCuentas;
            this.isBuscandoCuentas = true;
            const objData = await this.post("cuentas-contables", { buscar: this.strBuscarCuenta });
            if (peticion !== this.intPeticionCuentas) {
                return;
            }
            this.isBuscandoCuentas = false;
            this.arrCuentas = objData.status ? objData.data : [];
            this.intTotalCuentas = objData.total ?? this.arrCuentas.length;
            if (!objData.status) {
                Swal.fire({ icon: "error", title: "Error!", text: objData.msg, confirmButtonText: "Continuar" });
            }
        },

        elegirCuenta({ code, name }) {
            this.objCuenta = { code, name };
            this.isModalCuentas = false;
        },
    },
};
