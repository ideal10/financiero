/**
 * Presupuesto > Captura de presupuesto inicial > Diferencia entre fuentes de
 * financiamiento. Los datos vienen del resumen de
 * app/Http/Controllers/Presupuesto/Procesos/PresupuestoInicial/PresupuestoInicialController.php
 * (ver docs/es/presupuesto/diferencia-fuentes.md).
 */
const url = (ruta) => base_url + "/" + ruta;

/** Lo que se puede mostrar de las fuentes. */
const VISTAS = { todas: "Todas", descuadradas: "Descuadradas", cuadradas: "Cuadradas" };

const resumenVacio = () => ({ ingresos: 0, funcionamiento: 0, inversion: 0, gastos: 0, diferencia: 0, fuentes: [], fuentes_descuadradas: 0 });

const app = {
    data() {
        return {
            vistas: VISTAS,
            arrVigencias: [],
            strVigencia: "",
            objResumen: resumenVacio(),
            arrSinLeer: [],
            strBuscar: "",
            strVista: "todas",
            blnCargando: false,
        };
    },
    computed: {
        estado() {
            const descuadradas = this.objResumen.fuentes_descuadradas;
            if (!this.objResumen.fuentes.length) {
                return "Sin captura";
            }
            return descuadradas ? descuadradas + " descuadrada" + (descuadradas == 1 ? "" : "s") : "Todas cuadran";
        },
        fuentesVisibles() {
            const texto = this.strBuscar.trim().toLowerCase();
            return this.objResumen.fuentes.filter((fuente) => {
                if (this.strVista == "descuadradas" && !this.descuadrada(fuente)) {
                    return false;
                }
                if (this.strVista == "cuadradas" && this.descuadrada(fuente)) {
                    return false;
                }
                return !texto || (fuente.codigo + " " + fuente.nombre).toLowerCase().includes(texto);
            });
        },
    },
    mounted() {
        this.cargar();
    },
    methods: {
        formato(valor) {
            return Number(valor || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },

        /** Como ReporteDiferenciaFuentes::descuadrada(): la diferencia ya viene redondeada a dos decimales. */
        descuadrada(fuente) {
            return Math.abs(fuente.diferencia) >= 0.005;
        },

        async cargar() {
            this.blnCargando = true;
            const formData = new FormData();
            formData.append("vigencia", this.strVigencia);
            let respuesta;
            try {
                const response = await fetch(url("presupuesto/procesos/presupuesto-inicial/resumen"), { method: "POST", body: formData });
                respuesta = await response.json();
            } catch (error) {
                respuesta = { status: false, msg: "No se pudo comunicar con el servidor." };
            }
            this.blnCargando = false;
            if (!respuesta.status) {
                Swal.fire({ icon: "error", title: "Error!", text: respuesta.msg, confirmButtonText: "Continuar" });
                return;
            }
            this.arrVigencias = respuesta.vigencias;
            this.strVigencia = respuesta.vigencia;
            this.arrSinLeer = respuesta.sin_leer;
            this.objResumen = respuesta;
        },

        exportar(formatoArchivo) {
            if (!this.strVigencia) {
                Swal.fire({ icon: "warning", title: "Atención!", text: "Seleccione una vigencia.", confirmButtonText: "Continuar" });
                return;
            }
            const parametros = new URLSearchParams({ vigencia: this.strVigencia });
            window.open(url("presupuesto/procesos/presupuesto-inicial/diferencia-fuentes/" + formatoArchivo) + "?" + parametros.toString(), "_blank");
        },
    },
};

const App = Vue.createApp(app);
App.mount("#myapp");
