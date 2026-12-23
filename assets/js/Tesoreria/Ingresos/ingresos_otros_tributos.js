/**
 * Tesorería > Recursos > Menú de ingresos > Recaudo Impuestos: crear, buscar y
 * editar los ingresos de otros tributos. Los datos vienen de
 * app/Http/Controllers/Tesoreria/Ingresos/IngresosOtrosTributosController.php
 * (ver docs/es/tesoreria/ingresos-otros-tributos.md).
 */
import { parseNumber } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { EstadoFormulario, huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
import { BUSCAR, CREAR, dinero, ingresoComun, vacio } from "./ingreso_comun.js";
import { ConceptosContables } from "../conceptos_contables.js";
import { listadoParametrizacion } from "../listado_parametrizacion.js";

const urlBase = base_url + "/tesoreria/ingresos/otros-tributos/";

const lineaNueva = (seccion = "") => ({ concepto: "", porcentaje: 100, cuenta: vacio(), clasificador: "", clasificadora: vacio(), fuente: vacio(), seccion });

const escapar = (texto) => {
    const div = document.createElement("div");
    div.textContent = texto;
    return div.innerHTML;
};

const app = {
    mixins: [ingresoComun(urlBase), listadoParametrizacion(urlBase)],
    data() {
        return {
            /** Crear: los detalles se escriben en la tabla, no en un formulario aparte. */
            isHoja: false,
            strTipoGuardado: "C",
            isActivo: true,
            arrAdvertencias: [],
            arrConceptos: [],
            arrSecciones: [],
            objDestinos: {},
            objTiposIngreso: {},
            objCabecera: { nombre: "", precio: "0", tipo: "C", tercero: "2", destino: "", tipo_ingreso: "normal", contabilizar: "S", presupuesto: "2" },
            objLinea: lineaNueva(),
            arrLineas: [],
        };
    },
    computed: {
        /** Un simple guarda sus fuentes aparte; en un compuesto cada línea lleva la suya. */
        isFuenteEnLista() {
            return this.objCabecera.tipo === "S";
        },
        /** La cuenta, la clasificadora y las fuentes solo van en un ingreso propio que afecta presupuesto. */
        isPresupuestal() {
            return this.objCabecera.tercero === "2" && this.objCabecera.presupuesto === "2";
        },
        totalPorcentaje() {
            return Math.round(this.arrLineas.reduce((total, linea) => total + Number(linea.porcentaje), 0) * 10000) / 10000;
        },
        /** El que se está escogiendo, primero, y los de los detalles. */
        conceptosElegidos() {
            return this.conceptosSinRepetir([this.objLinea, ...this.arrLineas].map((linea) => ["C", linea.concepto]));
        },
        porcentajeRestante() {
            return Math.round((100 - this.totalPorcentaje) * 10000) / 10000;
        },
        strFaltan() {
            return this.requisitos.filter((requisito) => !requisito.listo).map((requisito) => requisito.nombre).join(", ");
        },
        hayCambios() {
            return this.isCargado && huella(this.valores()) !== this.strGuardado;
        },
        /** En un compuesto, la línea que se está escribiendo y no se ha agregado. */
        hayLineaPendiente() {
            const linea = this.objLinea;
            return !this.isHoja && this.objCabecera.tipo === "C" && [linea.concepto, linea.cuenta.code, linea.fuente.code].some((valor) => valor !== "");
        },
        /** Lo que hace falta para guardar; IngresoForm y IngresoCatalog lo revisan otra vez. */
        requisitos() {
            const cabecera = this.objCabecera;
            const lista = [
                { nombre: "Nombre del ingreso", listo: cabecera.nombre.trim() !== "" },
                { nombre: "Si es de terceros", listo: ["1", "2"].includes(cabecera.tercero) },
                { nombre: "Destino y tipo de ingreso", listo: cabecera.destino in this.objDestinos && cabecera.tipo_ingreso in this.objTiposIngreso },
            ];
            if (cabecera.tipo === "S") {
                lista.push({ nombre: "Concepto contable", listo: this.objLinea.concepto !== "" });
                lista.push({ nombre: "Porcentaje entre 0 y 100", listo: this.esPorcentaje(this.objLinea.porcentaje) });
                if (this.isPresupuestal) {
                    lista.push({ nombre: "Cuenta presupuestal", listo: this.objLinea.cuenta.code !== "" });
                    if (this.objLinea.clasificador) {
                        lista.push({ nombre: "Cuenta de " + this.objClasificadores[this.objLinea.clasificador], listo: this.objLinea.clasificadora.code !== "" });
                    }
                    lista.push({ nombre: "Al menos una fuente", listo: this.arrFuentes.length > 0 });
                }
                return lista;
            }
            lista.push({ nombre: "Al menos un detalle contable", listo: this.arrLineas.length > 0 });
            if (this.isHoja) {
                lista.push({ nombre: "Concepto y porcentaje en cada detalle", listo: this.arrLineas.every((linea) => linea.concepto !== "" && this.esPorcentaje(linea.porcentaje)) });
                lista.push({ nombre: "Que los porcentajes no pasen de 100", listo: this.totalPorcentaje <= 100 });
            }
            if (this.isPresupuestal && this.arrLineas.length > 0) {
                lista.push({ nombre: "Cuenta presupuestal en cada detalle", listo: this.arrLineas.every((linea) => linea.cuenta.code !== "" && (!linea.clasificador || linea.clasificadora.code !== "")) });
            }
            return lista;
        },
    },
    mounted() {
        protegerSalida(() => this.hayCambios);
        const pagina = Number(this.$refs.pageType.value);
        if (pagina === BUSCAR) {
            this.iniciarBusqueda();
        } else {
            this.isHoja = pagina === CREAR;
            this.cargar(pagina === CREAR ? "" : this.$refs.strCodigo.value);
        }
    },
    methods: {
        valores() {
            return [this.objCabecera, this.objLinea, this.arrLineas, this.arrFuentes.map((fuente) => fuente.code)];
        },

        async cargar(codigo) {
            const objInicial = await this.post("datos-iniciales");
            if (!objInicial.status) {
                this.strError = objInicial.msg;
                return;
            }
            this.arrConceptos = objInicial.conceptos;
            this.objProgramacion = objInicial.programacion;
            this.arrSecciones = objInicial.secciones;
            this.objClasificadores = objInicial.clasificadores;
            this.objDestinos = objInicial.destinos;
            this.objTiposIngreso = objInicial.tipos_ingreso;
            this.strSiguiente = objInicial.siguiente;
            this.objLinea = this.otraLinea();
            if (codigo !== "") {
                const objData = await this.post("datos", { codigo });
                if (!objData.status) {
                    this.strError = objData.msg;
                    return;
                }
                this.mostrar(objData);
            }
            if (this.isHoja) {
                this.agregarFila();
            }
            this.strGuardado = huella(this.valores());
            this.isCargado = true;
        },

        mostrar({ ingreso, vecinos, advertencias }) {
            this.strCodigo = ingreso.code;
            this.strTipoGuardado = ingreso.type === "S" ? "S" : "C";
            this.isActivo = ingreso.status === "S";
            this.objVecinos = vecinos;
            this.arrAdvertencias = advertencias;
            this.objCabecera = {
                nombre: ingreso.name,
                precio: dinero(ingreso.price),
                tipo: this.strTipoGuardado,
                tercero: ingreso.third_party,
                destino: ingreso.destination,
                tipo_ingreso: ingreso.income_type,
                contabilizar: ingreso.accounted,
                presupuesto: ingreso.affects_budget,
            };
            const lineas = ingreso.lines.map((linea) => ({
                concepto: linea.concepto,
                porcentaje: linea.porcentaje,
                cuenta: { code: linea.cuenta, name: linea.cuenta_nombre },
                clasificador: linea.clasificador,
                clasificadora: { code: linea.clasificadora, name: linea.clasificadora_nombre },
                fuente: { code: linea.fuente, name: linea.fuente_nombre },
                seccion: linea.seccion,
            }));
            if (this.strTipoGuardado === "S") {
                this.objLinea = lineas[0] ?? lineaNueva();
            } else {
                this.arrLineas = lineas;
            }
            this.arrFuentes = ingreso.sources;
        },

        otraLinea() {
            return lineaNueva(this.arrSecciones[0]?.code ?? "");
        },

        /** Un simple que pasa a compuesto lleva su línea a la lista, y vuelve mientras no se guarde. */
        elegirTipo(tipo) {
            if (tipo === this.objCabecera.tipo) {
                return;
            }
            this.objCabecera.tipo = tipo;
            if (tipo === "C") {
                this.arrLineas = this.objLinea.concepto ? [{ ...this.objLinea, seccion: this.objLinea.seccion || this.otraLinea().seccion }] : [];
                this.objLinea = this.otraLinea();
            } else {
                this.objLinea = this.arrLineas[0] ? { ...this.arrLineas[0] } : lineaNueva();
                this.arrLineas = [];
            }
        },

        async elegirPresupuesto(valor) {
            if (valor === "1" && this.objCabecera.presupuesto !== "1" && !(await this.confirmar("¿Está seguro de que no afecta presupuesto?", "Al guardar se borran las cuentas presupuestales del ingreso."))) {
                return;
            }
            this.objCabecera.presupuesto = valor;
        },

        // ---------- Crear: los detalles en la tabla ----------

        /** El interruptor de Crear. Solo pregunta si hay rubros escogidos que se perderían. */
        async cambiarPresupuesto(evento) {
            const isPresupuesto = evento.target.checked;
            const hayRubros = this.arrLineas.some((linea) => linea.cuenta.code !== "");
            if (isPresupuesto || !hayRubros || (await this.confirmar("¿Está seguro de que no afecta presupuesto?", "No se guardarán los rubros que ya escogió."))) {
                this.objCabecera.presupuesto = isPresupuesto ? "2" : "1";
            }
            evento.target.checked = this.objCabecera.presupuesto === "2";
        },

        /** Una fila con lo que falta para llegar a 100. */
        agregarFila() {
            this.arrLineas.push({ ...this.otraLinea(), porcentaje: Math.max(this.porcentajeRestante, 0) });
        },

        /** Los buscadores llenan objLinea: aquí es la misma fila de la tabla. */
        buscarRubroFila(linea) {
            this.objLinea = linea;
            this.abrirRubros();
        },

        buscarClasificadoraFila(linea) {
            this.objLinea = linea;
            this.abrirModal("clasificadora");
        },

        nombreConcepto(codigo) {
            const concepto = this.arrConceptos.find((e) => e.code === codigo);
            return concepto ? `${concepto.code} - ${concepto.name}` : codigo;
        },

        nombreSeccion(codigo) {
            const seccion = this.arrSecciones.find((e) => e.code === codigo);
            return seccion ? `${seccion.code} - ${seccion.name}` : codigo;
        },

        nombreDestino(codigo) {
            const nombre = this.objDestinos[codigo] ?? codigo;
            return nombre.charAt(0) + nombre.slice(1).toLowerCase();
        },

        /** Mayor que 0, hasta 100 y de hasta 5 caracteres (el ancho de la columna). */
        esPorcentaje(valor) {
            const texto = String(valor ?? "").trim();
            return texto !== "" && texto.length <= 5 && Number(texto) > 0 && Number(texto) <= 100;
        },

        /** Lo que impide agregar la línea, o '' si está bien. */
        errorLinea(linea) {
            if (linea.concepto === "") {
                return "Seleccione el concepto contable.";
            }
            if (!this.esPorcentaje(linea.porcentaje)) {
                return "El porcentaje debe ser mayor que 0, hasta 100 y de hasta 5 caracteres.";
            }
            if (Math.round((Number(linea.porcentaje) + this.totalPorcentaje) * 10000) / 10000 > 100) {
                return "La suma de porcentajes no debe ser mayor a 100.";
            }
            if (this.isPresupuestal && linea.cuenta.code === "") {
                return "Elija la cuenta presupuestal.";
            }
            if (this.isPresupuestal && linea.clasificador && linea.clasificadora.code === "") {
                return "Seleccione la cuenta de " + this.objClasificadores[linea.clasificador] + ".";
            }
            return "";
        },

        agregar() {
            const linea = this.objLinea;
            const error = this.errorLinea(linea);
            if (error) {
                this.alerta(error, "warning");
                return;
            }
            this.arrLineas.push({ ...linea, porcentaje: String(linea.porcentaje).trim(), ...(this.isPresupuestal ? {} : { cuenta: vacio(), clasificador: "", clasificadora: vacio(), fuente: vacio() }) });
            this.objLinea = lineaNueva(linea.seccion);
        },

        async save() {
            if (this.isLoading || !(await this.estaCompleto())) {
                return;
            }
            // Una línea escrita y sin agregar se perdería al guardar.
            if (this.hayLineaPendiente) {
                this.alerta("Hay un detalle sin agregar. Agréguelo o borre sus datos antes de guardar.", "warning");
                return;
            }
            if (!(await this.confirmar("¿Está seguro de guardar?"))) {
                return;
            }
            const cabecera = this.objCabecera;
            const lineas = cabecera.tipo === "S" ? [this.objLinea] : this.arrLineas;
            this.isLoading = true;
            const objData = await this.post(this.strCodigo ? "actualizar" : "guardar", {
                ...cabecera,
                precio: parseNumber(cabecera.precio),
                codigo: this.strCodigo,
                lineas: JSON.stringify(lineas.map((linea) => ({
                    concepto: linea.concepto,
                    porcentaje: linea.porcentaje,
                    cuenta: linea.cuenta.code,
                    clasificadora: linea.clasificadora.code,
                    fuente: linea.fuente.code,
                    seccion: linea.seccion,
                }))),
                fuentes: JSON.stringify(this.arrFuentes.map((fuente) => fuente.code)),
            });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            if (objData.advertencias?.length) {
                await Swal.fire({
                    icon: "warning",
                    title: "Guardado, pero mal parametrizado",
                    html: "<p>" + escapar(objData.msg) + "</p><ul class='text-start'>" + objData.advertencias.map((texto) => "<li>" + escapar(texto) + "</li>").join("") + "</ul>",
                    confirmButtonText: "Continuar",
                });
            } else {
                await Swal.fire({ icon: "success", title: objData.msg, showConfirmButton: false, timer: 1500 });
            }
            permitirSalida();
            this.abrir(objData.codigo);
        },
    },
};

const App = Vue.createApp(app);
App.component("estado-formulario", EstadoFormulario);
App.component("conceptos-contables", ConceptosContables);
App.mount("#myapp");
