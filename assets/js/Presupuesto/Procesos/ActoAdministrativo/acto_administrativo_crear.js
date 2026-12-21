/**
 * Presupuesto > Actos administrativos > Crear: guarda un acto con su
 * documento por medio de
 * app/Http/Controllers/Presupuesto/Procesos/ActoAdministrativo/ActoAdministrativoController.php
 * (ver docs/es/presupuesto/acto-administrativo.md) y abre su vista.
 */
import { EstadoFormulario, huella, permitirSalida, protegerSalida } from "../../../utils/cambios_sin_guardar.js";
import { actoParaServidor, alerta, formatNumber, formularioMixin, post, urlBase } from "./acto_administrativo_comun.js";

const app = {
    components: { EstadoFormulario },
    mixins: [formularioMixin],
    data() {
        return { blnGuardando: false, huellaInicial: "" };
    },
    computed: {
        hayCambios() {
            return huella([this.objActo, this.objArchivo?.name ?? ""]) !== this.huellaInicial;
        },
    },
    mounted() {
        // Desde Liquidación del presupuesto inicial: ?tipo=I&valor=<total> abre un acto de presupuesto inicial por ese valor.
        const parametros = new URLSearchParams(window.location.search);
        if (parametros.get("tipo") === "I") {
            this.objActo.agreement_type = "I";
            const valor = Number(parametros.get("valor"));
            if (Number.isFinite(valor) && valor > 0) {
                this.objActo.initial = formatNumber(valor);
            }
        }
        this.huellaInicial = huella([this.objActo, ""]);
        protegerSalida(() => this.hayCambios);
    },
    methods: {
        async save() {
            if (this.blnGuardando) {
                return;
            }
            if (!this.validar()) {
                alerta("Por favor, revise los campos.");
                return;
            }
            const confirmacion = await Swal.fire({
                title: "¿Guardar el acto administrativo?", icon: "question",
                showCancelButton: true, confirmButtonText: "Sí, guardar", cancelButtonText: "Cancelar",
            });
            if (!confirmacion.isConfirmed) {
                return;
            }
            this.blnGuardando = true;
            const respuesta = await post("guardar", { ...actoParaServidor(this.objActo), file: this.objArchivo });
            this.blnGuardando = false;
            if (!respuesta.status) {
                this.objErrores = respuesta.errores ?? {};
                alerta(respuesta.msg, "error");
                return;
            }
            permitirSalida();
            await Swal.fire({ icon: "success", title: "Guardado", text: respuesta.msg, confirmButtonText: "Continuar" });
            window.location.href = urlBase + "ver/" + respuesta.id;
        },
    },
};

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.mount("#myapp");
