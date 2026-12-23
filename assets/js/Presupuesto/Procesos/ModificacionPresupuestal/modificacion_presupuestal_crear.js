/**
 * Presupuesto > Modificación a la programación presupuestal > Crear: elige
 * el tipo de modificación y un acto activo, agrega sus rubros y la guarda.
 * Si el acto ya tiene esa modificación, la abre en Ver para editarla. Los
 * datos vienen de
 * app/Http/Controllers/Presupuesto/Procesos/ModificacionPresupuestal/ModificacionPresupuestalController.php
 * (ver docs/es/presupuesto/modificacion-presupuestal.md).
 */
import { EstadoFormulario, confirmarDescartar, huella, protegerSalida, permitirSalida } from "../../../utils/cambios_sin_guardar.js";
import { alerta, formatNumber, modificacionMixin, post, urlBase } from "./modificacion_presupuestal_comun.js";

const app = {
    components: { EstadoFormulario },
    mixins: [modificacionMixin],
    data() {
        return {
            arrActos: [],
            strTipoAnterior: "",
            intActoAnterior: 0,
            huellaInicial: "",
        };
    },
    computed: {
        hayCambios() {
            return huella([this.arrLineas.map((l) => [this.llave(l), l.valor_formato]), this.blnFinalizar, this.intActoPlaneacion]) !== this.huellaInicial;
        },
    },
    async mounted() {
        protegerSalida(() => this.hayCambios);
        await this.cargarDatos();
        this.marcarSinCambios();
    },
    methods: {
        marcarSinCambios() {
            this.huellaInicial = huella([this.arrLineas.map((l) => [this.llave(l), l.valor_formato]), this.blnFinalizar, this.intActoPlaneacion]);
        },

        /** Las tarjetas del tipo de modificación: elegir una es como cambiar el select de antes. */
        elegirTipoModificacion(codigo) {
            if (this.strTipo == codigo) {
                return;
            }
            this.strTipo = codigo;
            this.elegirTipo();
        },

        async elegirTipo() {
            if (!(await confirmarDescartar(this.hayCambios && this.arrLineas.length > 0))) {
                this.strTipo = this.strTipoAnterior;
                return;
            }
            this.strTipoAnterior = this.strTipo;
            this.intActo = 0;
            this.intActoAnterior = 0;
            this.objActo = null;
            this.arrLineas = [];
            this.arrActos = [];
            this.arrActosPlaneacion = [];
            this.intActoPlaneacion = 0;
            this.reiniciarNueva();
            this.marcarSinCambios();
            if (!this.strTipo) {
                return;
            }
            this.isLoading = true;
            const respuesta = await post("actos", { tipo: this.strTipo });
            this.isLoading = false;
            if (!respuesta.status) {
                alerta(respuesta.msg, "error");
                return;
            }
            this.arrActos = respuesta.actos;
            if (!this.arrActos.length) {
                alerta("No hay actos administrativos activos de la vigencia con valor de " + this.tiposModificacion[this.strTipo].toLowerCase() + ".", "info");
            }
        },

        async elegirActo() {
            if (!(await confirmarDescartar(this.hayCambios && this.arrLineas.length > 0))) {
                this.intActo = this.intActoAnterior;
                return;
            }
            this.intActoAnterior = this.intActo;
            this.intActoPlaneacion = 0;
            this.arrLineas = [];
            this.arrLineasPlaneacion = [];
            this.objActo = null;
            if (!this.intActo) {
                this.marcarSinCambios();
                return;
            }
            const respuesta = await this.cargarDetalle();
            this.blnPuedeEditar = respuesta ? respuesta.puede_crear : false;
            if (respuesta && respuesta.lineas.length) {
                await Swal.fire({ icon: "info", title: "Ya registrada", text: "Este acto ya tiene registrada la " + this.tiposModificacion[this.strTipo].toLowerCase() + ". Se abrirá para editarla.", confirmButtonText: "Continuar" });
                permitirSalida();
                window.location.href = urlBase + "ver/" + this.strTipo + "/" + this.intActo;
                return;
            }
            // Ya enlazado desde otra modificación del acto: esta empieza con sus rubros.
            this.agregarFaltantes();
            this.marcarSinCambios();
        },

        async save() {
            const respuesta = await this.guardar("¿Guardar la " + (this.tiposModificacion[this.strTipo] ?? "modificación").toLowerCase() + "?");
            if (respuesta) {
                permitirSalida();
                window.location.href = respuesta.url;
            }
        },
    },
};

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.mount("#myapp");
