/**
 * Presupuesto > Constitución cierre presupuestal > Ver: la muestra, la
 * imprime y la anula (ver docs/es/presupuesto/constitucion-cierre.md).
 */
import { alerta, formato, post, urlRp } from "./constitucion_comun.js";

/** Como NuevaConstitucion::LARGO_MINIMO y LARGO_TEXTO. */
const MOTIVO = { minimo: 10, maximo: 500 };

const app = {
    data() {
        return { strRuta: "", intId: 0, objDatos: null, arrClases: [], arrFuentes: [], strError: "", blnGuardando: false };
    },
    mounted() {
        this.strRuta = this.$refs.ruta.value;
        this.intId = Number(this.$refs.id.value);
        this.cargar();
    },
    methods: {
        formato,
        enlaceRp(linea) {
            return urlRp(linea.rp, this.objDatos.vigencia);
        },
        async cargar() {
            const respuesta = await post(this.strRuta + "datos", { id: this.intId });
            if (!respuesta.status) {
                this.strError = respuesta.msg;
                return;
            }
            this.objDatos = respuesta.constitucion;
            this.arrClases = respuesta.clases;
            this.arrFuentes = respuesta.fuentes;
        },
        exportar(tipo) {
            if (this.objDatos) {
                window.open(base_url + "/" + this.strRuta + tipo + "?id=" + this.intId, "_blank");
            }
        },
        async anular() {
            if (!this.objDatos || this.blnGuardando) {
                return;
            }
            if (this.objDatos.anulada) {
                alerta("La constitución ya está anulada.");
                return;
            }
            const respuesta = await Swal.fire({
                icon: "warning",
                title: "Anular la constitución N° " + this.objDatos.consecutivo,
                text: "Sus saldos se podrán constituir otra vez. Escriba el motivo; quedará en la auditoría.",
                input: "textarea",
                inputPlaceholder: "Motivo de la anulación",
                inputAttributes: { maxlength: String(MOTIVO.maximo) },
                showCancelButton: true,
                confirmButtonColor: "#d33",
                confirmButtonText: "Anular",
                cancelButtonText: "Cancelar",
                inputValidator: (valor) => ((valor ?? "").trim().length < MOTIVO.minimo ? "Escriba al menos " + MOTIVO.minimo + " caracteres." : undefined),
            });
            if (!respuesta.isConfirmed) {
                return;
            }
            this.blnGuardando = true;
            const guardado = await post(this.strRuta + "anular", { id: this.intId, motivo: respuesta.value });
            this.blnGuardando = false;
            if (!guardado.status) {
                alerta(guardado.msg, "error");
                return;
            }
            await Swal.fire({ icon: "success", title: "Listo", text: guardado.msg, timer: 1800, showConfirmButton: false });
            this.cargar();
        },
    },
};

Vue.createApp(app).mount("#myapp");
