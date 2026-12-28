/**
 * Parametrización > Tesorería > Cuentas Bancarias: buscar, crear, ver y editar.
 * Los datos vienen de
 * app/Http/Controllers/Parametrizacion/Tesoreria/CuentasBancariasController.php
 * (ver docs/es/tesoreria/cuentas-bancarias.md).
 */
import { SelectorTercero } from "../../Components/selector_tercero.js";
import { EstadoFormulario, huella, permitirSalida } from "../../utils/cambios_sin_guardar.js";
import { VER } from "../../Tesoreria/pantalla_comun.js";
import { catalogoComun, vacio } from "./catalogo_comun.js";

const urlBase = base_url + "/parametrizacion/tesoreria/cuentas-bancarias/";

/** Lo que dice el catálogo de cuentas: la misma regla de TipoCuenta::deCuenta(). */
const TIPOS = { 111005: "Corriente", 111006: "Ahorros" };

const app = {
    mixins: [catalogoComun(urlBase, ["bank", "type"])],
    data() {
        return {
            urlBancos: urlBase + "bancos",
            objBanco: vacio(),
            objForm: { numero: "", tipo: "" },

            // Lo guardado, en Ver y Editar
            objGuardada: { active: true, has_movements: false, number_is_used: false, checkbooks: 0, balance: 0 },
            arrMovimientos: [],
            arrFuentes: [],
        };
    },
    computed: {
        hayCambios() {
            return this.isCargado && this.intPagina !== VER && huella(this.datosGuardar()) !== this.strGuardado;
        },
        /** Los bancos de la lista, con cuántas cuentas tiene cada uno. */
        arrBancos() {
            const bancos = new Map();
            this.arrData.forEach(({ bank, bank_name: nombre }) => {
                const banco = bancos.get(bank) ?? { code: bank, name: nombre || bank, cantidad: 0 };
                banco.cantidad++;
                bancos.set(bank, banco);
            });
            return [...bancos.values()].sort((a, b) => a.name.localeCompare(b.name));
        },
        totalSaldos() {
            return this.arrVisibles.reduce((total, fila) => total + fila.balance, 0);
        },
        /** El banco lo escribe con espacios o guiones; se guardan las cifras. */
        numeroLimpio() {
            return this.objForm.numero.replace(/[\s-]+/g, "");
        },
        isNumeroBloqueado() {
            return this.objGuardada.number_is_used || this.objGuardada.checkbooks > 0;
        },
        avisoTipo() {
            const esperado = TIPOS[this.objCuenta.code.slice(0, 6)];
            return esperado && this.objForm.tipo && esperado !== this.objForm.tipo ? `La cuenta contable es de tipo ${esperado} y escogió ${this.objForm.tipo}. Revise cuál es la correcta.` : "";
        },
        /** Lo que hace falta para guardar; el servidor lo revisa otra vez. */
        requisitos() {
            return [
                { nombre: "Banco", listo: this.objBanco.code !== "" },
                { nombre: "Número, solo con cifras", listo: /^\d{1,30}$/.test(this.numeroLimpio) },
                { nombre: "Tipo de cuenta", listo: this.objForm.tipo !== "" },
                { nombre: "Cuenta contable", listo: this.objCuenta.code !== "" },
            ];
        },
    },
    methods: {
        datosGuardar() {
            return { banco: this.objBanco.code, numero: this.numeroLimpio, tipo: this.objForm.tipo, cuenta: this.objCuenta.code };
        },

        elegirBanco({ document, name }) {
            this.objBanco = { code: document, name };
        },

        async cargar(codigo) {
            if (this.$refs.strCodigo) {
                const objData = await this.post("datos", { codigo });
                if (!objData.status) {
                    this.strError = objData.msg;
                    return;
                }
                const cuenta = objData.cuenta;
                this.objGuardada = cuenta;
                this.arrMovimientos = objData.movimientos;
                this.arrFuentes = objData.fuentes;
                this.objVecinos = objData.vecinos;
                this.objAdvertencias = objData.advertencias;
                this.strCodigo = cuenta.code;
                this.objBanco = { code: cuenta.bank, name: cuenta.bank_name };
                this.objForm = { numero: cuenta.number, tipo: cuenta.type };
                this.objCuenta = { code: cuenta.code, name: cuenta.name };
            }
            this.strGuardado = huella(this.datosGuardar());
            this.isCargado = true;
        },

        textoEstado(cuenta, isActivar) {
            const saldo = !isActivar && cuenta.balance !== 0 ? ` Tiene un saldo contable de ${this.pesos(cuenta.balance)}: trasládelo antes, o no podrá usarlo.` : "";
            return `Cuenta ${cuenta.number}. ` + (isActivar ? "Se ofrecerá otra vez en los documentos nuevos." : "Deja de ofrecerse en los documentos nuevos; los guardados no cambian.") + saldo;
        },

        async eliminar() {
            if (this.isLoading || !(await this.confirmar("¿Eliminar la cuenta?", `Cuenta ${this.objGuardada.number}. Nunca se ha usado; no se puede deshacer.`))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("eliminar", { codigo: this.strCodigo });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await this.avisarHecho(objData.msg);
            permitirSalida();
            window.location.href = urlBase + "buscar";
        },
    },
};

const App = Vue.createApp(app);
App.component("estado-formulario", EstadoFormulario);
App.component("selector-tercero", SelectorTercero);
App.mount("#myapp");
