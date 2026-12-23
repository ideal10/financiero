/**
 * Tesorería > Recursos > Retenciones Pagos: crear, buscar y editar las
 * retenciones que se aplican en los pagos. Los datos vienen de
 * app/Http/Controllers/Tesoreria/Recursos/RetencionesPagoController.php (ver
 * docs/es/tesoreria/retenciones-pago.md). La ventana de búsqueda y la cuenta
 * de la línea son las de Menú de ingresos (ingreso_comun.js).
 */
import { EstadoFormulario, huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
import { BUSCAR, CONSULTAR, CREAR, ingresoComun, vacio } from "../Ingresos/ingreso_comun.js";
import { ConceptosContables } from "../conceptos_contables.js";
import { listadoParametrizacion } from "../listado_parametrizacion.js";

const urlBase = base_url + "/tesoreria/recursos/retenciones-pagos/";

const lineaNueva = (porcentaje = 100) => ({ causacion: "", ingreso: "", sgr: "", porcentaje, destino: "", cuenta: vacio(), clasificador: "", clasificadora: vacio(), fuente: vacio(), seccion: "" });

const redondear = (valor) => Math.round(valor * 1e6) / 1e6;

const escapar = (texto) => {
    const div = document.createElement("div");
    div.textContent = texto;
    return div.innerHTML;
};

const app = {
    mixins: [ingresoComun(urlBase), listadoParametrizacion(urlBase)],
    data() {
        return {
            // Crear y editar
            isActivo: true,
            strTipo: "",
            isRegalias: false,
            objAdvertencias: { errores: [], avisos: [] },
            arrPorElegir: [],
            arrConceptos: [],
            arrSecciones: [],
            objDestinos: { "": "Otros", N: "Nacional", D: "Departamental", M: "Municipal" },
            objCabecera: { nombre: "", valor: 0, terceros: "", iva: "0", nomina: "0" },
            objLinea: lineaNueva(),
            arrLineas: [],
        };
    },
    computed: {
        /** Cada línea lleva su fuente. */
        isFuenteEnLista() {
            return false;
        },
        /** Una propia afecta el presupuesto de ingresos: lleva causación, cuenta y fuente. */
        isPropia() {
            return this.objCabecera.terceros === "0";
        },
        isTerceros() {
            return this.objCabecera.terceros === "1";
        },
        /** El concepto SGR es solo de las entidades de regalías, y una de terceros no lo lleva. */
        usaSgr() {
            return this.isRegalias && !this.isTerceros;
        },
        /** Lo que se ve del detalle: lo que lleva esta retención y lo que tenga guardado de más. */
        objColumnas() {
            const tiene = (valor) => this.arrLineas.some((linea) => valor(linea) !== "");
            return {
                causacion: !this.isTerceros || tiene((linea) => linea.causacion),
                sgr: this.usaSgr || tiene((linea) => linea.sgr),
                presupuesto: !this.isTerceros || tiene((linea) => linea.cuenta.code),
            };
        },
        columnasAntesDelTotal() {
            return 2 + Number(this.objColumnas.causacion) + Number(this.objColumnas.sgr) + (this.objColumnas.presupuesto ? 4 : 0);
        },
        /** Lo guardado que no corresponde y que el servidor quita al guardar. */
        strSobra() {
            const tiene = (valor) => this.arrLineas.some((linea) => valor(linea) !== "");
            if (this.isTerceros && tiene((linea) => linea.causacion + linea.sgr + linea.cuenta.code)) {
                return "Una retención de terceros solo lleva el concepto de ingreso: al guardar se quitan de los detalles la causación, el SGR y el rubro.";
            }
            return !this.usaSgr && tiene((linea) => linea.sgr) ? "El concepto SGR es solo de las entidades de regalías: al guardar se quita de los detalles." : "";
        },
        tiposConcepto() {
            return ["RI", ...(this.isTerceros ? [] : ["RE"]), ...(this.usaSgr ? ["SR"] : [])];
        },
        /** Los que se están escogiendo, primero, y los de los detalles agregados. */
        conceptosElegidos() {
            return this.conceptosSinRepetir([this.objLinea, ...this.arrLineas].flatMap((linea) => [
                ["RI", linea.ingreso],
                ["RE", this.isTerceros ? "" : linea.causacion],
                ["SR", this.usaSgr ? linea.sgr : ""],
            ]));
        },
        porcentajeRestante() {
            return redondear(100 - this.totalPorcentaje);
        },
        totalPorcentaje() {
            return redondear(this.arrLineas.reduce((total, linea) => total + Number(linea.porcentaje || 0), 0));
        },
        hayCambios() {
            return this.isCargado && huella(this.valores()) !== this.strGuardado;
        },
        /** La línea que se está escribiendo y no se ha agregado. */
        hayLineaPendiente() {
            const linea = this.objLinea;
            // Lo que quedó en un campo que ya no se ve no cuenta: no se podría borrar.
            return [linea.ingreso, ...(this.isTerceros ? [] : [linea.causacion, this.usaSgr ? linea.sgr : "", linea.cuenta.code, linea.fuente.code])].some((valor) => valor !== "");
        },
        /** Lo que hace falta para guardar; RetencionPago y RetencionPagoValidator lo revisan otra vez. */
        requisitos() {
            const { nombre, valor, terceros } = this.objCabecera;
            const lista = [
                { nombre: "Nombre", listo: nombre.trim() !== "" },
                { nombre: "Valor entre 0 y 100", listo: valor !== "" && Number(valor) >= 0 && Number(valor) <= 100 },
                { nombre: "Propia o de terceros", listo: terceros !== "" },
                { nombre: "Al menos un detalle", listo: this.arrLineas.length > 0 },
            ];
            if (this.arrLineas.length > 0) {
                lista.push({ nombre: "Detalle que sume 100%", listo: this.totalPorcentaje === 100 });
                lista.push({
                    nombre: this.isPropia ? "Conceptos, cuenta y fuente en cada detalle" : "Concepto de ingreso en cada detalle",
                    listo: this.arrLineas.every((linea) => this.faltaEnLinea(linea) === ""),
                });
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
            this.cargar(pagina === CREAR ? "" : this.$refs.strCodigo.value, pagina === CONSULTAR);
        }
    },
    methods: {
        // ---------- Buscar ----------

        /** El servidor no activa una con error en su parametrización: primero se corrige. */
        tieneError(fila) {
            return fila.anomalies.some((anomalia) => anomalia.error);
        },

        async cambiarEstado(fila) {
            if (this.isLoading) {
                return;
            }
            const isActivar = !fila.active;
            const efecto = isActivar ? "Se podrá usar otra vez en los procesos nuevos." : "No se podrá usar en procesos nuevos. Puede volver a activarla.";
            if (!(await this.confirmar(isActivar ? "¿Activar esta retención?" : "¿Desactivar esta retención?", `${fila.code} - ${fila.name}. ${efecto}`))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("estado", { codigo: fila.code, estado: isActivar ? "S" : "N" });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            fila.active = isActivar;
            this.quitarAnomaliaAusente();
            Swal.fire({ icon: "success", title: isActivar ? "Retención activada" : "Retención desactivada", showConfirmButton: false, timer: 1500 });
        },

        pdf() {
            this.enviarFormulario("pdf", { codigo: this.strCodigo });
        },

        // ---------- Crear y editar ----------

        valores() {
            return [this.objCabecera, this.objLinea, this.arrLineas];
        },

        async cargar(codigo, isConsulta) {
            const objInicial = await this.post("datos-iniciales");
            if (!objInicial.status) {
                this.strError = objInicial.msg;
                return;
            }
            this.arrConceptos = objInicial.conceptos;
            this.objProgramacion = objInicial.programacion;
            this.arrSecciones = objInicial.secciones;
            this.objClasificadores = objInicial.clasificadores;
            this.isRegalias = Boolean(objInicial.regalias);
            if (codigo !== "") {
                const objData = await this.post("datos", { codigo });
                if (!objData.status) {
                    this.strError = objData.msg;
                    return;
                }
                this.mostrar(objData, isConsulta);
            }
            this.strGuardado = huella(this.valores());
            this.isCargado = true;
        },

        /**
         * Un código que los catálogos no conocen se ve en consulta. Al editar queda
         * vacío, para volver a elegirlo, y se avisa cuál era.
         */
        mostrar({ retencion, vecinos, advertencias }, isConsulta) {
            this.arrPorElegir = [];
            const isDeTerceros = retencion.third_parties_defined && retencion.third_parties;
            const seLlena = (campo) => campo === "concepto de ingreso" || (!isDeTerceros && (campo !== "concepto SGR" || this.isRegalias));
            const elegido = (nombrado, guardado, campo, index) => {
                const isDesconocido = nombrado.code === "" && !["", "-1"].includes(String(guardado ?? ""));
                if (isDesconocido && !isConsulta && seLlena(campo)) {
                    this.arrPorElegir.push(`${campo} ${guardado} (detalle ${index + 1})`);
                }
                if (nombrado.code !== "" || !isConsulta) {
                    return { code: nombrado.code, name: nombrado.name };
                }
                return { code: guardado === "-1" ? "" : guardado, name: "" };
            };
            this.strCodigo = retencion.code;
            this.strTipo = retencion.type_label;
            this.isActivo = retencion.status === "S";
            this.objVecinos = vecinos;
            this.objAdvertencias = advertencias;
            this.objCabecera = {
                nombre: retencion.name,
                valor: retencion.value,
                terceros: retencion.third_parties_defined ? (retencion.third_parties ? "1" : "0") : "",
                iva: retencion.vat ? "1" : "0",
                nomina: retencion.payroll ? "1" : "0",
            };
            this.arrLineas = retencion.lines.map((linea, index) => ({
                causacion: elegido(linea.causation, linea.stored.causation, "concepto de causación", index).code,
                ingreso: elegido(linea.income, linea.stored.income, "concepto de ingreso", index).code,
                sgr: elegido(linea.sgr, linea.stored.sgr, "concepto SGR", index).code,
                porcentaje: linea.percentage,
                destino: linea.destination,
                cuenta: elegido(linea.account, linea.stored.account, "cuenta", index),
                clasificador: linea.classifier,
                clasificadora: elegido(linea.classifier_account, linea.stored.classifier_account, "cuenta clasificadora", index),
                fuente: elegido(linea.source, linea.stored.source, "fuente", index),
                seccion: elegido(linea.section, linea.stored.section, "sección", index).code,
            }));
            this.objLinea = this.otraLinea();
        },

        /** Propone el porcentaje que falta para 100. */
        otraLinea() {
            return lineaNueva(Math.max(0, redondear(100 - this.totalPorcentaje)));
        },

        siNo(valor) {
            return { 1: "Sí", 0: "No" }[valor] ?? "Sin definir";
        },

        conceptosDe(tipo) {
            return this.arrConceptos.filter((concepto) => concepto.type === tipo);
        },

        nombreConcepto(codigo, tipo) {
            return this.arrConceptos.find((concepto) => concepto.type === tipo && concepto.code === codigo)?.name ?? "";
        },

        nombreSeccion(codigo) {
            const seccion = this.arrSecciones.find((e) => e.code === codigo);
            return seccion ? `${seccion.code} - ${seccion.name}` : codigo;
        },

        /** El dato obligatorio que le falta a una línea, o ''. */
        faltaEnLinea(linea) {
            if (linea.ingreso === "") {
                return "el concepto de ingreso";
            }
            if (!this.isPropia) {
                return "";
            }
            if (linea.causacion === "") {
                return "el concepto de causación";
            }
            if (linea.cuenta.code === "") {
                return "la cuenta presupuestal";
            }
            if (linea.clasificador && linea.clasificadora.code === "") {
                return "la cuenta de " + this.objClasificadores[linea.clasificador];
            }
            return linea.fuente.code === "" ? "la fuente" : "";
        },

        errorLinea(linea) {
            const falta = this.faltaEnLinea(linea);
            if (falta) {
                return "Elija " + falta + ".";
            }
            const porcentaje = Number(linea.porcentaje);
            if (linea.porcentaje === "" || !(porcentaje > 0) || porcentaje > 100) {
                return "El porcentaje debe ser mayor que 0 y hasta 100.";
            }
            if (redondear(this.totalPorcentaje + porcentaje) > 100) {
                return "La suma de porcentajes no debe ser mayor a 100.";
            }
            const clave = (e) => [e.causacion, e.ingreso, e.sgr, e.cuenta.code, e.destino, e.clasificadora.code, e.fuente.code, e.seccion].join("|");
            return this.arrLineas.some((e) => clave(e) === clave(linea)) ? "Este detalle ya fue agregado, debe tener al menos un dato distinto." : "";
        },

        agregar() {
            const soloIngreso = { causacion: "", cuenta: vacio(), clasificador: "", clasificadora: vacio(), fuente: vacio(), seccion: "" };
            const linea = { ...this.objLinea, ...(this.usaSgr ? {} : { sgr: "" }), ...(this.isPropia ? {} : soloIngreso) };
            const error = this.errorLinea(linea);
            if (error) {
                this.alerta(error, "warning");
                return;
            }
            this.arrLineas.push({ ...linea, porcentaje: Number(linea.porcentaje) });
            this.objLinea = this.otraLinea();
        },

        /** Devuelve una línea al paso 3 para cambiarla y agregarla otra vez. */
        corregir(index) {
            if (this.objCabecera.terceros === "") {
                this.alerta("Defina primero si la retención es propia o de terceros.", "warning");
                return;
            }
            if (this.hayLineaPendiente) {
                this.alerta("Hay un detalle sin agregar. Agréguelo o borre sus datos antes de corregir otro.", "warning");
                return;
            }
            this.objLinea = this.arrLineas.splice(index, 1)[0];
        },

        async save() {
            if (this.isLoading) {
                return;
            }
            // Una línea escrita y sin agregar se perdería al guardar.
            if (this.hayLineaPendiente) {
                this.alerta("Hay un detalle sin agregar. Agréguelo o borre sus datos antes de guardar.", "warning");
                return;
            }
            if (!(await this.estaCompleto()) || !(await this.confirmar("¿Está seguro de guardar?"))) {
                return;
            }
            const cabecera = this.objCabecera;
            this.isLoading = true;
            const objData = await this.post(this.strCodigo ? "actualizar" : "guardar", {
                codigo: this.strCodigo,
                nombre: cabecera.nombre,
                retencion: cabecera.valor,
                terceros: cabecera.terceros,
                iva: cabecera.iva,
                nomina: cabecera.nomina,
                detalles: JSON.stringify(this.arrLineas.map((linea) => ({
                    causacion: linea.causacion,
                    ingreso: linea.ingreso,
                    sgr: linea.sgr,
                    porcentaje: linea.porcentaje,
                    destino: linea.destino,
                    cuenta: linea.cuenta.code,
                    clasificadora: linea.clasificadora.code,
                    fuente: linea.fuente.code,
                    seccion: linea.seccion,
                }))),
            });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            const { errores, avisos } = objData.advertencias;
            if (errores.length || avisos.length) {
                await Swal.fire({
                    icon: "warning",
                    title: errores.length ? "Guardada, pero no se puede usar todavía" : "Guardada, con avisos",
                    html: "<p>" + escapar(objData.msg) + "</p><ul class='text-start'>" + [...errores, ...avisos].map((texto) => "<li>" + escapar(texto) + "</li>").join("") + "</ul>",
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
