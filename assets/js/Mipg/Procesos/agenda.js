/**
 * The agenda (mipg/procesos/agenda): calendar by month, week or day, the list
 * with filters, and the windows of an event, its form and the reminders. The
 * data comes from app/Http/Controllers/Mipg/Procesos/AgendaController.php, which
 * reads and saves it through Modules\Mipg\Agenda (see
 * docs/es/mipg/agenda.md).
 */
import { confirmarDescartar, huella, protegerSalida } from "../../utils/cambios_sin_guardar.js";

const urlBase = base_url + "/mipg/procesos/agenda";
const VISTAS = { mes: "Mes", semana: "Semana", dia: "Día", lista: "Lista" };
/** The view the user left last, in this browser. */
const CLAVE_VISTA = "agenda-vista";
const HORA = 60;
/** What a day of the month takes, in rem: its padding and number, and each entry (css/style.css, "Agenda"). */
const ALTO_ENCABEZADO = 1.8;
const ALTO_ENTRADA = 1.4;

const filtrosVacios = () => ({ text: "", status: "", type: "", priority: "", from: "", to: "" });
const enMinutos = (hora) => Number(hora.slice(0, 2)) * HORA + Number(hora.slice(3, 5));
const enHora = (minutos) => `${String(Math.floor(minutos / HORA)).padStart(2, "0")}:${String(minutos % HORA).padStart(2, "0")}`;
const normal = (texto) => String(texto ?? "").normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();

const app = {
    data() {
        return {
            urlBase,
            vistas: VISTAS,
            strVista: "mes",
            strFecha: "",
            objPeriodo: { title: "", days: [], first_hour: 6, last_hour: 22, from: "", to: "", today: "", previous: "", next: "" },
            /** Entries that fit in a day of the month. */
            intCupo: 1,
            objPanel: { counts: { pending: 0, overdue: 0 }, invitations: [], reminders: [] },
            objOpciones: { types: [], priorities: [], notices: [], frequencies: [], repeats: [], hours: [] },

            objBuscar: filtrosVacios(),
            arrFilas: [],
            intTotal: 0,
            intPagina: 1,
            intPaginas: 1,
            blnCargado: false,

            objEvento: null,
            blnAplazar: false,
            objAplazar: { date: "", start_time: "" },

            objForm: null,
            strGuardado: "",
            /** Kept from the event being edited: its type may be inactive and its notice, not one of the list. */
            objOriginal: null,
            strInvitar: "",
            arrFuncionarios: null,

            objRecordatorio: null,
            arrRecordatorios: [],
        };
    },
    computed: {
        hayFiltros() {
            return Object.values(this.objBuscar).some((valor) => valor !== "");
        },
        horas() {
            const horas = [];
            for (let hora = this.objPeriodo.first_hour; hora < this.objPeriodo.last_hour; hora++) {
                horas.push(`${hora % 12 || 12} ${hora < 12 ? "am" : "pm"}`);
            }
            return horas;
        },
        /** The month's days with the deadlines and events that fit, and how many are left out. */
        diasDelMes() {
            return this.objPeriodo.days.map((dia) => {
                const plazos = dia.deadlines.slice(0, this.intCupo);
                const eventos = dia.events.slice(0, this.intCupo - plazos.length);
                return { ...dia, plazos, eventos, ocultos: dia.deadlines.length + dia.events.length - plazos.length - eventos.length };
            });
        },
        tiposActivos() {
            return this.objOpciones.types.filter((tipo) => tipo.active || tipo.code === this.objOriginal?.type);
        },
        avisos() {
            const actual = this.objOriginal;
            return actual?.notice && !this.objOpciones.notices.some((aviso) => aviso.code === actual.notice)
                ? [...this.objOpciones.notices, { code: actual.notice, label: actual.notice_name }]
                : this.objOpciones.notices;
        },
        candidatos() {
            const buscado = normal(this.strInvitar.trim());
            const usados = new Set(this.objForm.guests.map((invitado) => invitado.document));
            return (this.arrFuncionarios ?? []).filter((funcionario) => !usados.has(funcionario.document) && normal(`${funcionario.document} ${funcionario.name} ${funcionario.position}`).includes(buscado)).slice(0, 20);
        },
        hayCambios() {
            return this.objForm !== null && huella(this.objForm) !== this.strGuardado;
        },
    },
    async mounted() {
        protegerSalida(() => this.hayCambios);
        new ResizeObserver(() => this.medir()).observe(this.$refs.pageType.parentElement);
        document.addEventListener("keydown", (evento) => evento.key === "Escape" && !Swal.isVisible() && this.cerrarVentana());
        const parametros = new URLSearchParams(window.location.search);
        const guardada = localStorage.getItem(CLAVE_VISTA);
        this.strFecha = parametros.get("fecha") ?? "";
        this.strVista = this.strFecha ? "dia" : (VISTAS[guardada] ? guardada : "mes");
        const opciones = await this.post("opciones");
        if (!opciones.status) {
            this.alerta(opciones.msg);
            return;
        }
        this.objOpciones = opciones;
        await this.recargar();
        if (parametros.get("evento")) {
            await this.abrir(Number(parametros.get("evento")));
        } else if (parametros.get("recordatorio")) {
            await this.abrirRecordatorios();
        } else if (parametros.get("nuevo")) {
            this.nuevoEvento();
        }
        window.history.replaceState(null, "", window.location.pathname);
    },
    updated() {
        this.medir();
    },
    methods: {
        /** The height of a day does not depend on its entries, so this settles at once. */
        medir() {
            const dia = this.$refs.mes?.querySelector(".agenda-mes__dia");
            if (dia) {
                const rem = parseFloat(getComputedStyle(document.documentElement).fontSize);
                this.intCupo = Math.max(1, Math.floor((dia.clientHeight / rem - ALTO_ENCABEZADO) / ALTO_ENTRADA));
            }
        },

        async post(metodo, datos = {}) {
            const formData = new FormData();
            Object.entries(datos).forEach(([clave, valor]) => formData.append(clave, valor));
            try {
                const response = await fetch(`${urlBase}/${metodo}`, { method: "POST", body: formData });
                return await response.json();
            } catch {
                return { status: false, msg: "No se pudo comunicar con el servidor." };
            }
        },

        alerta(texto) {
            Swal.fire({ icon: "error", title: "Error!", text: texto, confirmButtonText: "Continuar" });
        },

        /** Posts a change, tells how it went and shows it; true when it was made. */
        async cambiar(metodo, datos) {
            if (this.blnEnviando) {
                return false;
            }
            this.blnEnviando = true;
            const objData = await this.post(metodo, datos);
            this.blnEnviando = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return false;
            }
            Swal.fire({ icon: "success", title: "Listo", text: objData.msg, confirmButtonText: "Continuar", timer: 1600 });
            await this.recargar();
            return true;
        },

        async confirmar(titulo, texto = "") {
            const respuesta = await Swal.fire({ icon: "warning", title: titulo, text: texto, showCancelButton: true, confirmButtonText: "Sí", cancelButtonText: "No, cancelar" });
            return respuesta.isConfirmed;
        },

        /** "este", "siguientes" or "" when the user gives up. */
        async preguntarAlcance(titulo) {
            const respuesta = await Swal.fire({ icon: "question", title: titulo, text: "El evento se repite.", showCancelButton: true, showDenyButton: true, confirmButtonText: "Solo este", denyButtonText: "Este y los siguientes", cancelButtonText: "Cancelar" });
            return respuesta.isConfirmed ? "este" : (respuesta.isDenied ? "siguientes" : "");
        },

        cerrarVentana() {
            if (this.objForm) {
                this.cerrarFormulario();
            } else if (this.objRecordatorio) {
                this.cerrarRecordatorios();
            } else {
                this.cerrarEvento();
            }
        },

        // Calendario y lista

        recargar() {
            return this.strVista === "lista" ? this.getListado(this.intPagina) : this.getPeriodo();
        },

        async getPeriodo() {
            const intento = (this.intPeticion = (this.intPeticion ?? 0) + 1);
            const objData = await this.post("periodo", { view: this.strVista, date: this.strFecha });
            if (intento !== this.intPeticion) {
                return; // The user already went to another period.
            }
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.objPeriodo = objData;
            this.objPanel = objData;
            this.strFecha = objData.date;
        },

        async getListado(pagina) {
            clearTimeout(this.intPausa);
            const intento = (this.intPeticion = (this.intPeticion ?? 0) + 1);
            const objData = await this.post("listado", { ...this.objBuscar, page: pagina });
            if (intento !== this.intPeticion) {
                return;
            }
            this.blnCargado = true;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            if (pagina > objData.pages) {
                await this.getListado(objData.pages);
                return;
            }
            this.arrFilas = objData.rows;
            this.intTotal = objData.total;
            this.intPagina = pagina;
            this.intPaginas = objData.pages;
            this.objPanel = objData;
        },

        buscarConPausa() {
            clearTimeout(this.intPausa);
            this.intPausa = setTimeout(() => this.getListado(1), 400);
        },

        limpiarFiltros() {
            this.objBuscar = filtrosVacios();
            this.getListado(1);
        },

        cambiarVista(vista) {
            this.strVista = vista;
            localStorage.setItem(CLAVE_VISTA, vista);
            return this.recargar();
        },

        irA(fecha) {
            this.strFecha = fecha;
            return this.getPeriodo();
        },

        verDia(fecha) {
            this.strFecha = fecha;
            return this.cambiarVista("dia");
        },

        verVencidos() {
            this.objBuscar = { ...filtrosVacios(), status: "vencido" };
            this.intPagina = 1;
            return this.cambiarVista("lista");
        },

        claseEvento(evento) {
            return { "agenda-evento--cumplido": evento.status === "cumplido", "agenda-evento--vencido": evento.status === "vencido", "agenda-evento--invitacion": evento.answer === "pendiente" };
        },

        titulo(plazo) {
            return `${plazo.external ? "Vence radicado" : "Vence tarea"}: ${plazo.title || "sin descripción"}`;
        },

        urlTarea(plazo) {
            return `${base_url}/mipg/procesos/tareas/buscar?tarea=${plazo.code}`;
        },

        // Evento

        async abrir(id) {
            const objData = await this.post("evento", { id });
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.blnAplazar = false;
            this.objEvento = objData.event;
        },

        cerrarEvento() {
            this.objEvento = null;
        },

        async cumplir(cumplido) {
            if (await this.cambiar("cumplir", { id: this.objEvento.id, done: cumplido ? 1 : 0 })) {
                this.cerrarEvento();
            }
        },

        iniciarAplazar() {
            this.objAplazar = { date: this.objEvento.date, start_time: this.objEvento.start };
            this.blnAplazar = true;
        },

        async aplazar() {
            if (await this.cambiar("aplazar", { id: this.objEvento.id, ...this.objAplazar })) {
                this.cerrarEvento();
            }
        },

        async eliminar() {
            const evento = this.objEvento;
            const alcance = evento.repeats ? await this.preguntarAlcance("¿Qué quiere eliminar?") : ((await this.confirmar("¿Eliminar el evento?", evento.guests.length ? "También saldrá de la agenda de los invitados." : "")) ? "este" : "");
            if (alcance && (await this.cambiar("eliminar", { id: evento.id, scope: alcance }))) {
                this.cerrarEvento();
            }
        },

        async responder(evento, acepta) {
            const alcance = evento.repeats ? await this.preguntarAlcance(acepta ? "¿Qué quiere aceptar?" : "¿Qué quiere rechazar?") : "este";
            if (alcance && (await this.cambiar("invitacion", { id: evento.id, accepts: acepta ? 1 : 0, scope: alcance }))) {
                this.cerrarEvento();
            }
        },

        // Formulario

        abrirFormulario(form, original = null) {
            this.objOriginal = original;
            this.objForm = form;
            this.strGuardado = huella(form);
            this.strInvitar = "";
            this.$nextTick(() => this.$refs.descripcion?.focus());
        },

        nuevoEvento(fecha = "", inicio = 8 * HORA) {
            this.abrirFormulario({
                id: "", description: "", date: fecha || this.strFecha || this.objPeriodo.today, start_time: enHora(inicio), end_time: enHora(Math.min(inicio + HORA, 24 * HORA - 1)),
                type: "", priority: "", place: "", link: "", notice: "15", notice_every: "", repeat: "", repeat_until: "", guests: [],
            });
        },

        /** The half hour of the column the user pointed at. */
        nuevoEnHora(evento, fecha) {
            const { first_hour: primera, last_hour: ultima } = this.objPeriodo;
            const minutos = primera * HORA + (evento.offsetY / evento.currentTarget.clientHeight) * (ultima - primera) * HORA;
            this.nuevoEvento(fecha, Math.min(Math.floor(minutos / 30) * 30, 23 * HORA + 30));
        },

        editar() {
            const evento = this.objEvento;
            this.cerrarEvento();
            this.abrirFormulario({
                id: evento.id, description: evento.description, date: evento.date, start_time: evento.start, end_time: evento.end,
                type: evento.type, priority: evento.priority, place: evento.place, link: evento.link, notice: evento.notice,
                notice_every: this.objOpciones.frequencies.includes(evento.notice_every) ? evento.notice_every : "",
                repeat: "", repeat_until: "", guests: evento.guests.map(({ document, name }) => ({ document, name })),
            }, evento);
        },

        async cerrarFormulario() {
            if (await confirmarDescartar(this.hayCambios)) {
                this.objForm = null;
            }
        },

        /** Moves the end an hour after the start when it was left behind. */
        ajustarFinal() {
            const { start_time: inicio, end_time: final } = this.objForm;
            if (inicio && (!final || final <= inicio)) {
                this.objForm.end_time = enHora(Math.min(enMinutos(inicio) + HORA, 24 * HORA - 1));
            }
        },

        async getFuncionarios() {
            if (this.arrFuncionarios !== null) {
                return;
            }
            this.arrFuncionarios = [];
            const objData = await this.post("funcionarios");
            if (!objData.status) {
                this.arrFuncionarios = null;
                this.alerta(objData.msg);
                return;
            }
            this.arrFuncionarios = objData.data;
        },

        invitar({ document, name }) {
            this.objForm.guests.push({ document, name });
            this.strInvitar = "";
        },

        async guardar() {
            const form = this.objForm;
            const faltan = [
                form.description.trim() === "" && "la descripción", !form.date && "la fecha", !form.start_time && "la hora de inicio", !form.end_time && "la hora final",
                form.type === "" && "el tipo", form.priority === "" && "la prioridad", form.repeat && !form.repeat_until && "hasta cuándo se repite",
            ].filter(Boolean);
            if (faltan.length) {
                this.alerta(`Falta ${faltan.join(", ")}.`);
                return;
            }
            const alcance = this.objOriginal?.repeats ? await this.preguntarAlcance("¿Qué quiere modificar?") : "este";
            if (alcance && (await this.cambiar("guardar", { ...form, guests: JSON.stringify(form.guests.map((invitado) => invitado.document)), scope: alcance }))) {
                this.objForm = null;
            }
        },

        // Recordatorios

        recordatorioVacio() {
            const fecha = this.strFecha || this.objPeriodo.today;
            return { id: "", description: "", event_date: fecha, remind_from_date: fecha, remind_from_hour: 8, frequency: "01:00" };
        },

        async getRecordatorios() {
            const objData = await this.post("recordatorios");
            if (objData.status) {
                this.arrRecordatorios = objData.data;
            } else {
                this.alerta(objData.msg);
            }
        },

        async abrirRecordatorios() {
            await this.getRecordatorios();
            this.objRecordatorio = this.recordatorioVacio();
        },

        cerrarRecordatorios() {
            this.objRecordatorio = null;
        },

        async guardarRecordatorio() {
            const { id, description, event_date, remind_from_date, remind_from_hour, frequency } = this.objRecordatorio;
            if (await this.cambiar("recordatorio/guardar", { id, description, event_date, remind_from_date, remind_from_hour, frequency })) {
                this.objRecordatorio = this.recordatorioVacio();
                await this.getRecordatorios();
            }
        },

        async cumplirRecordatorio(recordatorio) {
            if (await this.cambiar("recordatorio/cumplir", { id: recordatorio.id, done: recordatorio.active ? 1 : 0 })) {
                await this.getRecordatorios();
            }
        },

        async eliminarRecordatorio(recordatorio) {
            if ((await this.confirmar("¿Eliminar el recordatorio?", recordatorio.description)) && (await this.cambiar("recordatorio/eliminar", { id: recordatorio.id }))) {
                if (this.objRecordatorio?.id === recordatorio.id) {
                    this.objRecordatorio = this.recordatorioVacio();
                }
                await this.getRecordatorios();
            }
        },
    },
};

Vue.createApp(app).mount("#myapp");
