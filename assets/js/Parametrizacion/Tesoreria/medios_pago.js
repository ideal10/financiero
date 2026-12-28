/**
 * Parametrización > Tesorería > Medios de Pago: buscar, crear, ver y editar.
 * Los datos vienen de
 * app/Http/Controllers/Parametrizacion/Tesoreria/MediosPagoController.php
 * (ver docs/es/tesoreria/medios-de-pago.md).
 */
import { SelectorTercero } from "../../Components/selector_tercero.js";
import { EstadoFormulario, huella } from "../../utils/cambios_sin_guardar.js";
import { VER } from "../../Tesoreria/pantalla_comun.js";
import { catalogoComun, vacio } from "./catalogo_comun.js";

const urlBase = base_url + "/parametrizacion/tesoreria/medios-pago/";

const app = {
    mixins: [catalogoComun(urlBase, ["use"])],
    data() {
        return {
            urlTerceros: urlBase + "terceros",
            /** uso: T (Tesorería) o N (Nómina). */
            objForm: { uso: "", nombre: "" },
            objTercero: vacio(),
            /** El código que tomará en cada uso. */
            objSiguientes: {},

            // Lo guardado, en Ver y Editar
            objGuardado: { active: true, third_party_is_used: false, account: vacio(), third_party: vacio() },
            arrUsos: [],
        };
    },
    computed: {
        hayCambios() {
            return this.isCargado && this.intPagina !== VER && huella(this.datosGuardar()) !== this.strGuardado;
        },
        totalDocumentos() {
            return this.arrUsos.reduce((total, uso) => total + uso.documents, 0);
        },
        /** Lo que hace falta para guardar; el servidor lo revisa otra vez. */
        requisitos() {
            const lista = [
                { nombre: "Dónde se va a usar", listo: this.objForm.uso !== "" },
                { nombre: "Nombre", listo: this.objForm.nombre.trim() !== "" },
                { nombre: "Cuenta contable", listo: this.objCuenta.code !== "" },
            ];
            if (this.objForm.uso === "T") {
                lista.push({ nombre: "Tercero", listo: this.objTercero.code !== "" });
            }
            return lista;
        },
    },
    methods: {
        datosGuardar() {
            return { uso: this.objForm.uso, nombre: this.objForm.nombre, cuenta: this.objCuenta.code, tercero: this.objForm.uso === "T" ? this.objTercero.code : "" };
        },

        elegirTercero({ document, name }) {
            this.objTercero = { code: document, name };
        },

        async cargar(codigo) {
            const isGuardado = Boolean(this.$refs.strCodigo);
            const objData = await this.post(isGuardado ? "datos" : "datos-iniciales", isGuardado ? { codigo } : {});
            if (!objData.status) {
                this.strError = objData.msg;
                if (!isGuardado) {
                    this.alerta(objData.msg);
                }
                return;
            }
            if (isGuardado) {
                const medio = objData.medio;
                this.objGuardado = medio;
                this.arrUsos = objData.usos;
                this.objVecinos = objData.vecinos;
                this.objAdvertencias = objData.advertencias;
                this.strCodigo = medio.code;
                this.objForm = { uso: medio.use, nombre: medio.name };
                this.objCuenta = { ...medio.account };
                this.objTercero = { ...medio.third_party };
            } else {
                this.objSiguientes = objData.siguientes;
            }
            this.strGuardado = huella(this.datosGuardar());
            this.isCargado = true;
        },

        textoEstado(medio, isActivar) {
            return `${medio.name}. ` + (isActivar ? "Se ofrecerá otra vez en los documentos nuevos." : "Deja de ofrecerse en los documentos nuevos; los guardados no cambian.");
        },
    },
};

const App = Vue.createApp(app);
App.component("estado-formulario", EstadoFormulario);
App.component("selector-tercero", SelectorTercero);
App.mount("#myapp");
