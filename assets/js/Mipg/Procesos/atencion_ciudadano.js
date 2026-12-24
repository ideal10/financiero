/**
 * Herramientas MIPG > Procesos > Atención al Ciudadano: crear (tipo_pagina
 * 1), ver (2), which also edits a filing nobody has seen yet and annuls it,
 * and buscar (3). The data comes from
 * app/Http/Controllers/Mipg/Procesos/AtencionCiudadanoController.php, which
 * reads and saves it through Modules\Mipg\AtencionCiudadano (see
 * docs/es/mipg/atencion-ciudadano.md).
 */
import { EstadoFormulario, huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
import { CampoOpciones } from "../../utils/campo_opciones.js";
const urlBase = base_url + "/mipg/procesos/atencion-ciudadano/";

/** Y-m-d of a date in the browser's local time (toISOString() would shift it to UTC). */
const fechaLocal = (fecha) => [fecha.getFullYear(), String(fecha.getMonth() + 1).padStart(2, "0"), String(fecha.getDate()).padStart(2, "0")].join("-");
const hoy = new Date();

const formularioVacio = () => ({
    tipo: "", descripcion: "", escrita: false, telefonica: false, correo: false, folios: "", recepcion: "O",
    documento: "", nombre: "", direccion: "", email: "", telefono: "", celular: "", original: "",
});

const app = {
    data() {
        return {
            isLoading: false,
            intTipoPagina: 0,
            strGuardado: "",

            // Crear y ver
            objForm: formularioVacio(),
            arrTipos: [],
            objRecepciones: {},
            arrFuncionarios: [],
            respuestas: { escrita: "Escrita", telefonica: "Telefónica", correo: "Correo electrónico" },
            blnSinDocumento: false,
            /** The saved filing has no reception medium, so the form still offers it. */
            blnSinRecepcion: false,
            arrResponsables: [],
            /** Saved attachments, and the files chosen but not saved yet. */
            arrArchivos: [],
            arrNuevos: [],
            arrQuitados: [],
            /** The search window: terceros or funcionarios. */
            blnModal: false,
            strLista: "terceros",
            strBuscar: "",
            blnBuscando: false,
            arrTerceros: [],

            // Buscar: as the legacy screen, the current month.
            objBuscar: {
                numero: "", tercero: "", tipo: "", dependencia: "", proceso: "",
                fecha_inicial: fechaLocal(new Date(hoy.getFullYear(), hoy.getMonth(), 1)),
                fecha_final: fechaLocal(new Date(hoy.getFullYear(), hoy.getMonth() + 1, 0)),
            },
            arrDependencias: [],
            objProcesos: {},
            strPorPagina: "25",
            isBuscado: false,
            arrData: [],
            intTotal: 0,
            intPagina: 1,
            intPaginas: 1,

            // Ver
            isEditable: false,
            objRadicacion: null,
            objVecinos: { previous: null, next: null },
            strNumero: "",
            strError: "",
        };
    },
    computed: {
        pideRespuesta() {
            return this.objForm.escrita || this.objForm.telefonica || this.objForm.correo;
        },
        opcionesTipo() {
            return this.arrTipos.map((tipo) => ({ codigo: String(tipo.code), valor: `${tipo.name} (${tipo.term})` }));
        },
        filtroTipos() {
            return [{ codigo: "", valor: "Todos" }, ...this.arrTipos.map((tipo) => ({ codigo: String(tipo.code), valor: tipo.name }))];
        },
        filtroDependencias() {
            return [{ codigo: "", valor: "Todas" }, ...this.arrDependencias.map((dependencia) => ({ codigo: String(dependencia.code), valor: dependencia.name }))];
        },
        tipoElegido() {
            return this.arrTipos.find((tipo) => String(tipo.code) === this.objForm.tipo) ?? null;
        },
        faltaArchivo() {
            return Boolean(this.tipoElegido?.needs_file) && !this.arrArchivos.length && !this.arrNuevos.length;
        },
        /** What the guide shows: each step with what it still needs. The server checks it all again. */
        pasos() {
            const form = this.objForm;
            const responde = this.arrResponsables.find((responsable) => responsable.tipo === "E");
            const lista = (condiciones) => Object.entries(condiciones).filter(([, falta]) => falta).map(([nombre]) => nombre);
            const archivos = this.arrArchivos.length + this.arrNuevos.length;
            return [
                {
                    numero: 1,
                    titulo: "Documento",
                    faltan: lista({ "el tipo": form.tipo === "", "los folios": form.folios.trim() === "", "la descripción": form.descripcion.trim() === "" }),
                    resumen: this.tipoElegido?.name ?? "",
                },
                {
                    numero: 2,
                    titulo: "Tercero",
                    faltan: lista({ "elegir el tercero": !this.blnSinDocumento && form.documento === "", "el nombre": this.blnSinDocumento && form.nombre.trim() === "" }),
                    resumen: form.nombre,
                },
                {
                    numero: 3,
                    titulo: "Respuesta y responsables",
                    faltan: lista({ "un responsable": !this.arrResponsables.length, "quién responde": this.arrResponsables.length > 0 && this.pideRespuesta && !responde }),
                    resumen: responde ? `Responde ${responde.nombre}` : "Solo lectura",
                },
                {
                    numero: 4,
                    titulo: "Archivos adjuntos",
                    faltan: [],
                    /** It may be saved without the file, as in the legacy screen. */
                    aviso: this.faltaArchivo,
                    resumen: archivos ? `${archivos} ${archivos === 1 ? "archivo" : "archivos"}` : (this.faltaArchivo ? "El tipo pide un archivo; puede guardar sin él" : "Opcional"),
                },
            ].map((paso) => ({ aviso: false, ...paso, hecho: !paso.faltan.length && !paso.aviso }));
        },
        primerPendiente() {
            return this.pasos.find((paso) => paso.faltan.length) ?? null;
        },
        /** The employees not chosen yet whose name, document or position has the text. */
        funcionariosFiltrados() {
            const normal = (texto) => String(texto ?? "").normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();
            const buscado = normal(this.strBuscar.trim());
            return this.arrFuncionarios.filter((funcionario) => !this.arrResponsables.some((responsable) => responsable.documento === funcionario.document)
                && normal(`${funcionario.document} ${funcionario.name} ${funcionario.position_name}`).includes(buscado));
        },
        huellaFormulario() {
            return huella([this.objForm, this.arrResponsables.map((responsable) => [responsable.documento, responsable.cargo, responsable.tipo]), this.arrQuitados, this.arrNuevos.length]);
        },
        hayCambios() {
            const editando = this.intTipoPagina === 1 || (this.intTipoPagina === 2 && this.isEditable);
            return editando && this.strGuardado !== "" && this.huellaFormulario !== this.strGuardado;
        },
        botonesPagina() {
            const inicio = Math.max(1, Math.min(this.intPagina - 2, this.intPaginas - 4));
            const fin = Math.min(this.intPaginas, inicio + 4);
            const botones = [];
            for (let pagina = inicio; pagina <= fin; pagina++) {
                botones.push(pagina);
            }
            return botones;
        },
    },
    mounted() {
        this.intTipoPagina = Number(this.$refs.pageType.value);
        protegerSalida(() => this.hayCambios);
        if (this.intTipoPagina === 1) {
            this.getDatosIniciales();
        } else if (this.intTipoPagina === 2) {
            this.isEditable = this.$refs.isEditable.value === "1";
            this.getDatos(this.$refs.intConsecutivo.value);
        } else if (this.intTipoPagina === 3) {
            this.getFiltros();
            this.getBusqueda(1);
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

        alerta(texto, icono = "error") {
            Swal.fire({ icon: icono, title: icono === "error" ? "Error!" : "Atención!", text: texto, confirmButtonText: "Continuar" });
        },

        /** Y-m-d → d/m/Y. */
        fechaCorta(fecha) {
            const partes = String(fecha ?? "").split("-");
            return partes.length === 3 ? `${partes[2]}/${partes[1]}/${partes[0]}` : fecha;
        },

        enviarFormulario(metodo, datos) {
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = urlBase + metodo;
            Object.entries(datos).forEach(([clave, valor]) => {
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

        async confirmar(titulo, texto = "") {
            const result = await Swal.fire({ icon: "warning", title: titulo, text: texto, showCancelButton: true, confirmButtonText: "Sí", cancelButtonText: "No, cancelar" });
            return result.isConfirmed;
        },

        // Crear y ver

        cargarOpciones(objData) {
            this.arrTipos = objData.tipos;
            this.objRecepciones = objData.recepciones;
            this.arrFuncionarios = objData.funcionarios;
        },

        async getDatosIniciales() {
            this.isLoading = true;
            const objData = await this.post("datos-iniciales");
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.cargarOpciones(objData);
            this.strGuardado = this.huellaFormulario;
        },

        irPaso(numero) {
            this.$refs["paso" + numero]?.scrollIntoView({ behavior: "smooth", block: "start" });
        },

        limpiarTercero() {
            Object.assign(this.objForm, { documento: "", nombre: "", direccion: "", email: "", telefono: "", celular: "" });
        },

        cambiarIdentificacion(sinDocumento) {
            if (this.blnSinDocumento !== sinDocumento) {
                this.blnSinDocumento = sinDocumento;
                this.limpiarTercero();
            }
        },

        abrirLista(lista) {
            this.strLista = lista;
            this.strBuscar = "";
            this.blnModal = true;
            if (lista === "terceros") {
                this.getTerceros();
            }
            this.$nextTick(() => this.$refs.buscarModal.focus());
        },

        /** The employees are filtered here; the third parties, in the server. */
        buscarConPausa() {
            if (this.strLista !== "terceros") {
                return;
            }
            clearTimeout(this.intPausa);
            this.intPausa = setTimeout(() => this.getTerceros(), 300);
        },

        async getTerceros() {
            const buscar = this.strBuscar;
            this.blnBuscando = true;
            const objData = await this.post("terceros", { buscar });
            if (buscar !== this.strBuscar) {
                return; // A newer search is on its way.
            }
            this.blnBuscando = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrTerceros = objData.data;
        },

        /** Opens Terceros > Crear in another tab; on coming back, the list shows the new one. */
        crearTercero() {
            window.open(base_url + "/parametrizacion/tesoreria/terceros/crear", "_blank", "noopener");
            window.removeEventListener("focus", this.actualizarTerceros);
            window.addEventListener("focus", this.actualizarTerceros);
        },

        /** Stops once the window is closed or shows the employees. */
        actualizarTerceros() {
            if (this.blnModal && this.strLista === "terceros") {
                this.getTerceros();
            } else {
                window.removeEventListener("focus", this.actualizarTerceros);
            }
        },

        async elegirTercero(tercero) {
            this.blnModal = false;
            const objData = await this.post("tercero", { documento: tercero.document });
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            const datos = objData.tercero;
            Object.assign(this.objForm, { documento: datos.document, nombre: datos.name, direccion: datos.address, email: datos.email, telefono: datos.phone, celular: datos.mobile });
        },

        /** As the legacy screen: the first one answers when an answer is asked for, the rest only read. */
        agregarResponsable(funcionario) {
            this.arrResponsables.push({
                documento: funcionario.document,
                nombre: funcionario.name,
                cargo: funcionario.position,
                cargo_nombre: funcionario.position_name,
                activo: funcionario.user_active,
                tipo: this.pideRespuesta && !this.arrResponsables.some((responsable) => responsable.tipo === "E") ? "E" : "LN",
            });
            this.blnModal = false;
        },

        /** Only one responsible answers: choosing another leaves the rest as readers. */
        responde(index) {
            this.arrResponsables.forEach((responsable, i) => (responsable.tipo = i === index ? "E" : "LN"));
        },

        /** With no answer asked for, everybody only reads; when one is, the first responsible answers. */
        ajustarResponsables() {
            if (!this.pideRespuesta) {
                this.arrResponsables.forEach((responsable) => (responsable.tipo = "LN"));
            } else if (this.arrResponsables.length && !this.arrResponsables.some((responsable) => responsable.tipo === "E")) {
                this.arrResponsables[0].tipo = "E";
            }
        },

        cambiarRespuesta(campo) {
            const pedia = this.pideRespuesta;
            this.objForm[campo] = !this.objForm[campo];
            if (pedia !== this.pideRespuesta) {
                this.ajustarResponsables();
            }
        },

        noPideRespuesta() {
            Object.assign(this.objForm, { escrita: false, telefonica: false, correo: false });
            this.ajustarResponsables();
        },

        cambiarOriginal(responsable) {
            this.objForm.original = this.objForm.original === responsable.documento ? "" : responsable.documento;
        },

        quitarResponsable(index) {
            const [responsable] = this.arrResponsables.splice(index, 1);
            if (this.objForm.original === responsable.documento) {
                this.objForm.original = "";
            }
        },

        elegirArchivos(evento) {
            this.agregarArchivos(evento.target.files);
            evento.target.value = "";
        },

        agregarArchivos(archivos) {
            this.arrNuevos.push(...archivos);
        },

        quitarArchivo(index) {
            const [archivo] = this.arrArchivos.splice(index, 1);
            this.arrQuitados.push(archivo.id);
        },

        async save() {
            const isEdicion = this.intTipoPagina === 2;
            if (this.isLoading || (isEdicion && (!this.objRadicacion || !this.isEditable))) {
                return;
            }
            if (this.primerPendiente) {
                this.irPaso(this.primerPendiente.numero);
                this.alerta(`Paso ${this.primerPendiente.numero}: falta ${this.primerPendiente.faltan.join(", ")}.`);
                return;
            }
            if (!(await this.confirmar(isEdicion ? "¿Está seguro de modificar la radicación?" : "¿Está seguro de guardar la radicación?", this.faltaArchivo ? "El tipo elegido pide un archivo adjunto y no hay ninguno." : ""))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("guardar", {
                ...this.objForm,
                escrita: this.objForm.escrita ? 1 : 0,
                telefonica: this.objForm.telefonica ? 1 : 0,
                correo: this.objForm.correo ? 1 : 0,
                responsables: JSON.stringify(this.arrResponsables.map(({ documento, cargo, tipo }) => ({ documento, cargo, tipo }))),
                archivos_quitados: JSON.stringify(this.arrQuitados),
                numero: isEdicion ? this.objRadicacion.number : 0,
            }, this.arrNuevos);
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: "Guardado", text: objData.msg, confirmButtonText: "Continuar", timer: 1500 });
            permitirSalida();
            window.location.href = urlBase + "ver/" + objData.consecutivo;
        },

        // Buscar

        async getFiltros() {
            const objData = await this.post("filtros");
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrTipos = objData.tipos;
            this.arrDependencias = objData.dependencias;
            this.objProcesos = objData.procesos;
        },

        fechasValidas() {
            const { fecha_inicial: inicial, fecha_final: final } = this.objBuscar;
            if ((inicial === "") !== (final === "")) {
                this.alerta("Seleccione las dos fechas o ninguna.");
                return false;
            }
            if (inicial > final) {
                this.alerta("La fecha inicial no puede ser mayor a la fecha final.");
                return false;
            }
            return true;
        },

        elegirProceso(codigo) {
            this.objBuscar.proceso = codigo;
            this.getBusqueda(1);
        },

        async getBusqueda(pagina) {
            if (this.isLoading || !this.fechasValidas()) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("busqueda", { ...this.objBuscar, pagina, por_pagina: this.strPorPagina });
            this.isLoading = false;
            this.isBuscado = true;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrData = objData.data;
            this.intTotal = objData.total;
            this.intPagina = pagina;
            this.intPaginas = objData.paginas;
        },

        excel() {
            if (this.fechasValidas()) {
                this.enviarFormulario("excel", { ...this.objBuscar });
            }
        },

        pdfListado() {
            if (this.fechasValidas()) {
                this.enviarFormulario("pdf-listado", { ...this.objBuscar });
            }
        },

        ver(numero) {
            window.location.href = urlBase + "ver/" + numero;
        },

        // Ver

        async getDatos(numero) {
            this.isLoading = true;
            const objData = await this.post("datos", { numero });
            this.isLoading = false;
            this.objVecinos = objData.vecinos ?? { previous: null, next: null };
            if (!objData.status) {
                this.strError = objData.msg;
                return;
            }
            const radicacion = objData.radicacion;
            this.strNumero = String(radicacion.number);
            this.isEditable = this.isEditable && objData.puede_cambiar;
            if (this.isEditable) {
                this.cargarOpciones(objData);
                this.objForm = {
                    tipo: String(radicacion.type),
                    descripcion: radicacion.description,
                    escrita: radicacion.answer_written,
                    telefonica: radicacion.answer_phone,
                    correo: radicacion.answer_email,
                    folios: radicacion.folios,
                    recepcion: radicacion.reception,
                    documento: radicacion.document,
                    nombre: radicacion.name,
                    direccion: radicacion.address,
                    email: radicacion.email,
                    telefono: radicacion.phone,
                    celular: radicacion.mobile,
                    original: radicacion.original,
                };
                this.blnSinDocumento = radicacion.document === "";
                this.blnSinRecepcion = radicacion.reception === "N";
                this.arrResponsables = radicacion.responsibles.map((responsable) => ({
                    documento: responsable.document,
                    nombre: responsable.name,
                    cargo: responsable.position,
                    cargo_nombre: responsable.position_name,
                    activo: responsable.user_active,
                    tipo: responsable.status === "LN" || responsable.status === "LS" ? "LN" : "E",
                }));
                this.arrArchivos = [...radicacion.files];
                this.strGuardado = this.huellaFormulario;
            }
            this.objRadicacion = radicacion;
        },

        /** A full load, so the toolbar shows only the actions that filing takes. */
        irA(numero) {
            const destino = String(numero ?? "").trim();
            if (!/^\d+$/.test(destino) || destino === String(this.objRadicacion.number)) {
                this.strNumero = String(this.objRadicacion.number);
                return;
            }
            window.location.href = urlBase + "ver/" + encodeURIComponent(destino);
        },

        async anular() {
            if (this.isLoading || !this.objRadicacion || !(await this.confirmar(`¿Anular la radicación ${this.objRadicacion.number}?`, this.hayCambios ? "Los cambios sin guardar se perderán." : ""))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("anular", { numero: this.objRadicacion.number });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: "Anulada", text: objData.msg, confirmButtonText: "Continuar", timer: 1500 });
            permitirSalida();
            window.location.reload();
        },

        /** The saved filing: pdf, constancia or sello. */
        async imprimir(documento) {
            if (!this.objRadicacion) {
                return;
            }
            if (this.hayCambios && !(await this.confirmar("Hay cambios sin guardar", "Se imprime la radicación como está guardada."))) {
                return;
            }
            this.enviarFormulario(documento, { numero: this.objRadicacion.number });
        },
    },
};

const App = Vue.createApp(app);
App.component("estado-formulario", EstadoFormulario);
App.component("campo-opciones", CampoOpciones);
App.mount("#myapp");
