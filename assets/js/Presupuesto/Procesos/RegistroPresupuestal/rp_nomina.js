/**
 * Presupuesto > Registro presupuestal > Nómina empleados: hace los RP (201)
 * de un CDP de nómina, uno por funcionario. Los datos vienen de
 * app/Http/Controllers/Presupuesto/Procesos/RegistroPresupuestal/RpNominaController.php.
 * Aquí solo se escogen la fecha, el contrato, el objeto y las cuentas
 * bancarias: el servidor vuelve a leer el CDP al guardar y revisa todas las
 * reglas (ver docs/es/presupuesto/rp-nomina.md).
 */
import { ElegirFecha } from "../../../Components/elegir_fecha.js";
import { EstadoFormulario, permitirSalida, protegerSalida } from "../../../utils/cambios_sin_guardar.js";
const urlBase = base_url + "/presupuesto/procesos/registro-presupuestal/nomina/";
const urlVer = base_url + "/presupuesto/procesos/registro-presupuestal/ver/";

/** Lo que cabe en el contrato y en el objeto de un RP. */
const LARGO_CONTRATO = 10;
const LARGO_OBJETO = 400;

/** Y-m-d de una fecha, en hora local. */
const ymd = (fecha) => [fecha.getFullYear(), String(fecha.getMonth() + 1).padStart(2, "0"), String(fecha.getDate()).padStart(2, "0")].join("-");

/** d/m/Y de una fecha Y-m-d, el formato que lee el servidor. */
const dmy = (fecha) => (fecha ? fecha.split("-").reverse().join("/") : "");

/** Dos decimales y miles con coma. */
const formatNumber = (valor) => Number(valor || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

const contiene = (texto, ...valores) => valores.some((valor) => String(valor ?? "").toLowerCase().includes(texto.trim().toLowerCase()));

const app = {
    data() {
        return {
            isLoading: false,
            arrCdps: [],
            objCdp: null,
            arrFuncionarios: [],
            objRubros: {},
            intYaRegistrados: 0,
            strFechaMinima: "",
            strFecha: ymd(new Date()),
            strContrato: "",
            strObjeto: "",

            // Ventana: "cdp" o "rubros" (los de un funcionario)
            strModal: "",
            strBuscar: "",
            objFuncionario: null,
        };
    },
    computed: {
        hayCambios() {
            return this.objCdp !== null || this.strContrato.trim() !== "" || this.strObjeto.trim() !== "";
        },
        /** La vigencia cuyos CDP se buscan: la de la fecha escrita. */
        strVigencia() {
            return this.strFecha.slice(0, 4) || String(new Date().getFullYear());
        },
        strFechaMaxima() {
            return this.objCdp ? this.objCdp.fiscalYear + "-12-31" : "";
        },
        fechaPermitida() {
            return this.objCdp !== null && this.strFecha !== "" && this.strFecha >= this.strFechaMinima && this.strFecha <= this.strFechaMaxima;
        },
        isObjetoCortado() {
            return this.objCdp !== null && this.objCdp.purpose.length > LARGO_OBJETO && this.strObjeto === this.objCdp.purpose.slice(0, LARGO_OBJETO);
        },
        /** Se suma en centavos, para no arrastrar decimales. */
        total() {
            return Math.round(this.arrFuncionarios.reduce((total, funcionario) => total + funcionario.total * 100, 0)) / 100;
        },
        arrRubros() {
            return Object.entries(this.objRubros).map(([clave, rubro]) => ({ clave, ...rubro }));
        },
        hayInversion() {
            return this.arrRubros.some((rubro) => rubro.project !== "");
        },
        hayFaltantes() {
            return this.arrRubros.some((rubro) => rubro.value > rubro.balance);
        },
        intSinCuenta() {
            return this.arrFuncionarios.filter((funcionario) => !funcionario.bankAccounts.length).length;
        },
        /** Lo mismo que save() exige, para que el resumen muestre qué falta. */
        requisitos() {
            const hayFuncionarios = this.arrFuncionarios.length > 0;
            return [
                { nombre: "CDP con funcionarios por registrar", listo: hayFuncionarios },
                { nombre: this.objCdp ? "Fecha entre el " + dmy(this.strFechaMinima) + " y el " + dmy(this.strFechaMaxima) : "Fecha", listo: this.fechaPermitida },
                { nombre: "Contrato o liquidación", listo: this.strContrato.trim() !== "" },
                { nombre: "Objeto", listo: this.strObjeto.trim() !== "" },
                { nombre: "Todos creados como terceros", listo: hayFuncionarios && this.arrFuncionarios.every((funcionario) => funcionario.isThirdParty) },
                { nombre: "Cuenta bancaria de quienes tienen", listo: hayFuncionarios && this.arrFuncionarios.every((funcionario) => !funcionario.bankAccounts.length || funcionario.bankAccount !== "") },
                { nombre: "Saldo suficiente en cada rubro", listo: hayFuncionarios && !this.hayFaltantes },
            ];
        },
        tituloModal() {
            return this.strModal === "rubros" ? "Rubros de " + (this.objFuncionario?.name ?? "") : "CDP de nómina de " + this.strVigencia + " con saldo";
        },
        cdpsFiltrados() {
            return this.arrCdps.filter((cdp) => contiene(this.strBuscar, cdp.number, cdp.payrollId, cdp.purpose, cdp.requestedBy));
        },
    },
    mounted() {
        protegerSalida(() => this.hayCambios);
    },
    methods: {
        async post(url, datos = {}) {
            const formData = new FormData();
            Object.entries(datos).forEach(([clave, valor]) => formData.append(clave, valor ?? ""));
            try {
                const response = await fetch(url, { method: "POST", body: formData });
                return await response.json();
            } catch (error) {
                return { status: false, msg: "No se pudo comunicar con el servidor." };
            }
        },

        alerta(texto, icono = "error") {
            Swal.fire({ icon: icono, title: icono === "error" ? "Error!" : "", text: texto, confirmButtonText: "Continuar" });
        },

        fechaDmy(fecha) {
            return dmy(fecha);
        },

        async abrirCdps() {
            this.arrCdps = [];
            this.strModal = "cdp";
            this.strBuscar = "";
            this.$nextTick(() => this.$refs.buscar?.focus());
            this.isLoading = true;
            const objData = await this.post(urlBase + "cdps", { fiscal_year: this.strVigencia });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrCdps = objData.data;
        },

        /** Trae los funcionarios; el contrato y el objeto se proponen y se pueden cambiar. */
        async elegirCdp(cdp) {
            this.strModal = "";
            this.objCdp = null;
            this.arrFuncionarios = [];
            this.objRubros = {};
            this.isLoading = true;
            const objData = await this.post(urlBase + "cdp", { fiscal_year: cdp.fiscalYear, cdp: cdp.number });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg, "warning");
                return;
            }
            this.objCdp = objData.cdp;
            this.objRubros = objData.rubros;
            this.intYaRegistrados = objData.ya_registrados;
            this.arrFuncionarios = objData.funcionarios.map((funcionario) => ({
                ...funcionario,
                bankAccount: funcionario.bankAccounts.length === 1 ? funcionario.bankAccounts[0].number : "",
            }));
            this.strContrato = ("LIQ-" + objData.cdp.payrollId).slice(0, LARGO_CONTRATO);
            this.strObjeto = objData.cdp.purpose.slice(0, LARGO_OBJETO);
            this.strFechaMinima = objData.fecha_minima;
            const hoy = ymd(new Date());
            this.strFecha = hoy < this.strFechaMinima ? this.strFechaMinima : hoy > this.strFechaMaxima ? this.strFechaMaxima : hoy;
        },

        abrirRubros(funcionario) {
            this.objFuncionario = funcionario;
            this.strModal = "rubros";
        },

        async save() {
            if (this.isLoading) {
                return;
            }
            const faltantes = this.requisitos.filter((requisito) => !requisito.listo);
            if (faltantes.length) {
                this.alerta("Para guardar falta: " + faltantes.map((requisito) => requisito.nombre).join("; ") + ".", "warning");
                return;
            }
            const cantidad = this.arrFuncionarios.length;
            const sinCuenta = this.intSinCuenta ? " " + this.intSinCuenta + (this.intSinCuenta === 1 ? " queda" : " quedan") + " sin cuenta bancaria." : "";
            const confirmacion = await Swal.fire({
                title: "¿Está seguro de guardar?",
                text: "Se " + (cantidad === 1 ? "hará 1 RP" : "harán " + cantidad + " RP") + " del CDP " + this.objCdp.number + " por $" + formatNumber(this.total) + "." + sinCuenta,
                icon: "question",
                showCancelButton: true,
                confirmButtonColor: "#3085d6",
                cancelButtonColor: "#d33",
                confirmButtonText: "Sí, guardar",
                cancelButtonText: "Cancelar",
            });
            if (!confirmacion.isConfirmed) {
                return;
            }

            this.isLoading = true;
            const objData = await this.post(urlBase + "guardar", {
                cdp: this.objCdp.number,
                date: dmy(this.strFecha),
                contract: this.strContrato,
                purpose: this.strObjeto,
                bank_accounts: JSON.stringify(Object.fromEntries(this.arrFuncionarios.map((funcionario) => [funcionario.document, funcionario.bankAccount]))),
            });
            if (!objData.status) {
                this.isLoading = false;
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: "Guardado", text: objData.msg, confirmButtonText: "Continuar" });
            permitirSalida();
            window.location.href = urlVer + objData.consecutivo + "?vigencia=" + this.strFecha.slice(0, 4);
        },
    },
};

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.component("estado-formulario", EstadoFormulario);
App.component("elegir-fecha", ElegirFecha);
App.mount("#myapp");
