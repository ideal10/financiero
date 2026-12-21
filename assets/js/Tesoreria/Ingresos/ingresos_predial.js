/**
 * Tesorería > Recursos > Menú de ingresos > Predial: crear (tipo_pagina 1),
 * buscar (3) and editar (4). The data comes from
 * app/Http/Controllers/Tesoreria/Ingresos/IngresosPredialController.php,
 * which reads and saves the codes through Modules\Tesoreria\ImpuestoPredial\Ingresos
 * (see docs/es/tesoreria/ingresos-predial.md).
 */
import { EstadoFormulario, confirmarDescartar, huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";

const urlBase = base_url + "/tesoreria/ingresos/predial/";

const vacio = () => ({ code: "", name: "" });
const lineaNueva = () => ({ concepto: "", porcentaje: 100, cuenta: vacio(), clasificador: "", clasificadora: vacio(), fuente: vacio() });

const app = {
    data() {
        return {
            isLoading: false,

            // Buscar
            strTexto: "",
            strMarcado: "",
            arrData: [],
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
            strNombre: "",
            strVigencia: "",
            strVigenciaGuardada: "",
            objVecinos: { previous: null, next: null },
            arrConceptos: [],
            objClasificadores: {},
            objLinea: lineaNueva(),
            arrLineas: [],

            // Search window: cuenta, fuente or clasificadora.
            strModal: "",
            strBuscarModal: "",
            arrModal: [],
        };
    },
    computed: {
        /** Crear: the user entered something. Editar: the form differs from what was loaded. */
        hayCambios() {
            if (!this.isCargado) {
                return false;
            }
            if (this.strCodigo) {
                return huella(this.valoresEditables()) !== this.strGuardado;
            }
            return this.strNombre.trim() !== "" || this.arrLineas.length > 0;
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
            this.getDatosIniciales().then((cargado) => (this.isCargado = cargado));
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

        /** The server filters as the legacy page did (SQL LIKE), so every keystroke asks it, a moment after typing stops. */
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

        /** The code Editar came back from, marked and scrolled to, as the legacy page did. */
        mostrarMarcado() {
            if (this.strMarcado === "") {
                return;
            }
            this.$nextTick(() => {
                const fila = this.$refs["fila-" + this.strMarcado];
                (Array.isArray(fila) ? fila[0] : fila)?.scrollIntoView({ block: "center" });
            });
        },

        editar(codigo) {
            window.location.href = urlBase + "editar/" + encodeURIComponent(codigo);
        },

        async cambiarEstado(fila, evento) {
            const estado = fila.status === "S" ? "N" : "S";
            const confirmado = await this.confirmar(estado === "S" ? "¿Desea activar el ingreso?" : "¿Desea desactivar el ingreso?", fila.code + " - " + fila.name);
            if (!confirmado) {
                evento.target.checked = fila.status === "S";
                return;
            }
            this.isLoading = true;
            const objData = await this.post("estado", { codigo: fila.code, estado });
            this.isLoading = false;
            if (!objData.status) {
                evento.target.checked = fila.status === "S";
                this.alerta(objData.msg);
                return;
            }
            fila.status = estado;
            Swal.fire({ icon: "success", title: "Estado actualizado", confirmButtonText: "Continuar", timer: 1500 });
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
            return { nombre: this.strNombre, lineas: this.arrLineas };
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
            this.objClasificadores = objData.clasificadores;
            this.strVigencia = objData.vigencia;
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
            this.strNombre = ingreso.name;
            this.strVigenciaGuardada = ingreso.year;
            this.objVecinos = objData.vecinos;
            this.arrLineas = ingreso.lines.map((linea) => ({
                concepto: linea.concepto,
                porcentaje: linea.porcentaje,
                cuenta: { code: linea.cuenta, name: linea.cuenta_nombre },
                clasificadora: { code: linea.clasificadora, name: "" },
                fuente: { code: linea.fuente, name: "" },
            }));
            this.strGuardado = huella(this.valoresEditables());
            this.isCargado = true;
        },

        /** The arrows of the legacy screen: the previous or next code, in code order. */
        async irA(codigo) {
            if (!codigo || !(await confirmarDescartar(this.hayCambios))) {
                return;
            }
            permitirSalida();
            this.editar(codigo);
        },

        nombreConcepto(codigo) {
            const concepto = this.arrConceptos.find((e) => e.code === codigo);
            return concepto ? `${concepto.code} - ${concepto.name}` : codigo;
        },

        async abrirModal(tipo) {
            this.strModal = tipo;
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
                this.objLinea.fuente = vacio();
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
                    this.objLinea.fuente = vacio();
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

        /** The checks of the legacy Agregar button: a concept and a percentage. */
        agregar() {
            const linea = this.objLinea;
            const porcentaje = String(linea.porcentaje ?? "").trim();
            if (linea.concepto === "") {
                this.alerta("Seleccione el concepto contable.", "warning");
                return;
            }
            if (porcentaje === "" || Number.isNaN(Number(porcentaje)) || Number(porcentaje) < 0 || porcentaje.length > 5) {
                this.alerta("El porcentaje debe ser un número de hasta 5 caracteres.", "warning");
                return;
            }
            this.arrLineas.push({
                concepto: linea.concepto,
                porcentaje,
                cuenta: { ...linea.cuenta },
                clasificadora: { ...linea.clasificadora },
                fuente: { ...linea.fuente },
            });
            this.objLinea = lineaNueva();
        },

        async eliminar(index) {
            if (await this.confirmar("¿Desea eliminar la línea?")) {
                this.arrLineas.splice(index, 1);
            }
        },

        async save() {
            if (!this.strVigencia) {
                this.alerta("No tiene una vigencia asignada: pida al administrador que se la asigne antes de guardar.", "warning");
                return;
            }
            if (this.strNombre.trim() === "") {
                this.alerta("Escriba el nombre del ingreso.", "warning");
                return;
            }
            if (!this.arrLineas.length) {
                this.alerta("Agregue al menos una línea de detalle.", "warning");
                return;
            }
            if (!(await this.confirmar("¿Desea guardar?", "El detalle queda en la vigencia " + this.strVigencia + "."))) {
                return;
            }
            const datos = {
                nombre: this.strNombre,
                lineas: JSON.stringify(this.arrLineas.map((linea) => ({
                    concepto: linea.concepto,
                    porcentaje: linea.porcentaje,
                    cuenta: linea.cuenta.code,
                    clasificadora: linea.clasificadora.code,
                    fuente: linea.fuente.code,
                }))),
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
            await Swal.fire({ icon: "success", title: "Guardado", text: objData.msg, confirmButtonText: "Continuar", timer: 1500 });
            permitirSalida();
            this.editar(objData.codigo);
        },
    },
};

const App = Vue.createApp(app);
App.component("estado-formulario", EstadoFormulario);
App.mount("#myapp");
