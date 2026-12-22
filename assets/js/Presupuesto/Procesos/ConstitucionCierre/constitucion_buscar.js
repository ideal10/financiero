/**
 * Presupuesto > Constitución cierre presupuestal > Buscar (ver
 * docs/es/presupuesto/constitucion-cierre.md).
 */
import { alerta, formato, post } from "./constitucion_comun.js";

const app = {
    data() {
        return { strRuta: "", strTexto: "", strVigencia: "", strEstado: "", arrVigencias: [], arrResultados: [], blnCargando: false, pausa: null };
    },
    mounted() {
        this.strRuta = this.$refs.ruta.value;
        this.buscar();
    },
    methods: {
        formato,
        buscarConPausa() {
            clearTimeout(this.pausa);
            this.pausa = setTimeout(() => this.buscar(), 300);
        },
        async buscar() {
            this.blnCargando = true;
            const respuesta = await post(this.strRuta + "busqueda", { texto: this.strTexto, vigencia: this.strVigencia, estado: this.strEstado });
            this.blnCargando = false;
            if (!respuesta.status) {
                alerta(respuesta.msg, "error");
                return;
            }
            this.arrVigencias = respuesta.vigencias;
            this.arrResultados = respuesta.constituciones;
        },
        enlace(fila) {
            return base_url + "/" + this.strRuta + "ver/" + fila.id;
        },
        ver(fila) {
            window.location.href = this.enlace(fila);
        },
    },
};

Vue.createApp(app).mount("#myapp");
