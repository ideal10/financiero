/**
 * Tesorería > Herramientas > Cambio de Banco: el menú, Buscar y Ver de cada tipo
 * de documento y el historial de todos. Los datos vienen de
 * app/Http/Controllers/Tesoreria/Herramientas/CambioBancoController.php (ver
 * docs/es/tesoreria/cambio-banco.md).
 *
 * La vista dice el tipo en #tipoDocumento, que va también en las rutas.
 */
import { permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
import { ventanaCuentas } from "../cuentas_bancarias.js";
import { documentoComun, montar, VER, ymd } from "../documento_comun.js";

const URL_BASE = base_url + "/tesoreria/cambio-banco/";
const hoy = new Date();
const clases = { sin: "badge-success", cambiado: "badge-info", tope: "badge-warning", inactivo: "badge-danger" };
/** No está en el menú, que no busca nada. */
const { value: tipo = "", dataset = {} } = document.getElementById("tipoDocumento") ?? {};
const isPago = dataset.pago === "1";

montar({
    mixins: [ventanaCuentas, documentoComun({
        urlBase: URL_BASE + tipo + "/",
        parametro: "documento",
        articulo: dataset.articulo,
        plural: dataset.plural,
        desde: tipo === "historial" ? "" : ymd(new Date(hoy.getFullYear(), 0, 1)),
        alAnular: "",
        filtros: tipo === "historial" ? { tipo: "" } : { relacionado: "", cuenta: "" },
        sinFechas: tipo === "historial" ? [] : ["relacionado"],
    })],
    data() {
        return {
            isEditable: false,
            objCuenta: null,
            /** Cómo queda el pago: transferencia o cheque; vacío en los recaudos. */
            strForma: "",
            strReferencia: "",
            strCausa: "",
            /** Las formas en que llegó arrCuentas: con cheque son otras. */
            strFormaCuentas: null,
        };
    },
    computed: {
        /** El documento y su comprobante quedaron en cuentas distintas. */
        isDescuadrado() {
            return this.objDocumento.stored_account !== this.objDocumento.account;
        },
        isOtraCuenta() {
            return this.objCuenta !== null && this.objCuenta.account !== this.objDocumento.account;
        },
        isOtroPago() {
            return isPago && (this.strForma !== this.formaActual || this.strReferencia.trim() !== this.objDocumento.reference);
        },
        /** Un pago viejo puede no decir su forma. */
        formaActual() {
            return this.objDocumento.method || "transferencia";
        },
        hayCambios() {
            return this.isEditable && this.objDocumento !== null && (this.isOtraCuenta || this.isOtroPago || this.strCausa.trim() !== "");
        },
        isSinSaldo() {
            return isPago && this.isOtraCuenta && this.objCuenta.balance < this.objDocumento.amount;
        },
        avisos() {
            const { amount, balance, account } = this.objDocumento;
            const avisos = [];
            if (this.isSinSaldo) {
                avisos.push(`La cuenta no tiene saldo en libros para este pago de $${this.$formatNumber(amount)}: elija otra.`);
            }
            if (!isPago && this.isOtraCuenta && account !== "" && amount > 0 && balance - amount < 0) {
                avisos.push(`Al sacar este recaudo, la cuenta contable ${account} queda con un saldo negativo en libros de $${this.$formatNumber(amount - balance)}.`);
            }
            return avisos;
        },
        /** Lo que hace falta para guardar; el servidor lo revisa otra vez. */
        requisitos() {
            return [
                { nombre: "la cuenta bancaria", listo: this.objCuenta !== null },
                { nombre: "el número del cheque", listo: this.strForma !== "cheque" || this.strReferencia.trim() !== "" },
                { nombre: "la causa del cambio", listo: this.strCausa.trim() !== "" },
                { nombre: "una cuenta con saldo para el pago", listo: !this.isSinSaldo },
            ];
        },
    },
    mounted() {
        this.isEditable = this.$refs.editable?.value === "1";
        if (Number(this.$refs.pageType.value) === VER) {
            protegerSalida(() => this.hayCambios);
        }
    },
    methods: {
        claseEstado(estado) {
            return clases[estado] ?? "badge-warning";
        },

        /** Desde el historial: el documento de cada cambio es de su propio tipo. */
        abrirCambio(cambio) {
            window.location.href = URL_BASE + cambio.type + "/ver/" + cambio.number;
        },

        async alCargarDocumento({ documento }) {
            if (!this.isEditable) {
                return;
            }
            if (isPago) {
                this.strForma = documento.method || "transferencia";
                this.strReferencia = documento.reference;
            }
            await this.cargarCuentas();
            // Un pago puede cambiar solo de cheque a transferencia, en la misma cuenta.
            this.objCuenta = isPago ? this.arrCuentas.find((cuenta) => cuenta.account === documento.account) ?? null : null;
        },

        async cargarCuentas() {
            const forma = this.strForma;
            const objData = await this.post("cuentas", { documento: this.$refs.intConsecutivo.value, forma });
            // Una respuesta que llega tarde no reemplaza la de la última forma.
            if (forma !== this.strForma) {
                return;
            }
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrCuentas = objData.cuentas;
            this.strFormaCuentas = forma;
        },

        async elegirForma(forma) {
            if (forma === this.strForma) {
                return;
            }
            this.strForma = forma;
            this.strReferencia = forma === this.objDocumento.method ? this.objDocumento.reference : "";
            await this.cargarCuentas();
            this.objCuenta = this.arrCuentas.find((cuenta) => cuenta.account === this.objCuenta?.account) ?? null;
        },

        abrirCuentas() {
            if (this.strFormaCuentas !== this.strForma) {
                this.alerta("Espere a que carguen las cuentas.", "warning");
                return;
            }
            this.mostrarCuentas();
        },

        elegirCuenta(cuenta) {
            if (dataset.numero === "1" && !this.tieneNumero(cuenta)) {
                return;
            }
            this.objCuenta = cuenta;
            this.isModalCuentas = false;
        },

        async save() {
            if (this.isLoading || !this.objDocumento) {
                return;
            }
            const faltantes = this.requisitos.filter((requisito) => !requisito.listo);
            if (faltantes.length > 0) {
                this.alerta("Falta: " + faltantes.map((requisito) => requisito.nombre).join(", ") + ".", "warning");
                return;
            }
            if (!this.isOtraCuenta && !this.isOtroPago && !this.isDescuadrado) {
                this.alerta("El documento ya está en esa cuenta: escoja otra.", "warning");
                return;
            }
            const texto = [
                ...this.avisos,
                this.objDocumento.remaining === 1 ? "Es el último cambio: después no podrá volver a cambiarle el banco." : `Después le quedarán ${this.objDocumento.remaining - 1} cambios.`,
            ].join(" ").replace("quedarán 1 cambios", "quedará 1 cambio");
            const result = await Swal.fire({ icon: "question", title: `¿Pasar a la cuenta ${this.objCuenta.number || this.objCuenta.account}?`, text: texto, showCancelButton: true, confirmButtonText: "Sí, cambiar", cancelButtonText: "Cancelar" });
            if (!result.isConfirmed) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("guardar", {
                documento: this.objDocumento.number,
                cuenta: this.objCuenta.account,
                forma: this.strForma,
                referencia: this.strReferencia.trim(),
                causa: this.strCausa.trim(),
                version: this.objDocumento.version,
            });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: objData.msg, showConfirmButton: false, timer: 1800 });
            // El servidor decide si se puede volver a cambiar: se carga la página otra vez.
            permitirSalida();
            window.location.reload();
        },
    },
});
