/**
 * Presupuesto > Modificación a la programación presupuestal > Ver: muestra
 * la modificación de un acto con sus rubros, deja cambiarlos si el acto
 * está activo y se tiene permiso, e imprime el certificado en PDF y Excel.
 * Los datos vienen de
 * app/Http/Controllers/Presupuesto/Procesos/ModificacionPresupuestal/ModificacionPresupuestalController.php
 * (ver docs/es/presupuesto/modificacion-presupuestal.md).
 */
import { EstadoFormulario, huella, protegerSalida } from "../../../utils/cambios_sin_guardar.js";
import { alerta, formatNumber, JUSTIFICACION, modificacionMixin, post, urlBase } from "./modificacion_presupuestal_comun.js";

const app = {
    components: { EstadoFormulario },
    mixins: [modificacionMixin],
    data() {
        return { huellaInicial: "", blnCargado: false, blnPuedeReabrir: false, blnReabriendo: false };
    },
    computed: {
        hayCambios() {
            return this.blnPuedeEditar && (this.strRevisionPlaneacion !== "" || huella([this.arrLineas.map((l) => [this.llave(l), l.valor_formato]), this.blnFinalizar, this.intActoPlaneacion]) !== this.huellaInicial);
        },
        objEstado() {
            return this.objActo ? (this.estados[this.objActo.estado] ?? { nombre: this.objActo.estado, clase: "badge-warning" }) : null;
        },
        lineasPlaneacion() {
            return this.arrLineas.filter((l) => l.origen === "planeacion").length;
        },
    },
    async mounted() {
        this.strTipo = String(this.$refs.tipo.value);
        this.intActo = Number(this.$refs.acto.value);
        protegerSalida(() => this.hayCambios);
        await this.cargarDatos();
        await this.recargar();
    },
    methods: {
        async recargar() {
            const respuesta = await this.cargarDetalle();
            if (!respuesta) {
                return;
            }
            this.blnPuedeEditar = respuesta.puede_editar;
            this.blnPuedeReabrir = Boolean(respuesta.puede_reabrir);
            this.blnFinalizar = false;
            this.reiniciarNueva();
            this.blnCargado = true;
            this.huellaInicial = huella([respuesta.lineas.map((l) => [this.llave(l), formatNumber(l.valor)]), false, respuesta.acto_planeacion]);
        },

        async save() {
            if (!this.blnPuedeEditar) {
                alerta(this.objActo && this.objActo.estado !== "S"
                    ? "El acto administrativo está " + this.objEstado.nombre.toLowerCase() + ": la modificación solo se puede consultar."
                    : "No tiene permiso para modificar la modificación.", "info");
                return;
            }
            if (!this.hayCambios) {
                alerta("No hay cambios para guardar.", "info");
                return;
            }
            if (await this.guardar("¿Guardar los cambios?")) {
                this.recargar();
            }
        },

        /**
         * Quita el finalizado del acto (vuelve a Activo, y también su acto de
         * Planeación si está finalizado) con el motivo que
         * escriba el usuario, que queda en la auditoría.
         */
        async quitarFinalizado() {
            if (this.blnReabriendo) {
                return;
            }
            const reabrePlaneacion = this.arrActosPlaneacion.some((a) => a.id === this.intActoPlaneacion && a.estado === "F");
            const respuesta = await Swal.fire({
                icon: "question",
                title: "Quitar el finalizado",
                text: "El acto volverá a quedar activo y se le podrán registrar o corregir modificaciones." + (reabrePlaneacion ? " También volverá a quedar activo el acto de Planeación enlazado." : "") + " Escriba por qué; quedará en la auditoría.",
                input: "textarea",
                inputPlaceholder: "Motivo para quitar el finalizado",
                inputAttributes: { maxlength: String(JUSTIFICACION.maximo) },
                showCancelButton: true,
                confirmButtonText: "Quitar finalizado",
                cancelButtonText: "Cancelar",
                inputValidator: (valor) => {
                    const largo = (valor ?? "").trim().length;
                    if (largo < JUSTIFICACION.minimo) {
                        return "Escriba al menos " + JUSTIFICACION.minimo + " caracteres.";
                    }
                    return largo > JUSTIFICACION.maximo ? "Máximo " + JUSTIFICACION.maximo + " caracteres." : undefined;
                },
            });
            if (!respuesta.isConfirmed) {
                return;
            }
            this.blnReabriendo = true;
            const resultado = await post("reabrir", { acto: this.intActo, motivo: respuesta.value.trim() });
            this.blnReabriendo = false;
            if (!resultado.status) {
                alerta(resultado.msg, "error");
                return;
            }
            await Swal.fire({ icon: "success", title: "Listo", text: resultado.msg, timer: 1800, showConfirmButton: false });
            await this.recargar();
        },

        /** El certificado de lo guardado (no de lo que está en pantalla sin guardar). */
        pdf() {
            window.open(urlBase + "pdf/" + this.strTipo + "/" + this.intActo, "_blank");
        },

        excel() {
            window.open(urlBase + "excel/" + this.strTipo + "/" + this.intActo, "_blank");
        },
    },
};

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.mount("#myapp");
