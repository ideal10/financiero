/**
 * Tesorería > Recursos > Menú de ingresos > Recaudo Impuestos: crear
 * (tipo_pagina 1), buscar (3) and editar (4) the income codes of "otros
 * tributos". The data comes from
 * app/Http/Controllers/Tesoreria/Ingresos/IngresosOtrosTributosController.php,
 * which reads and saves the codes through Modules\Tesoreria\OtrosTributos
 * (see docs/es/tesoreria/ingresos-otros-tributos.md).
 */
import { EstadoFormulario, confirmarDescartar, huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";

const urlBase = base_url + "/tesoreria/ingresos/otros-tributos/";

const vacio = () => ({ code: "", name: "" });
const lineaNueva = (seccion = "") => ({ concepto: "", porcentaje: 100, cuenta: vacio(), clasificador: "", clasificadora: vacio(), fuente: vacio(), seccion });
const cabeceraNueva = () => ({ nombre: "", precio: 0, tipo: "C", tercero: "2", destino: "", tipo_ingreso: "normal", contabilizar: "S", presupuesto: "2" });

const app = {
    data() {
        return {
            isLoading: false,

            // Buscar
            strTexto: "",
            strMarcado: "",
            arrData: [],
            isSoloProblemas: false,
            isBuscado: false,
            isEscritura: false,
            intEspera: null,
            intPeticion: 0,

            // Crear y editar
            isCargado: false,
            strError: "",
            strGuardado: "",
            strCodigo: "",
            strSiguiente: "",
            strTipoGuardado: "C",
            objVecinos: { previous: null, next: null },
            arrConceptos: [],
            arrSecciones: [],
            objClasificadores: {},
            objDestinos: {},
            objTiposIngreso: {},
            objCabecera: cabeceraNueva(),
            objLinea: lineaNueva(),
            arrLineas: [],
            arrFuentes: [],
            objFuente: vacio(),

            // Search window: cuenta, fuente or clasificadora; the source picked goes to the line or to the simple code's list.
            strModal: "",
            strModalDestino: "linea",
            strBuscarModal: "",
            arrModal: [],
        };
    },
    computed: {
        /** Buscar: the codes found, or only those whose parametrization has problems. */
        arrVisibles() {
            return this.isSoloProblemas ? this.arrData.filter((data) => data.problems.length > 0 || data.warnings.length > 0) : this.arrData;
        },
        /** Buscar: how many of the codes found cannot be posted completely. */
        intConProblemas() {
            return this.arrData.filter((data) => data.problems.length > 0).length;
        },
        /** Account, classifier account and sources only for a code of its own that affects the budget. */
        isPresupuestal() {
            return this.objCabecera.tercero === "2" && this.objCabecera.presupuesto === "2";
        },
        totalPorcentaje() {
            return Math.round(this.arrLineas.reduce((total, linea) => total + Number(linea.porcentaje), 0) * 10000) / 10000;
        },
        /** Crear: the user entered something. Editar: the form differs from what was loaded. */
        hayCambios() {
            if (!this.isCargado) {
                return false;
            }
            if (this.strCodigo) {
                return huella(this.valoresEditables()) !== this.strGuardado;
            }
            return this.objCabecera.nombre.trim() !== "" || this.arrLineas.length > 0 || this.objLinea.concepto !== "";
        },
        tituloModal() {
            if (this.strModal === "cuenta") {
                return "Buscar cuentas presupuestales";
            }
            if (this.strModal === "fuente") {
                return "Buscar fuentes";
            }
            return "Buscar " + (this.objClasificadores[this.objLinea.clasificador] ?? "");
        },
    },
    mounted() {
        protegerSalida(() => this.hayCambios);
        const pageType = Number(this.$refs.pageType.value);
        if (pageType === 1) {
            this.getDatosIniciales().then((cargado) => {
                this.objLinea = lineaNueva(this.arrSecciones[0]?.code ?? "");
                this.isCargado = cargado;
            });
        } else if (pageType === 3) {
            this.strMarcado = this.$refs.strMarcado.value;
            this.strTexto = this.$refs.strFiltro.value;
            this.getBusqueda().then(() => this.mostrarMarcado());
        } else if (pageType === 4) {
            this.cargarEdicion(this.$refs.strEditar.value);
        }
    },
    methods: {
        async post(metodo, datos = {}) {
            const formData = new FormData();
            Object.entries(datos).forEach(([clave, valor]) => formData.append(clave, valor));
            try {
                const response = await fetch(urlBase + metodo, { method: "POST", body: formData });
                const objData = await response.json();
                if (!response.ok && objData.status === undefined) {
                    return { status: false, msg: objData.message ?? "Datos no válidos." };
                }
                return objData;
            } catch (error) {
                return { status: false, msg: "No se pudo comunicar con el servidor." };
            }
        },

        alerta(texto, icono = "error") {
            Swal.fire({ icon: icono, title: icono === "error" ? "Error!" : "Atención!", text: texto, confirmButtonText: "Continuar" });
        },

        async confirmar(titulo, texto = "") {
            const result = await Swal.fire({ icon: "warning", title: titulo, text: texto, showCancelButton: true, confirmButtonText: "Sí", cancelButtonText: "No, cancelar" });
            return result.isConfirmed;
        },

        // ---------- Buscar ----------

        /** The server filters as the legacy page did (SQL LIKE 'texto%'), so every keystroke asks it, a moment after typing stops. */
        buscarAlEscribir() {
            clearTimeout(this.intEspera);
            this.intEspera = setTimeout(() => this.getBusqueda(), 300);
        },

        async getBusqueda() {
            const peticion = ++this.intPeticion;
            this.isLoading = true;
            const objData = await this.post("busqueda", { texto: this.strTexto });
            if (peticion !== this.intPeticion) {
                return;
            }
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrData = objData.data;
            this.isEscritura = objData.puede_escribir;
            this.isBuscado = true;
        },

        /** The code Editar came back from, marked and scrolled to. */
        mostrarMarcado() {
            if (this.strMarcado === "") {
                return;
            }
            this.$nextTick(() => {
                const fila = this.$refs["fila-" + this.strMarcado];
                (Array.isArray(fila) ? fila[0] : fila)?.scrollIntoView({ block: "center" });
            });
        },

        escapar(texto) {
            const div = document.createElement("div");
            div.textContent = texto;
            return div.innerHTML;
        },

        tituloFila(fila) {
            const estado = { sin_cuenta: "Cuenta sin asignar. ", no_habilitada: "Cuenta no habilitada. " }[fila.account_state] ?? "";
            return estado + (this.isEscritura ? "Doble clic para editar el ingreso" : "");
        },

        editar(codigo) {
            window.location.href = urlBase + "editar/" + encodeURIComponent(codigo);
        },

        /** The Excel runs the last search's filter again on the server. */
        excel() {
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = urlBase + "excel";
            const input = document.createElement("input");
            input.type = "hidden";
            input.name = "texto";
            input.value = this.strTexto;
            form.appendChild(input);
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },

        // ---------- Crear y editar ----------

        /** The values the user can change in the form, to compare with the loaded ones. */
        valoresEditables() {
            return {
                cabecera: this.objCabecera,
                linea: this.objCabecera.tipo === "S" ? this.objLinea : null,
                lineas: this.arrLineas,
                fuentes: this.arrFuentes.map((fuente) => fuente.code),
            };
        },

        async getDatosIniciales() {
            this.isLoading = true;
            const objData = await this.post("datos-iniciales");
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return false;
            }
            this.arrConceptos = objData.conceptos;
            this.arrSecciones = objData.secciones;
            this.objClasificadores = objData.clasificadores;
            this.objDestinos = objData.destinos;
            this.objTiposIngreso = objData.tipos_ingreso;
            this.strSiguiente = objData.siguiente;
            return true;
        },

        async cargarEdicion(codigo) {
            if (!(await this.getDatosIniciales())) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("datos", { codigo });
            this.isLoading = false;
            if (!objData.status) {
                this.strError = objData.msg;
                return;
            }
            const ingreso = objData.ingreso;
            this.strCodigo = ingreso.code;
            this.strTipoGuardado = ingreso.type === "S" ? "S" : "C";
            this.objVecinos = objData.vecinos;
            this.objCabecera = {
                nombre: ingreso.name,
                precio: ingreso.price,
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
                seccion_nombre: linea.seccion_nombre,
            }));
            if (this.strTipoGuardado === "S") {
                this.objLinea = lineas[0] ?? lineaNueva();
                this.arrLineas = [];
            } else {
                this.objLinea = lineaNueva(this.arrSecciones[0]?.code ?? "");
                this.arrLineas = lineas;
            }
            this.arrFuentes = ingreso.sources.map((fuente) => ({ ...fuente }));
            this.strGuardado = huella(this.valoresEditables());
            this.isCargado = true;
        },

        /** The arrows of the legacy screen: the previous or next code. */
        async irA(codigo) {
            if (!codigo || !(await confirmarDescartar(this.hayCambios))) {
                return;
            }
            permitirSalida();
            this.editar(codigo);
        },

        /** A simple code turned compound takes its line to the list, and back while not saved. */
        cambiarTipo() {
            if (this.objCabecera.tipo === "C") {
                this.arrLineas = this.objLinea.concepto ? [{ ...this.objLinea, seccion: this.objLinea.seccion || (this.arrSecciones[0]?.code ?? "") }] : [];
                this.objLinea = lineaNueva(this.arrSecciones[0]?.code ?? "");
            } else {
                this.objLinea = this.arrLineas[0] ? { ...this.arrLineas[0] } : lineaNueva();
                this.arrLineas = [];
            }
        },

        async cambiarPresupuesto() {
            if (this.objCabecera.presupuesto === "1" && !(await this.confirmar("¿Está seguro de que no afecta presupuesto?"))) {
                this.objCabecera.presupuesto = "2";
            }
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

        conNombre(item) {
            return item.code && item.name ? `${item.code} - ${item.name}` : item.code;
        },

        async abrirModal(tipo, destino = "linea") {
            this.strModal = tipo;
            this.strModalDestino = destino;
            this.strBuscarModal = "";
            this.arrModal = [];
            await this.buscarModal();
        },

        async buscarModal() {
            const metodo = { cuenta: "cuentas", fuente: "fuentes", clasificadora: "clasificadoras" }[this.strModal];
            this.isLoading = true;
            const objData = await this.post(metodo, { buscar: this.strBuscarModal, clasificador: this.objLinea.clasificador });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrModal = objData.data;
        },

        async elegirModal(item) {
            if (this.strModal === "cuenta") {
                if (item.selectable === false) {
                    this.alerta("Seleccione una cuenta de detalle.", "warning");
                    return;
                }
                await this.elegirCuenta(item.code);
            } else if (this.strModal === "fuente" && this.strModalDestino === "simple") {
                this.objFuente = { code: item.code, name: item.name };
            } else {
                this.objLinea[this.strModal] = { code: item.code, name: item.name };
            }
            this.strModal = "";
        },

        /** Picks the account and, when it has a classifier, asks for its classifier account. */
        async elegirCuenta(codigo) {
            this.isLoading = true;
            const objData = await this.post("cuenta", { codigo });
            this.isLoading = false;
            this.objLinea.clasificadora = vacio();
            if (!objData.status) {
                this.objLinea.cuenta = vacio();
                this.objLinea.clasificador = "";
                this.alerta(objData.msg, "warning");
                return;
            }
            this.objLinea.cuenta = { ...objData.cuenta };
            this.objLinea.clasificador = objData.clasificador;
        },

        async buscarCodigo(tipo) {
            const codigo = this.objLinea[tipo].code.trim();
            if (codigo === "") {
                this.objLinea[tipo] = vacio();
                if (tipo === "cuenta") {
                    this.objLinea.clasificador = "";
                    this.objLinea.clasificadora = vacio();
                }
                return;
            }
            if (tipo === "cuenta") {
                await this.elegirCuenta(codigo);
                return;
            }
            this.isLoading = true;
            const objData = await this.post(tipo === "fuente" ? "fuentes" : "clasificadoras", { codigo, clasificador: this.objLinea.clasificador });
            this.isLoading = false;
            if (!objData.status) {
                this.objLinea[tipo] = vacio();
                this.alerta(objData.msg, "warning");
                return;
            }
            this.objLinea[tipo] = { ...(objData.fuente ?? objData.cuenta) };
        },

        async buscarFuenteSimple() {
            const codigo = this.objFuente.code.trim();
            if (codigo === "") {
                this.objFuente = vacio();
                return;
            }
            this.isLoading = true;
            const objData = await this.post("fuentes", { codigo });
            this.isLoading = false;
            if (!objData.status) {
                this.objFuente = vacio();
                this.alerta(objData.msg, "warning");
                return;
            }
            this.objFuente = { ...objData.fuente };
        },

        agregarFuente() {
            if (this.objFuente.code === "" || this.objFuente.name === "") {
                this.alerta("Elija una fuente.", "warning");
                return;
            }
            if (this.arrFuentes.some((fuente) => fuente.code === this.objFuente.code)) {
                this.alerta("Esta fuente ya ha sido agregada, intente con otra.", "warning");
                return;
            }
            this.arrFuentes.push({ ...this.objFuente });
            this.objFuente = vacio();
        },

        /** The checks of a line: concept, percentage and, when the code posts to the budget, the account and its classifier account. */
        validarLinea(linea, totalOtras = 0) {
            const porcentaje = String(linea.porcentaje ?? "").trim();
            if (linea.concepto === "") {
                return "Seleccione el concepto contable.";
            }
            if (porcentaje === "" || Number.isNaN(Number(porcentaje)) || Number(porcentaje) <= 0 || porcentaje.length > 5) {
                return "El porcentaje debe ser un número mayor que 0 de hasta 5 caracteres.";
            }
            if (Number(porcentaje) + totalOtras > 100) {
                return this.objCabecera.tipo === "S" ? "El porcentaje no puede ser mayor a 100." : "La suma de porcentajes no debe ser mayor a 100.";
            }
            if (this.isPresupuestal) {
                if (linea.cuenta.code === "") {
                    return "Elija la cuenta presupuestal.";
                }
                if (linea.clasificador && linea.clasificadora.code === "") {
                    return "Seleccione la cuenta de " + this.objClasificadores[linea.clasificador] + ".";
                }
            }
            return "";
        },

        agregar() {
            const error = this.validarLinea(this.objLinea, this.totalPorcentaje);
            if (error) {
                this.alerta(error, "warning");
                return;
            }
            const linea = this.objLinea;
            this.arrLineas.push({
                ...linea,
                porcentaje: String(linea.porcentaje).trim(),
                cuenta: this.isPresupuestal ? { ...linea.cuenta } : vacio(),
                clasificador: this.isPresupuestal ? linea.clasificador : "",
                clasificadora: this.isPresupuestal ? { ...linea.clasificadora } : vacio(),
                fuente: this.isPresupuestal ? { ...linea.fuente } : vacio(),
            });
            this.objLinea = lineaNueva(linea.seccion);
        },

        async eliminar(index) {
            if (await this.confirmar("¿Desea eliminar la línea?")) {
                this.arrLineas.splice(index, 1);
            }
        },

        async save() {
            const cabecera = this.objCabecera;
            if (cabecera.nombre.trim() === "") {
                this.alerta("Escriba el nombre del ingreso.", "warning");
                return;
            }
            if (cabecera.tercero === "") {
                this.alerta("Indique si el ingreso es de terceros.", "warning");
                return;
            }
            const lineas = cabecera.tipo === "S" ? [this.objLinea] : this.arrLineas;
            if (cabecera.tipo === "S") {
                const error = this.validarLinea(this.objLinea);
                if (error) {
                    this.alerta(error, "warning");
                    return;
                }
                if (this.isPresupuestal && !this.arrFuentes.length) {
                    this.alerta("Agregue al menos una fuente.", "warning");
                    return;
                }
            } else if (!lineas.length) {
                this.alerta("Agregue al menos una línea de detalle.", "warning");
                return;
            }
            if (!(await this.confirmar("¿Desea guardar?"))) {
                return;
            }
            const datos = {
                nombre: cabecera.nombre,
                tipo: cabecera.tipo,
                tercero: cabecera.tercero,
                destino: cabecera.destino,
                tipo_ingreso: cabecera.tipo_ingreso,
                contabilizar: cabecera.contabilizar,
                presupuesto: cabecera.presupuesto,
                precio: cabecera.precio,
                lineas: JSON.stringify(lineas.map((linea) => ({
                    concepto: linea.concepto,
                    porcentaje: linea.porcentaje,
                    cuenta: linea.cuenta.code,
                    clasificadora: linea.clasificadora.code,
                    fuente: linea.fuente.code,
                    seccion: linea.seccion,
                }))),
                fuentes: JSON.stringify(this.arrFuentes.map((fuente) => fuente.code)),
            };
            if (this.strCodigo) {
                datos.codigo = this.strCodigo;
            }
            this.isLoading = true;
            const objData = await this.post(this.strCodigo ? "actualizar" : "guardar", datos);
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            if (objData.advertencias?.length) {
                await Swal.fire({
                    icon: "warning",
                    title: "Guardado, pero mal parametrizado",
                    html: "<p>" + objData.msg + "</p><ul class='text-start'>" + objData.advertencias.map((texto) => "<li>" + this.escapar(texto) + "</li>").join("") + "</ul>",
                    confirmButtonText: "Continuar",
                });
            } else {
                await Swal.fire({ icon: "success", title: "Guardado", text: objData.msg, confirmButtonText: "Continuar", timer: 1500 });
            }
            permitirSalida();
            this.editar(objData.codigo);
        },
    },
};

const App = Vue.createApp(app);
App.component("estado-formulario", EstadoFormulario);
App.mount("#myapp");
