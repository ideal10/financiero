/**
 * La ventana "Cuentas bancarias" (Vistas/Tesoreria/_documento/modal_cuentas.php),
 * la misma en todas las pantallas que escogen una cuenta de la entidad. Sirve en
 * Vue 3 y en las pantallas que siguen en Vue 2.
 *
 * La pantalla pone arrCuentas ({ number, holder, holder_name, account,
 * account_name, type }), la elegida en objCuenta y elegirCuenta(). Si tiene que
 * cargar o revisar algo antes de abrir, define su propio abrirCuentas() y llama a
 * mostrarCuentas().
 */
const sinTildes = (texto) => texto.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();

export const ventanaCuentas = {
    data() {
        return {
            arrCuentas: [],
            isModalCuentas: false,
            strBuscarCuenta: "",
        };
    },
    computed: {
        cuentasFiltradas() {
            const texto = sinTildes(this.strBuscarCuenta.trim());
            return this.arrCuentas.filter((cuenta) => sinTildes([cuenta.number, cuenta.holder, cuenta.holder_name, cuenta.account, cuenta.account_name].join(" ")).includes(texto));
        },
    },
    methods: {
        mostrarCuentas() {
            this.strBuscarCuenta = "";
            this.isModalCuentas = true;
            this.$nextTick(() => this.$refs.buscarCuenta?.focus());
        },

        abrirCuentas() {
            this.mostrarCuentas();
        },

        /** Para los documentos que guardan la cuenta por su número: sin él no se puede usar. */
        tieneNumero(cuenta) {
            if (cuenta.number.trim() !== "") {
                return true;
            }
            Swal.fire({ icon: "warning", title: "Atención!", text: "Esa cuenta no tiene número de cuenta bancaria: complételo en las cuentas bancarias o elija otra.", confirmButtonText: "Continuar" });
            return false;
        },
    },
};

/**
 * Todas las cuentas activas, de las pantallas que las piden a
 * getPaginacionCuentasBancarias() (Librerias/core/Paginacion.php). `banco`
 * conserva la fila original, que es la que esas pantallas guardan.
 */
export async function cuentasPaginadas(url) {
    const formData = new FormData();
    ["fecha_inicial", "fecha_final", "codigo", "tercero", "tipo_egreso", "buscar", "estado", "liquidacion"].forEach((campo) => formData.append(campo, ""));
    formData.append("tipo", "bancos");
    formData.append("paginas", "0");
    formData.append("pagina", "1");
    const response = await fetch(url, { method: "POST", body: formData });
    const objData = await response.json();
    return (objData.data || [])
        .map((banco) => ({ number: banco.cuenta_banco, holder: banco.tercero, holder_name: banco.nombre, account: banco.cuenta, account_name: banco.nombre_cuenta, type: banco.tipo, balance: Number(banco.balance ?? 0), banco }))
        .sort((a, b) => a.account.localeCompare(b.account));
}
