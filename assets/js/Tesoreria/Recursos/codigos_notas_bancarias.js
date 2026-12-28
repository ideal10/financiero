/**
 * Tesorería > Recursos > Notas Bancarias: buscar, crear, ver y editar los
 * códigos con que se hacen las Notas DB y CR. Los datos vienen de
 * app/Http/Controllers/Tesoreria/Recursos/CodigosNotasBancariasController.php
 * (ver docs/es/tesoreria/codigos-notas-bancarias.md).
 */
import { EstadoFormulario, huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
import { ConceptosContables } from "../conceptos_contables.js";
import { BUSCAR, CREAR, ingresoComun, vacio } from "../Ingresos/ingreso_comun.js";
import { listadoParametrizacion } from "../listado_parametrizacion.js";

const VER = 2;
const EDITAR = 4;
const urlBase = base_url + "/tesoreria/recursos/notas-bancarias/";
const comun = ingresoComun(urlBase);
const lineaVacia = () => ({ concepto: "", cuenta: vacio(), fuente: vacio(), seccion: "", clasificador: "", clasificadora: vacio() });

const app = {
    mixins: [comun, listadoParametrizacion(urlBase)],
    data() {
        return {
            intPagina: 0,
            arrConceptos: [],
            arrVigencias: [],
            /** presupuesto: '' hasta que se diga si el ingreso entra (S) o no (N). */
            objForm: { nombre: "", tipo: "", vigencia: "", presupuesto: "" },
            objLinea: lineaVacia(),
            /** Con qué sección, medio y vigencia deja la nota el ingreso en el presupuesto. */
            objPresupuesto: { dependencia: "", medio_pago: "", vigencia_gasto: "" },

            // Lo guardado, en Ver y Editar
            objCodigo: { active: true, used: false, settings: null, centers_without_account: [] },
            arrHistoria: [],
            arrUsos: [],
            objAdvertencias: { errores: [], avisos: [] },
        };
    },
    computed: {
        isFuenteEnLista() {
            return false;
        },
        hayCambios() {
            return this.isCargado && this.intPagina !== VER && huella(this.valores()) !== this.strGuardado;
        },
        llevaRubro() {
            return this.objForm.tipo === "I" && this.objForm.presupuesto === "S";
        },
        conceptosElegidos() {
            return this.conceptosSinRepetir([["GB", this.objLinea.concepto]]);
        },
        totalNotas() {
            return this.arrUsos.reduce((total, uso) => total + uso.notes, 0);
        },
        /** Lo que hace falta para guardar; el servidor lo revisa otra vez. */
        requisitos() {
            const linea = this.objLinea;
            const lista = [
                { nombre: "Si el banco lo cobra o lo abona", listo: this.objForm.tipo !== "" },
                { nombre: "Nombre", listo: this.objForm.nombre.trim() !== "" },
                { nombre: "Concepto contable", listo: this.arrConceptos.some((concepto) => concepto.code === linea.concepto) },
            ];
            if (this.objForm.tipo === "I") {
                lista.push({ nombre: "Si entra al presupuesto", listo: this.objForm.presupuesto !== "" });
            }
            if (this.llevaRubro) {
                lista.push({ nombre: "Rubro de ingresos con su fuente", listo: linea.cuenta.code !== "" && linea.fuente.code !== "" });
                if (linea.clasificador) {
                    lista.push({ nombre: "Cuenta de " + this.objClasificadores[linea.clasificador], listo: linea.clasificadora.code !== "" });
                }
            }
            return lista;
        },
    },
    mounted() {
        this.intPagina = Number(this.$refs.pageType.value);
        protegerSalida(() => this.hayCambios);
        if (this.intPagina === BUSCAR) {
            this.iniciarBusqueda();
        } else {
            this.cargar(this.intPagina === CREAR ? "" : this.$refs.strCodigo.value);
        }
    },
    methods: {
        valores() {
            const { concepto, cuenta, fuente, clasificadora } = this.objLinea;
            const presupuesto = this.llevaRubro ? [cuenta.code, fuente.code, clasificadora.code] : [];
            return [this.objForm.nombre, this.objForm.tipo, this.objForm.vigencia, this.objForm.tipo === "I" ? this.objForm.presupuesto : "", concepto, presupuesto];
        },

        fechaCorta: (fecha) => fecha.split("-").reverse().join("/"),

        /** Las flechas de Editar siguen en Editar; lo demás abre Ver. */
        abrir(codigo) {
            window.location.href = urlBase + (this.intPagina === EDITAR ? "editar/" : "ver/") + encodeURIComponent(codigo);
        },

        abrirEditar(codigo) {
            window.location.href = urlBase + "editar/" + encodeURIComponent(codigo);
        },

        async cargar(codigo) {
            const objInicial = await this.post("datos-iniciales");
            if (!objInicial.status) {
                this.strError = objInicial.msg;
                return;
            }
            this.arrConceptos = objInicial.conceptos;
            this.objProgramacion = objInicial.programacion;
            this.objClasificadores = objInicial.clasificadores;
            this.objPresupuesto = objInicial.presupuesto;
            this.objFiltrosIniciales = objInicial.presupuesto;
            this.arrVigencias = objInicial.vigencias;
            this.strSiguiente = objInicial.siguiente;
            this.objForm.vigencia = objInicial.vigencia;
            if (codigo !== "" || this.intPagina !== CREAR) {
                const objData = await this.post("datos", { codigo });
                if (!objData.status) {
                    this.strError = objData.msg;
                    return;
                }
                this.llenar(objData);
            }
            this.strGuardado = huella(this.valores());
            this.isCargado = true;
        },

        llenar({ codigo, historia, usos, vecinos, advertencias }) {
            this.objCodigo = codigo;
            this.arrHistoria = historia;
            this.arrUsos = usos;
            this.objVecinos = vecinos;
            this.objAdvertencias = advertencias;
            this.strCodigo = codigo.code;
            this.objForm.nombre = codigo.name;
            this.objForm.tipo = codigo.type;
            const rige = codigo.settings;
            if (rige) {
                this.objForm.presupuesto = rige.account.code === "" ? "N" : "S";
                this.objLinea = {
                    ...lineaVacia(),
                    concepto: rige.concept,
                    cuenta: rige.account,
                    fuente: rige.source,
                    seccion: this.objPresupuesto.dependencia,
                    clasificador: rige.classifier,
                    clasificadora: rige.classifier_account,
                };
            }
        },

        // ---------- Rubro ----------

        otraLinea: lineaVacia,

        nombreSeccion(codigo) {
            const seccion = this.objOpcionesRubro.dependencias.find((dependencia) => dependencia.codigo === codigo);
            return seccion ? `${seccion.codigo} - ${seccion.nombre}` : codigo;
        },

        /** La nota siempre registra el ingreso en la misma sección, medio y vigencia: otro rubro quedaría mal. */
        elegirRubro(rubro) {
            const { dependencia, medio_pago: medio, vigencia_gasto: vigencia } = this.objPresupuesto;
            if (rubro.dependencia !== dependencia || rubro.medio_pago !== medio || String(rubro.vigencia_gasto) !== vigencia) {
                this.alerta(`Las notas bancarias registran el ingreso en la dependencia ${dependencia}, medio de pago ${medio} y vigencia del gasto ${vigencia}. Escoja un rubro con esos datos.`, "warning");
                return;
            }
            comun.methods.elegirRubro.call(this, rubro);
        },

        // ---------- Guardar ----------

        async save() {
            if (this.isLoading || !(await this.estaCompleto()) || !(await this.confirmar("¿Está seguro de guardar?"))) {
                return;
            }
            const linea = this.objLinea;
            this.isLoading = true;
            const objData = await this.post(this.strCodigo ? "actualizar" : "guardar", {
                codigo: this.strCodigo,
                ...this.objForm,
                concepto: linea.concepto,
                cuenta: linea.cuenta.code,
                fuente: linea.fuente.code,
                clasificadora: linea.clasificadora.code,
            });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: objData.msg, showConfirmButton: false, timer: 1500 });
            permitirSalida();
            window.location.href = urlBase + "ver/" + encodeURIComponent(objData.codigo);
        },

        /** @param {{code: string, name: string, active: boolean}} codigo una fila de Buscar o el que se ve */
        async cambiarEstado(codigo) {
            if (this.isLoading) {
                return;
            }
            const isActivar = !codigo.active;
            const efecto = isActivar ? "Se podrá usar otra vez en las notas nuevas." : "Deja de ofrecerse en las notas nuevas; las guardadas no cambian. Puede volver a activarlo.";
            if (!(await this.confirmar(isActivar ? "¿Activar este código?" : "¿Desactivar este código?", `${codigo.code} - ${codigo.name}. ${efecto}`))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("estado", { codigo: codigo.code, estado: isActivar ? "S" : "N" });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            codigo.active = isActivar;
            this.quitarAnomaliaAusente();
            Swal.fire({ icon: "success", title: isActivar ? "Código activado" : "Código desactivado", showConfirmButton: false, timer: 1500 });
        },
    },
};

const App = Vue.createApp(app);
App.component("estado-formulario", EstadoFormulario);
App.component("conceptos-contables", ConceptosContables);
App.mount("#myapp");
