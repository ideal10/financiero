/**
 * Presupuesto > Actos administrativos > Ver: muestra un acto, guarda sus
 * cambios (con un documento nuevo si se elige), lo anula, lo imprime y pasa
 * al anterior o al siguiente. Los datos vienen de
 * app/Http/Controllers/Presupuesto/Procesos/ActoAdministrativo/ActoAdministrativoController.php
 * (ver docs/es/presupuesto/acto-administrativo.md).
 */
import { EstadoFormulario, confirmarDescartar, huella, protegerSalida } from "../../../utils/cambios_sin_guardar.js";
import { ESTADOS, actoDesde, actoParaServidor, alerta, formatNumber, formularioMixin, post, urlBase } from "./acto_administrativo_comun.js";

const app = {
    components: { EstadoFormulario },
    mixins: [formularioMixin],
    data() {
        return {
            intId: 0,
            objGuardado: null,
            intAnterior: null,
            intSiguiente: null,
            blnPuedeEditar: false,
            objAnulacion: null,
            objLiquidacion: null,
            blnGuardando: false,
            isLoading: false,
            estados: ESTADOS,
            huellaInicial: "",
        };
    },
    computed: {
        soloLectura() {
            return !this.blnPuedeEditar;
        },
        hayCambios() {
            return this.blnPuedeEditar && huella([this.objActo, this.objArchivo?.name ?? ""]) !== this.huellaInicial;
        },
        objEstado() {
            return this.objGuardado ? (ESTADOS[this.objGuardado.status] ?? { nombre: this.objGuardado.status, clase: "badge-warning" }) : null;
        },
    },
    mounted() {
        this.intId = Number(this.$refs.id.value);
        protegerSalida(() => this.hayCambios);
        this.getDatos();
    },
    methods: {
        async getDatos() {
            this.isLoading = true;
            const respuesta = await post("datos", { id: this.intId });
            this.isLoading = false;
            if (!respuesta.status) {
                alerta(respuesta.msg, "error");
                return;
            }
            this.objGuardado = respuesta.acto;
            this.objActo = actoDesde(respuesta.acto);
            this.objArchivo = null;
            this.objErrores = {};
            if (this.$refs.archivo) {
                this.$refs.archivo.value = "";
            }
            this.intAnterior = respuesta.anterior;
            this.intSiguiente = respuesta.siguiente;
            this.blnPuedeEditar = respuesta.puede_editar;
            this.objAnulacion = respuesta.anulacion;
            this.objLiquidacion = respuesta.liquidacion;
            this.huellaInicial = huella([this.objActo, ""]);
        },

        async irA(id) {
            if (!id || !(await confirmarDescartar(this.hayCambios))) {
                return;
            }
            this.intId = id;
            window.history.replaceState(null, "", urlBase + "ver/" + id);
            this.getDatos();
        },

        async save() {
            if (this.blnGuardando) {
                return;
            }
            if (!this.blnPuedeEditar) {
                alerta(this.objGuardado?.status === "N" ? "El acto administrativo está anulado: no se puede modificar." : "No tiene permiso para modificar el acto.", "info");
                return;
            }
            if (!this.hayCambios) {
                alerta("No hay cambios para guardar.", "info");
                return;
            }
            if (!this.validar()) {
                alerta("Por favor, revise los campos.");
                return;
            }
            const confirmacion = await Swal.fire({
                title: "¿Guardar los cambios?", icon: "question",
                showCancelButton: true, confirmButtonText: "Sí, guardar", cancelButtonText: "Cancelar",
            });
            if (!confirmacion.isConfirmed) {
                return;
            }
            this.blnGuardando = true;
            const respuesta = await post("actualizar", { id: this.intId, ...actoParaServidor(this.objActo), file: this.objArchivo });
            this.blnGuardando = false;
            if (!respuesta.status) {
                this.objErrores = respuesta.errores ?? {};
                alerta(respuesta.msg, "error");
                return;
            }
            await Swal.fire({ icon: "success", title: "Guardado", text: respuesta.msg, confirmButtonText: "Continuar" });
            this.getDatos();
        },

        async anular() {
            if (!this.objAnulacion) {
                return;
            }
            if (!this.objAnulacion.posible) {
                alerta(this.objAnulacion.motivo, "info");
                return;
            }
            if (!(await confirmarDescartar(this.hayCambios))) {
                return;
            }
            const confirmacion = await Swal.fire({
                title: "¿Anular el acto administrativo " + this.objGuardado.number + "?", text: "Tendrá que volverlo a crear si lo necesita.", icon: "warning",
                showCancelButton: true, confirmButtonColor: "#d33", confirmButtonText: "Sí, anular", cancelButtonText: "Cancelar",
            });
            if (!confirmacion.isConfirmed) {
                return;
            }
            const respuesta = await post("anular", { id: this.intId });
            if (!respuesta.status) {
                alerta(respuesta.msg, "error");
                return;
            }
            await Swal.fire({ icon: "success", title: "Anulado", text: respuesta.msg, confirmButtonText: "Continuar" });
            this.getDatos();
        },

        /**
         * Quita el finalizado del presupuesto inicial que liquidó el acto,
         * con el motivo (como Liquidación del presupuesto inicial: de 10 a
         * 300 caracteres, ver CierrePresupuestoInicialRecorder).
         */
        async quitarFinalizado() {
            if (!this.objLiquidacion?.puede_quitar || this.blnGuardando) {
                return;
            }
            const vigencia = this.objLiquidacion.vigencia;
            const respuesta = await Swal.fire({
                icon: "question",
                title: "Quitar el finalizado",
                text: "El acto vuelve a quedar activo y las capturas del presupuesto inicial de " + vigencia + " se podrán cambiar. Escriba por qué; quedará en la auditoría.",
                input: "textarea",
                inputPlaceholder: "Motivo para quitar el finalizado",
                inputAttributes: { maxlength: "300" },
                showCancelButton: true,
                confirmButtonText: "Quitar el finalizado",
                cancelButtonText: "Cancelar",
                inputValidator: (valor) => {
                    const largo = (valor ?? "").trim().length;
                    if (largo < 10) {
                        return "Escriba al menos 10 caracteres.";
                    }
                    return largo > 300 ? "Máximo 300 caracteres." : undefined;
                },
            });
            if (!respuesta.isConfirmed) {
                return;
            }
            this.blnGuardando = true;
            const resultado = await post("quitar-finalizado", { id: this.intId, motivo: respuesta.value.trim() });
            this.blnGuardando = false;
            if (!resultado.status) {
                alerta(resultado.msg, "error");
                return;
            }
            await Swal.fire({ icon: "success", title: "Listo", text: resultado.msg, confirmButtonText: "Continuar" });
            this.getDatos();
        },

        /** El PDF del acto guardado (no de lo que está en pantalla sin guardar). */
        pdf() {
            window.open(urlBase + "pdf/" + this.intId, "_blank");
        },
    },
};

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.mount("#myapp");
