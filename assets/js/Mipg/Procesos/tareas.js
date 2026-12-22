/**
 * Herramientas MIPG > Procesos > Tareas: the inbox (tipo_pagina 3), where a
 * task is read and answered without leaving it, and the form of a new
 * internal task (1). The data comes from
 * app/Http/Controllers/Mipg/Procesos/TareasController.php, which reads and
 * saves it through Modules\Mipg\Tareas (see docs/es/mipg/tareas.md).
 */
import { EstadoFormulario, huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
const urlBase = base_url + "/mipg/procesos/tareas/";

/** What can be done with a task; the server says which of them each task allows. */
const ACCIONES = [
    { codigo: "contestar", nombre: "Contestar", efecto: "La tarea queda terminada para usted.", texto: "Respuesta", funcionarios: "Enviar copia a (opcional)", boton: "Enviar respuesta" },
    { codigo: "consultar", nombre: "Consultar", efecto: "Pregunta a otros; la tarea sigue pendiente para usted.", texto: "Consulta", funcionarios: "Consultar a", boton: "Enviar consulta" },
    { codigo: "redirigir", nombre: "Redirigir", efecto: "La tarea pasa a otro funcionario y sale de sus pendientes.", texto: "Motivo", funcionarios: "Pasar a", boton: "Redirigir" },
    { codigo: "compartir", nombre: "Compartir", efecto: "Otros la leen; la tarea sigue pendiente para usted.", texto: "Mensaje (opcional)", funcionarios: "Compartir con", boton: "Compartir" },
];

/** Below this width the list and the task take turns (css/style.css, "Tareas"). */
const PANTALLA_ANGOSTA = "(max-width: 900px)";

const filtrosVacios = () => ({ texto: "", clase: "", fecha_inicial: "", fecha_final: "" });

const app = {
    data() {
        return {
            isLoading: false,
            intTipoPagina: 0,

            // The people and files of the answer or of the new task
            arrFuncionarios: [],
            arrElegidos: [],
            arrArchivos: [],
            blnModal: false,
            strBuscar: "",

            // Bandeja
            strVista: "mias",
            blnTerminadas: false,
            objBuscar: filtrosVacios(),
            objPendientes: { mias: 0, asignadas: 0 },
            objGrupos: {},
            arrFilas: [],
            intPagina: 1,
            intPaginas: 1,
            blnCargado: false,
            intAbierta: 0,
            objTarea: null,
            strError: "",
            blnVerTarea: false,
            objRespuesta: { accion: "", texto: "" },

            // Nueva
            objForm: { tipo: "", descripcion: "", fecha_limite: "" },
            arrTipos: [],
            strHoy: "",
            strGuardado: "",
        };
    },
    computed: {
        esMia() {
            return this.strVista === "mias";
        },
        hayFiltros() {
            return Object.values(this.objBuscar).some((valor) => valor !== "");
        },
        /** The pending tasks under the title of their group; the finished ones together. */
        grupos() {
            if (this.blnTerminadas) {
                return [{ codigo: "terminadas", titulo: "", filas: this.arrFilas }];
            }
            return Object.entries(this.objGrupos)
                .map(([codigo, titulo]) => ({ codigo, titulo, filas: this.arrFilas.filter((fila) => fila.group === codigo) }))
                .filter((grupo) => grupo.filas.length);
        },
        acciones() {
            return ACCIONES.filter((accion) => this.objTarea?.actions.includes(accion.codigo));
        },
        accionElegida() {
            return this.acciones.find((accion) => accion.codigo === this.objRespuesta.accion) ?? null;
        },
        faltaRespuesta() {
            const accion = this.objRespuesta.accion;
            if (accion !== "compartir" && this.objRespuesta.texto.trim() === "") {
                return { contestar: "escribir la respuesta", consultar: "escribir la consulta", redirigir: "escribir el motivo" }[accion] ?? "";
            }
            return accion !== "contestar" && !this.arrElegidos.length ? "agregar el funcionario" : "";
        },
        tipoElegido() {
            return this.arrTipos.find((tipo) => String(tipo.code) === this.objForm.tipo) ?? null;
        },
        faltaArchivo() {
            return Boolean(this.tipoElegido?.needs_file) && !this.arrArchivos.length;
        },
        /** What the guide of a new task shows. The server checks it all again. */
        pasos() {
            const responden = this.arrElegidos.filter((funcionario) => funcionario.responde).length;
            const leen = this.arrElegidos.length - responden;
            const archivos = this.arrArchivos.length;
            return [
                {
                    numero: 1,
                    titulo: "Qué se pide",
                    faltan: [this.objForm.tipo === "" && "el tipo", this.objForm.descripcion.trim() === "" && "la descripción"].filter(Boolean),
                    resumen: this.objForm.fecha_limite ? `Para el ${this.fechaCorta(this.objForm.fecha_limite)}` : "Sin fecha límite",
                },
                {
                    numero: 2,
                    titulo: "Quiénes",
                    faltan: responden ? [] : ["quién responde"],
                    resumen: `${responden} ${responden === 1 ? "responde" : "responden"}` + (leen ? `, ${leen} solo ${leen === 1 ? "lee" : "leen"}` : ""),
                },
                {
                    numero: 3,
                    titulo: "Archivos",
                    faltan: [],
                    aviso: this.faltaArchivo,
                    resumen: archivos ? `${archivos} ${archivos === 1 ? "archivo" : "archivos"}` : (this.faltaArchivo ? "El tipo pide un archivo; puede asignarla sin él" : "Opcional"),
                },
            ].map((paso) => ({ aviso: false, ...paso, hecho: !paso.faltan.length && !paso.aviso }));
        },
        primerPendiente() {
            return this.pasos.find((paso) => paso.faltan.length) ?? null;
        },
        /** The employees who can still be added: nobody gets the same task twice. */
        funcionariosFiltrados() {
            const normal = (texto) => String(texto ?? "").normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();
            const buscado = normal(this.strBuscar.trim());
            const usados = new Set([...this.arrElegidos.map((funcionario) => funcionario.documento), ...(this.objTarea?.history ?? []).map((movimiento) => movimiento.document)]);
            return this.arrFuncionarios.filter((funcionario) => !usados.has(funcionario.document) && normal(`${funcionario.document} ${funcionario.name} ${funcionario.position_name}`).includes(buscado));
        },
        huellaFormulario() {
            return huella([this.objForm, this.arrElegidos.map((funcionario) => [funcionario.documento, funcionario.cargo, funcionario.responde, funcionario.actividad]), this.arrArchivos.length]);
        },
        hayCambios() {
            if (this.intTipoPagina === 1) {
                return this.strGuardado !== "" && this.huellaFormulario !== this.strGuardado;
            }
            return this.objRespuesta.texto.trim() !== "" || this.arrElegidos.length > 0 || this.arrArchivos.length > 0;
        },
    },
    watch: {
        /** The sidebar's number (App\Navigation\OptionBadges) is outside this app and was counted when the page loaded. */
        "objPendientes.mias"(pendientes) {
            document.querySelectorAll(".menu-sidebar .menu-contador").forEach((contador) => {
                contador.textContent = pendientes > 99 ? "99+" : pendientes;
                contador.title = `${pendientes} ${pendientes === 1 ? "pendiente" : "pendientes"}`;
                contador.hidden = pendientes === 0;
            });
        },
    },
    mounted() {
        this.intTipoPagina = Number(this.$refs.pageType.value);
        protegerSalida(() => this.hayCambios);
        if (this.intTipoPagina === 1) {
            this.getDatosIniciales();
        } else {
            this.iniciarBandeja();
        }
    },
    methods: {
        async post(metodo, datos = {}, archivos = []) {
            const formData = new FormData();
            Object.entries(datos).forEach(([clave, valor]) => formData.append(clave, valor));
            archivos.forEach((archivo) => formData.append("archivos[]", archivo));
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

        alerta(texto) {
            Swal.fire({ icon: "error", title: "Error!", text: texto, confirmButtonText: "Continuar" });
        },

        async confirmar(titulo, texto = "") {
            const result = await Swal.fire({ icon: "warning", title: titulo, text: texto, showCancelButton: true, confirmButtonText: "Sí", cancelButtonText: "No, cancelar" });
            return result.isConfirmed;
        },

        /** Y-m-d → d/m/Y. */
        fechaCorta(fecha) {
            const partes = String(fecha ?? "").split("-");
            return partes.length === 3 ? `${partes[2]}/${partes[1]}/${partes[0]}` : fecha;
        },

        // Funcionarios y archivos

        async abrirFuncionarios() {
            if (!this.arrFuncionarios.length) {
                const objData = await this.post("funcionarios");
                if (!objData.status) {
                    this.alerta(objData.msg);
                    return;
                }
                this.arrFuncionarios = objData.data;
            }
            this.strBuscar = "";
            this.blnModal = true;
            this.$nextTick(() => this.$refs.buscarModal.focus());
        },

        agregarFuncionario(funcionario) {
            this.arrElegidos.push({
                documento: funcionario.document,
                nombre: funcionario.name,
                cargo: funcionario.position,
                cargo_nombre: funcionario.position_name,
                activo: funcionario.user_active,
                responde: true,
                actividad: "",
            });
            this.blnModal = false;
        },

        agregarArchivos(archivos) {
            this.arrArchivos.push(...archivos);
        },

        elegirArchivos(event) {
            this.agregarArchivos(event.target.files);
            event.target.value = "";
        },

        // Bandeja

        /** The task of the link, if it brings one; else the first of the list, which is not marked as read. */
        async iniciarBandeja() {
            const parametros = new URLSearchParams(window.location.search);
            const asignada = Number(parametros.get("asignada"));
            const tarea = Number(parametros.get("tarea"));
            if (asignada) {
                this.strVista = "asignadas";
            }
            await this.getListado(1);
            if (asignada || tarea) {
                await this.abrir(asignada || tarea);
            } else {
                this.abrirPrimera();
            }
        },

        abrirPrimera() {
            const primera = this.grupos[0]?.filas[0];
            if (primera && !window.matchMedia(PANTALLA_ANGOSTA).matches) {
                this.getDetalle(primera.code);
            }
        },

        filtros(pagina = 1) {
            return { ...this.objBuscar, vista: this.strVista, terminadas: this.blnTerminadas ? 1 : 0, pagina };
        },

        async getListado(pagina) {
            clearTimeout(this.intPausa);
            const intento = (this.intListado = (this.intListado ?? 0) + 1);
            const objData = await this.post("listado", this.filtros(pagina));
            if (intento !== this.intListado) {
                return; // A newer search is on its way.
            }
            this.blnCargado = true;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrFilas = objData.data;
            this.objGrupos = objData.grupos;
            this.objPendientes = objData.pendientes;
            this.intPagina = pagina;
            this.intPaginas = objData.paginas;
            this.$refs.lista.scrollTop = 0;
        },

        buscarConPausa() {
            clearTimeout(this.intPausa);
            this.intPausa = setTimeout(() => this.getListado(1), 400);
        },

        /** The dates filter once both are chosen, or none. */
        cambiarFechas() {
            const { fecha_inicial: inicial, fecha_final: final } = this.objBuscar;
            if ((inicial === "") !== (final === "")) {
                return;
            }
            if (inicial > final) {
                this.alerta("La fecha inicial no puede ser mayor a la fecha final.");
                return;
            }
            this.getListado(1);
        },

        limpiarFiltros() {
            this.objBuscar = filtrosVacios();
            this.getListado(1);
        },

        async cambiarVista(vista) {
            if (vista !== this.strVista && (await this.descartarRespuesta())) {
                this.strVista = vista;
                this.objBuscar.clase = "";
                await this.recargarBandeja();
            }
        },

        async cambiarEstado(terminadas) {
            if (terminadas !== this.blnTerminadas && (await this.descartarRespuesta())) {
                this.blnTerminadas = terminadas;
                await this.recargarBandeja();
            }
        },

        async recargarBandeja() {
            this.cerrarTarea();
            this.arrFilas = [];
            this.blnCargado = false;
            await this.getListado(1);
            this.abrirPrimera();
        },

        cerrarTarea() {
            this.intAbierta = 0;
            this.objTarea = null;
            this.strError = "";
            this.blnVerTarea = false;
            window.history.replaceState(null, "", urlBase + "buscar");
        },

        /** False when the user keeps what they were writing. */
        async descartarRespuesta() {
            if (this.hayCambios && !(await this.confirmar("¿Descartar la respuesta sin enviar?", "Se perderá lo que escribió en la tarea abierta."))) {
                return false;
            }
            this.limpiarRespuesta();
            return true;
        },

        limpiarRespuesta() {
            this.objRespuesta = { accion: "", texto: "" };
            this.arrElegidos = [];
            this.arrArchivos = [];
        },

        /** The user opens a task: one that only had to be read is now read. */
        async abrir(codigo) {
            if (codigo === this.intAbierta && this.objTarea) {
                this.blnVerTarea = true;
                this.marcarLeida();
                return;
            }
            if (!(await this.descartarRespuesta())) {
                return;
            }
            this.blnVerTarea = true;
            window.history.replaceState(null, "", `${urlBase}buscar?${this.esMia ? "tarea" : "asignada"}=${codigo}`);
            if (await this.getDetalle(codigo)) {
                this.marcarLeida();
            }
        },

        /** True when the task is still the one the user wants once it arrives. */
        async getDetalle(codigo) {
            this.intAbierta = codigo;
            this.strError = "";
            const objData = await this.post("detalle", { codigo, vista: this.strVista });
            if (codigo !== this.intAbierta) {
                return false;
            }
            this.objTarea = objData.status ? objData.tarea : null;
            this.strError = objData.status ? "" : objData.msg;
            this.$refs.detalle.scrollTop = 0;
            return objData.status;
        },

        /** It stays in the list, as read, until the list is loaded again. */
        async marcarLeida() {
            const tarea = this.objTarea;
            if (!this.esMia || tarea?.group !== "leer") {
                return;
            }
            tarea.group = "terminadas";
            const objData = await this.post("leer", { codigo: tarea.code });
            if (!objData.status) {
                tarea.group = "leer";
                this.alerta(objData.msg);
                return;
            }
            Object.assign(tarea, { status_label: "Leída", light: "success" });
            const fila = this.arrFilas.find((candidata) => candidata.code === tarea.code);
            if (fila) {
                Object.assign(fila, { status_label: "Leída", light: "success", due_label: "Leída" });
            }
            this.objPendientes.mias = Math.max(0, this.objPendientes.mias - 1);
        },

        elegirAccion(accion) {
            this.objRespuesta.accion = accion;
            if (accion === "redirigir") {
                this.arrElegidos.splice(1);
            }
            if (accion === "compartir") {
                this.arrArchivos = [];
            }
        },

        async responder() {
            if (this.isLoading || !this.accionElegida || this.faltaRespuesta) {
                return;
            }
            const accion = this.accionElegida;
            if (accion.codigo !== "compartir" && !(await this.confirmar(`¿${accion.boton}?`, accion.efecto))) {
                return;
            }
            const codigo = this.objTarea.code;
            this.isLoading = true;
            const objData = await this.post("responder", {
                codigo,
                accion: accion.codigo,
                texto: this.objRespuesta.texto,
                funcionarios: JSON.stringify(this.arrElegidos.map(({ documento, cargo }) => ({ documento, cargo }))),
            }, this.arrArchivos);
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.limpiarRespuesta();
            Swal.fire({ icon: "success", title: "Enviado", text: objData.msg, confirmButtonText: "Continuar", timer: 1800 });
            await Promise.all([this.getListado(this.intPagina), this.getDetalle(codigo)]);
        },

        async anular() {
            const numero = this.objTarea.number;
            if (this.isLoading || !(await this.confirmar(`¿Anular la tarea ${numero}?`, "Sale de los pendientes de todos sus funcionarios."))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("anular", { numero });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            Swal.fire({ icon: "success", title: "Anulada", text: objData.msg, confirmButtonText: "Continuar", timer: 1800 });
            await Promise.all([this.getListado(this.intPagina), this.getDetalle(numero)]);
        },

        /** pdf or excel: every task of the view with its filters. */
        exportar(formato) {
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = urlBase + formato;
            Object.entries(this.filtros()).forEach(([clave, valor]) => {
                const input = document.createElement("input");
                input.type = "hidden";
                input.name = clave;
                input.value = valor;
                form.appendChild(input);
            });
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },

        // Nueva

        async getDatosIniciales() {
            const objData = await this.post("datos-iniciales");
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrTipos = objData.tipos;
            this.arrFuncionarios = objData.funcionarios;
            this.strHoy = objData.fecha;
            this.strGuardado = this.huellaFormulario;
        },

        cambiarTipo() {
            this.objForm.fecha_limite = this.tipoElegido?.limit ?? "";
        },

        irPaso(numero) {
            this.$refs["paso" + numero]?.scrollIntoView({ behavior: "smooth", block: "start" });
        },

        async save() {
            if (this.isLoading) {
                return;
            }
            if (this.primerPendiente) {
                this.alerta(`Falta ${this.primerPendiente.faltan.join(", ")}.`);
                this.irPaso(this.primerPendiente.numero);
                return;
            }
            if (!(await this.confirmar("¿Asignar la tarea?", this.faltaArchivo ? "El tipo elegido pide un archivo adjunto y no hay ninguno." : ""))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("guardar", {
                ...this.objForm,
                responsables: JSON.stringify(this.arrElegidos.map(({ documento, cargo, responde, actividad }) => ({ documento, cargo, responde, actividad }))),
            }, this.arrArchivos);
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: "Asignada", text: objData.msg, confirmButtonText: "Continuar", timer: 1500 });
            permitirSalida();
            window.location.href = urlBase + "buscar?asignada=" + objData.numero;
        },
    },
};

const App = Vue.createApp(app);
App.component("estado-formulario", EstadoFormulario);
App.mount("#myapp");
