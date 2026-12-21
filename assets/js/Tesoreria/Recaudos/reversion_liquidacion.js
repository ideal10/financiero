/**
 * Tesorería > Reversión liquidación ingresos internos, otros tributos and
 * recaudo transferencia: crear (tipo_pagina 1), ver (tipo_pagina 2) and
 * buscar (tipo_pagina 3). The three screens share this file; the view gives
 * the screen's URL (ref urlBase). The data comes from
 * app/Http/Controllers/Tesoreria/Recaudos/ReversionLiquidacionController.php,
 * which reads and saves it through Modules\Tesoreria\ReversionLiquidacion
 * (see docs/es/tesoreria/reversion-liquidaciones.md).
 */
import { EstadoFormulario, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";

/** Two decimals and comma thousands. */
const formatNumber = (valor) => Number(valor || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

const app = {
    data() {
        return {
            isLoading: false,
            intTipoPagina: 0,
            strUrlBase: "",

            // Crear
            strFecha: "",
            strConcepto: "",
            strFechaBloqueo: "",
            objLiquidacion: null,
            arrLineas: [],
            isModal: false,
            strBuscarModal: "",
            strPorPaginaModal: "25",
            arrLiquidaciones: [],
            intPaginaModal: 1,
            intPaginasModal: 1,

            // Buscar: every reversal, newest first (they are few).
            objBuscar: { texto: "", fecha_inicial: "", fecha_final: "" },
            strPorPagina: "25",
            isBuscado: false,
            arrData: [],
            intTotal: 0,
            intPagina: 1,
            intPaginas: 1,

            // Ver
            objReversion: null,
            objVecinos: { previous: null, next: null },
            strNumero: "",
            strError: "",
        };
    },
    computed: {
        /** Create only: something was chosen or typed. Ver and buscar have nothing to lose. */
        hayCambios() {
            return this.intTipoPagina === 1 && (this.strFecha !== "" || this.objLiquidacion !== null || this.strConcepto.trim() !== "");
        },
    },
    mounted() {
        const pageType = Number(this.$refs.pageType.value);
        this.intTipoPagina = pageType;
        this.strUrlBase = this.$refs.urlBase.value;
        protegerSalida(() => this.hayCambios);
        if (pageType === 1) {
            this.getDatosIniciales();
        } else if (pageType === 2) {
            this.getDatos(this.$refs.intConsecutivo.value);
        } else if (pageType === 3) {
            this.getBusqueda(1);
        }
    },
    methods: {
        async post(metodo, datos = {}) {
            const formData = new FormData();
            Object.entries(datos).forEach(([clave, valor]) => formData.append(clave, valor));
            try {
                const response = await fetch(this.strUrlBase + metodo, { method: "POST", body: formData });
                const objData = await response.json();
                if (!response.ok && objData.status === undefined) {
                    return { status: false, msg: objData.message ?? "Datos no válidos." };
                }
                return objData;
            } catch (error) {
                return { status: false, msg: "No se pudo comunicar con el servidor." };
            }
        },

        alerta(texto, icono = "error") {
            Swal.fire({ icon: icono, title: icono === "error" ? "Error!" : "Atención!", text: texto, confirmButtonText: "Continuar" });
        },

        /** Y-m-d → d/m/Y. */
        fechaCorta(fecha) {
            const partes = String(fecha ?? "").split("-");
            return partes.length === 3 ? `${partes[2]}/${partes[1]}/${partes[0]}` : fecha;
        },

        /** At most five page buttons around the current page. */
        botones(pagina, paginas) {
            const inicio = Math.max(1, Math.min(pagina - 2, paginas - 4));
            const fin = Math.min(paginas, inicio + 4);
            const lista = [];
            for (let i = inicio; i <= fin; i++) {
                lista.push(i);
            }
            return lista;
        },

        // ---------- Crear ----------

        async getDatosIniciales() {
            this.isLoading = true;
            const objData = await this.post("datos-iniciales");
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.strFechaBloqueo = objData.fecha_bloqueo;
        },

        abrirModal() {
            this.isModal = true;
            this.strBuscarModal = "";
            this.getLiquidaciones(1);
        },

        async getLiquidaciones(pagina) {
            this.isLoading = true;
            const objData = await this.post("liquidaciones", { texto: this.strBuscarModal, pagina, por_pagina: this.strPorPaginaModal });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrLiquidaciones = objData.data;
            this.intPaginaModal = pagina;
            this.intPaginasModal = objData.paginas;
        },

        async elegirLiquidacion(liquidacion) {
            this.isModal = false;
            this.isLoading = true;
            const objData = await this.post("lineas", { liquidacion: liquidacion.number });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.objLiquidacion = liquidacion;
            this.arrLineas = objData.lineas;
        },

        async save() {
            if (this.strFecha === "") {
                this.alerta("La fecha de reversión es requerida", "warning");
                return;
            }
            if (!this.objLiquidacion) {
                this.alerta("El documento de liquidación es requerido", "warning");
                return;
            }
            if (this.strConcepto.trim() === "") {
                this.alerta("El concepto de reversión es requerido", "warning");
                return;
            }
            if (this.strFechaBloqueo && this.strFecha < this.strFechaBloqueo) {
                this.alerta(`La fecha de reversión no puede ser menor a ${this.fechaCorta(this.strFechaBloqueo)}`, "warning");
                return;
            }
            const result = await Swal.fire({
                icon: "warning",
                title: "¿Estás segur@ de reversar la liquidación?",
                text: "Liquidación " + this.objLiquidacion.number + ": queda reversada y se crea su comprobante de reversión.",
                showCancelButton: true,
                confirmButtonText: "Sí, reversar",
                cancelButtonText: "No, cancelar",
            });
            if (!result.isConfirmed) {
                return;
            }

            this.isLoading = true;
            const objData = await this.post("guardar", {
                liquidacion: this.objLiquidacion.number,
                fecha: this.strFecha,
                concepto: this.strConcepto,
            });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: "Guardado", text: objData.msg, confirmButtonText: "Continuar", timer: 1500 });
            permitirSalida();
            window.location.href = this.strUrlBase + "ver/" + objData.consecutivo;
        },

        // ---------- Buscar ----------

        async getBusqueda(pagina) {
            this.isLoading = true;
            const objData = await this.post("busqueda", { ...this.objBuscar, pagina, por_pagina: this.strPorPagina });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.isBuscado = true;
            this.arrData = objData.data;
            this.intTotal = objData.total;
            this.intPagina = pagina;
            this.intPaginas = objData.paginas;
        },

        verReversion(numero) {
            window.location.href = this.strUrlBase + "ver/" + numero;
        },

        // ---------- Ver ----------

        async getDatos(liquidacion) {
            this.isLoading = true;
            const objData = await this.post("datos", { liquidacion });
            this.isLoading = false;
            if (!objData.status) {
                this.strError = objData.msg;
                return;
            }
            this.objReversion = objData.reversion;
            this.objVecinos = objData.vecinos;
            this.strNumero = String(objData.reversion.number);
        },

        /** Opens another reversal: the arrows go to the one before or after, Enter to the number typed. */
        irA(liquidacion) {
            const numero = String(liquidacion ?? "").trim();
            if (numero === "" || numero === String(this.objReversion.number)) {
                this.strNumero = String(this.objReversion.number);
                return;
            }
            window.location.href = this.strUrlBase + "ver/" + encodeURIComponent(numero);
        },
    },
};

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.component("estado-formulario", EstadoFormulario);
App.mount("#myapp");
