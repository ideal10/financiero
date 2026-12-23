/**
 * Tesorería > Recursos > Menú de ingresos > Venta de bienes y servicios:
 * crear, buscar y editar los ingresos. Los datos vienen de
 * app/Http/Controllers/Tesoreria/Ingresos/IngresosVentaController.php
 * (ver docs/es/tesoreria/ingresos-venta-bienes-servicios.md).
 */
import { parseNumber } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { EstadoFormulario, huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
import { BUSCAR, CREAR, dinero, ingresoComun, vacio } from "./ingreso_comun.js";
import { ConceptosContables } from "../conceptos_contables.js";
import { listadoParametrizacion } from "../listado_parametrizacion.js";

const urlBase = base_url + "/tesoreria/ingresos/bienes-servicios/";

const app = {
    mixins: [ingresoComun(urlBase), listadoParametrizacion(urlBase)],
    data() {
        return {
            arrConceptos: [],
            arrIvas: [],
            objForm: { nombre: "", precio: "0", iva: "", contabilizar: "S" },
            objLinea: { concepto: "", cuenta: vacio(), clasificador: "", clasificadora: vacio() },
            isActivo: true,
            intLineas: 1,
        };
    },
    computed: {
        /** El ingreso tiene una lista de fuentes, no una por línea. */
        isFuenteEnLista() {
            return true;
        },
        hayCambios() {
            return this.isCargado && huella(this.valores()) !== this.strGuardado;
        },
        nombreConcepto() {
            return this.nombreEn(this.arrConceptos, this.objLinea.concepto);
        },
        conceptosElegidos() {
            return this.conceptosSinRepetir([["C", this.objLinea.concepto]]);
        },
        nombreIva() {
            return this.nombreEn(this.arrIvas, this.objForm.iva);
        },
        /** Lo que hace falta para guardar; IngresoVentaForm y el catálogo lo revisan otra vez. */
        requisitos() {
            const linea = this.objLinea;
            const lista = [
                { nombre: "Nombre del ingreso", listo: this.objForm.nombre.trim() !== "" },
                { nombre: "Concepto contable", listo: this.arrConceptos.some((concepto) => concepto.code === linea.concepto) },
            ];
            if (linea.clasificador) {
                lista.push({ nombre: "Cuenta de " + this.objClasificadores[linea.clasificador], listo: linea.clasificadora.code !== "" });
            }
            return lista;
        },
        /** No impide guardar, pero el ingreso no afecta el presupuesto o no se puede liquidar completo. */
        avisos() {
            const avisos = [];
            if (this.objLinea.cuenta.code === "") {
                avisos.push("Sin cuenta presupuestal");
            }
            if (!this.arrFuentes.length) {
                avisos.push("Sin fuentes");
            }
            return avisos;
        },
    },
    mounted() {
        protegerSalida(() => this.hayCambios);
        const pagina = Number(this.$refs.pageType.value);
        if (pagina === BUSCAR) {
            this.iniciarBusqueda();
        } else {
            this.cargar(pagina === CREAR ? "" : this.$refs.strCodigo.value);
        }
    },
    methods: {
        valores() {
            return [this.objForm, this.objLinea, this.arrFuentes.map((fuente) => fuente.code)];
        },

        nombreEn(lista, codigo) {
            const item = lista.find((opcion) => opcion.code === codigo);
            return item ? `${item.code} - ${item.name}` : codigo;
        },

        async cargar(codigo) {
            const objInicial = await this.post("datos-iniciales");
            if (!objInicial.status) {
                this.strError = objInicial.msg;
                return;
            }
            this.arrConceptos = objInicial.conceptos;
            this.objProgramacion = objInicial.programacion;
            this.arrIvas = objInicial.ivas;
            this.objClasificadores = objInicial.clasificadores;
            this.strSiguiente = objInicial.siguiente;
            if (codigo !== "") {
                const objData = await this.post("datos", { codigo });
                if (!objData.status) {
                    this.strError = objData.msg;
                    return;
                }
                const ingreso = objData.ingreso;
                this.strCodigo = ingreso.code;
                this.objVecinos = objData.vecinos;
                this.isActivo = ingreso.active;
                this.intLineas = ingreso.line_count;
                this.objForm = { nombre: ingreso.name, precio: dinero(ingreso.price), iva: ingreso.vat, contabilizar: ingreso.accounted === "N" ? "N" : "S" };
                this.objLinea = { concepto: ingreso.concept, cuenta: ingreso.account, clasificador: ingreso.classifier, clasificadora: ingreso.classifier_account };
                this.arrFuentes = ingreso.sources;
            }
            this.strGuardado = huella(this.valores());
            this.isCargado = true;
        },

        async save() {
            if (this.isLoading || !(await this.estaCompleto()) || !(await this.confirmar("¿Está seguro de guardar?"))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post(this.strCodigo ? "actualizar" : "guardar", {
                codigo: this.strCodigo,
                nombre: this.objForm.nombre,
                precio: parseNumber(this.objForm.precio),
                iva: this.objForm.iva,
                contabilizar: this.objForm.contabilizar,
                concepto: this.objLinea.concepto,
                cuenta: this.objLinea.cuenta.code,
                clasificadora: this.objLinea.clasificadora.code,
                fuentes: JSON.stringify(this.arrFuentes.map((fuente) => fuente.code)),
            });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: objData.msg, showConfirmButton: false, timer: 1500 });
            permitirSalida();
            this.abrir(objData.codigo);
        },
    },
};

const App = Vue.createApp(app);
App.component("estado-formulario", EstadoFormulario);
App.component("conceptos-contables", ConceptosContables);
App.mount("#myapp");
