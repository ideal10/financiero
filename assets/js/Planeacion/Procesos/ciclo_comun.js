/**
 * Lo que comparten las pantallas de Ciclo de proyecto y Modificaciones al
 * proyecto: las peticiones, la ventana de búsqueda, guardar, anular y pasar de un
 * documento a otro. Va con el mixin formularioPlaneacion.
 */
import Button from "../../Components/button.js";
import { confirmarDescartar, permitirSalida } from "../../utils/cambios_sin_guardar.js";
import { dmy, formatNumber } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { formularioPlaneacion } from "./formulario_comun.js";

const CLASES = { S: "badge-warning", P: "badge-warning", I: "badge-success", F: "badge-success", C: "badge-warning", V: "badge-danger", A: "badge-success", CE: "badge-success", N: "badge-danger" };

export const claseEstado = (estado) => CLASES[estado] ?? "badge-warning";

export const dinero = (valor) => (Number(valor) < 0 ? "-$" : "$") + formatNumber(Math.abs(Number(valor || 0)));

/**
 * @param {string} urlBase  termina en "/"
 */
export const cicloComun = (urlBase) => ({
    mixins: [formularioPlaneacion],
    components: { "app-button": Button },
    data() {
        return {
            isLoading: false,
            isEditable: false,
            strError: "",
            intConsecutivo: 0,
            strEstado: "S",
            arrConsecutivos: [],
            /** campo => mensaje del servidor. */
            errores: {},

            strModal: "",
            strBuscarModal: "",
            arrModal: [],
            intTotalModal: 0,
            intPaginaModal: 1,
            intPaginasModal: 1,
        };
    },
    computed: {
        idAnterior() {
            return this.hayAnterior ? this.arrConsecutivos[this.intLugar - 1].id : 0;
        },
        idSiguiente() {
            return this.haySiguiente ? this.arrConsecutivos[this.intLugar + 1].id : 0;
        },
    },
    mounted() {
        const editable = this.$refs.editable;
        this.isEditable = editable === undefined || editable.value === "1";
    },
    methods: {
        claseEstado,
        dinero,
        dmy,

        async post(metodo, datos = {}) {
            const formData = new FormData();
            Object.entries(datos).forEach(([nombre, valor]) => formData.append(nombre, valor));
            this.isLoading = true;
            try {
                const response = await fetch(urlBase + metodo, { method: "POST", body: formData });
                return await response.json();
            } catch (error) {
                return { status: false, msg: "No se pudo comunicar con el servidor." };
            } finally {
                this.isLoading = false;
            }
        },

        async buscarModal(metodo, pagina, datos = {}) {
            const objData = await this.post(metodo, { texto: this.strBuscarModal.trim(), pagina, ...datos });
            if (!objData.status) {
                Swal.fire("Error", objData.msg, "error");
                return;
            }
            this.arrModal = objData.data;
            this.intTotalModal = objData.total;
            this.intPaginaModal = pagina;
            this.intPaginasModal = objData.paginas;
        },

        abrirModal(modal) {
            this.strModal = modal;
            this.strBuscarModal = "";
            this.arrModal = [];
            this.intTotalModal = 0;
            this.intPaginasModal = 1;
            this.$nextTick(() => this.$refs.buscarModal?.focus());
        },

        /** Guarda si el usuario lo confirma. Un error deja lo escrito como estaba. */
        async guardarDocumento(titulo, datos, cambiaEstado = false) {
            if (this.isLoading || !this.estaCompleto()) {
                return;
            }
            const respuesta = await Swal.fire({ icon: "warning", title: titulo, text: this.pendiente ?? "", showCancelButton: true, confirmButtonText: "Sí, guardar", cancelButtonText: "No, cancelar" });
            if (!respuesta.isConfirmed) {
                return;
            }
            this.errores = {};
            const objData = await this.post("guardar", { data: JSON.stringify(datos) });
            if (!objData.status) {
                this.errores = objData.errores ?? (objData.campo ? { [objData.campo]: objData.msg } : {});
                Swal.fire("No se pudo guardar", objData.msg, "error");
                return;
            }
            await this.mostrarGuardado(objData, cambiaEstado);
        },

        /**
         * Un cambio se lee de nuevo sin recargar la página (releer(), de cada
         * pantalla). Un documento nuevo se abre en Ver, y uno que cambió de
         * estado también: el servidor le pone otros botones.
         */
        async mostrarGuardado(objData, cambiaEstado = false) {
            if (this.$refs.pageType.value === "2" && !cambiaEstado) {
                this.marcarGuardado();
                await this.releer();
                Swal.fire("Guardado", objData.msg, "success");
                return;
            }
            permitirSalida();
            await Swal.fire("Guardado", objData.msg, "success");
            this.view(objData.id);
        },

        async anularDocumento(titulo, texto, datos, id) {
            const respuesta = await Swal.fire({ icon: "warning", title: titulo, text: this.hayCambios ? `${texto} Los cambios sin guardar se perderán.` : texto, showCancelButton: true, confirmButtonText: "Sí, anular", cancelButtonText: "No, cancelar" });
            if (!respuesta.isConfirmed) {
                return;
            }
            const objData = await this.post("anular", datos);
            if (!objData.status) {
                Swal.fire("No se pudo anular", objData.msg, "error");
                return;
            }
            permitirSalida();
            await Swal.fire("Anulado", objData.msg, "success");
            this.view(id);
        },

        async irA(id) {
            if (id && (await confirmarDescartar(this.hayCambios))) {
                permitirSalida();
                this.view(id);
            }
        },

        view(id) {
            window.location.href = urlBase + "ver/" + id;
        },
    },
});
