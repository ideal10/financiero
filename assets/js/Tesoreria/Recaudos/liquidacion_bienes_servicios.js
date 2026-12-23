/**
 * Tesorería > Liquidación bienes y servicios > Ver. Buscar está en
 * liquidacion_bienes_servicios_buscar.js y Crear en
 * liquidacion_bienes_servicios_crear.js. Los datos vienen de
 * app/Http/Controllers/Tesoreria/Recaudos/LiquidacionBienesServiciosController.php.
 * La pantalla conserva las reglas de la legacy a propósito (ver
 * docs/es/tesoreria/liquidacion-bienes-servicios.md).
 */
const urlControlador = base_url + "/Tesoreria/Recaudos/LiquidacionBienesServicios";
const urlVer = base_url + "/tesoreria/liquidaciones/bienes-servicios/ver/";
/** Two decimals and comma thousands, as number_format() showed the amounts. */
const formatNumber = (valor) => Number(valor || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

const app = {
    data() {
        return {
            isLoading: false,
            strTab: "orden",

            strLetras: "",

            // Retenciones
            arrRetencionesDisponibles: [],
            arrRetenciones: [],
            objRetencion: { id: "", porcentaje: "", valor: "" },

            // Ver
            objLiquidacion: null,
            objRecaudo: null,
            objVecinas: { previous: null, next: null },
            strNumero: "",
            strError: "",
        };
    },
    computed: {
        totalRetenciones() {
            return this.arrRetenciones.reduce((total, retencion) => total + Number(retencion.value), 0);
        },
    },
    mounted() {
        this.getDatos(this.$refs.intConsecutivo.value);
    },
    methods: {
        async post(metodo, datos = {}) {
            const formData = new FormData();
            Object.entries(datos).forEach(([clave, valor]) => formData.append(clave, valor));
            try {
                const response = await fetch(urlControlador + "/" + metodo, { method: "POST", body: formData });
                return await response.json();
            } catch (error) {
                return { status: false, msg: "No se pudo comunicar con el servidor." };
            }
        },

        alerta(texto, icono = "error") {
            Swal.fire({ icon: icono, title: icono === "error" ? "Error!" : "", text: texto, confirmButtonText: "Continuar", timer: 2500 });
        },

        soloDecimal(valor) {
            const limpio = String(valor ?? "").replace(/[^0-9.]/g, "");
            const [entero, ...decimales] = limpio.split(".");
            return decimales.length ? entero + "." + decimales.join("") : entero;
        },

        // ---------- Retenciones, en Ver ----------

        elegirRetencion() {
            const retencion = this.arrRetencionesDisponibles.find((item) => item.id === this.objRetencion.id);
            // The legacy screen proposed the percentage only when the field was empty.
            if (retencion && this.objRetencion.porcentaje === "") {
                this.objRetencion.porcentaje = retencion.percentage;
            }
        },

        agregarRetencion() {
            if (this.objRetencion.id === "" || this.objRetencion.valor === "") {
                this.alerta("Falta informacion para poder Agregar");
                return;
            }
            const retencion = this.arrRetencionesDisponibles.find((item) => item.id === this.objRetencion.id);
            this.arrRetenciones.push({
                id: retencion.id,
                name: retencion.code + " - " + retencion.name,
                percentage: this.objRetencion.porcentaje,
                value: this.objRetencion.valor,
            });
            this.objRetencion = { id: "", porcentaje: "", valor: "0" };
        },

        async eliminarRetencion(index) {
            if (await this.confirmarEliminar()) {
                this.arrRetenciones.splice(index, 1);
            }
        },

        async confirmarEliminar() {
            const result = await Swal.fire({
                icon: "question",
                title: "¿Esta Seguro de Eliminar?",
                showDenyButton: true,
                confirmButtonText: "Eliminar",
                denyButtonText: "Cancelar",
            });
            return result.isConfirmed;
        },

        // ---------- Ver ----------

        async getDatos(liquidacion) {
            this.isLoading = true;
            const objData = await this.post("getDatos", { liquidacion });
            this.isLoading = false;
            if (!objData.status) {
                this.strError = objData.msg;
                return;
            }
            this.objLiquidacion = objData.liquidacion;
            this.strLetras = objData.letras;
            this.arrRetencionesDisponibles = objData.retenciones;
            this.arrRetenciones = objData.liquidacion.withholdings;
            this.objRecaudo = objData.recaudo;
            this.objVecinas = objData.vecinas;
            this.strNumero = objData.liquidacion.number;
        },

        /** Opens another settlement: the arrows go to the one before or after, Enter to the number typed. */
        irA(liquidacion) {
            const numero = String(liquidacion ?? "").trim();
            if (numero === "" || numero === String(this.objLiquidacion.number)) {
                this.strNumero = this.objLiquidacion.number;
                return;
            }
            window.location.href = urlVer + encodeURIComponent(numero);
        },

        /** Annuls the settlement on the screen; the page reloads so the toolbar and the status follow. */
        async anular() {
            const result = await Swal.fire({
                icon: "question",
                title: "¿Está seguro de anular la liquidación?",
                text: "También se anula su comprobante contable.",
                showDenyButton: true,
                confirmButtonText: "Anular",
                denyButtonText: "Cancelar",
            });
            if (!result.isConfirmed) {
                return;
            }
            const objData = await this.post("anular", { liquidacion: this.objLiquidacion.number });
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: objData.msg });
            window.location.reload();
        },

        /** The PDF prints the withholdings on the screen, as the legacy one did. */
        pdf() {
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = urlControlador + "/pdf";
            Object.entries({ liquidacion: this.objLiquidacion.number, retenciones: JSON.stringify(this.arrRetenciones) }).forEach(([clave, valor]) => {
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
    },
};

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.mount("#myapp");
