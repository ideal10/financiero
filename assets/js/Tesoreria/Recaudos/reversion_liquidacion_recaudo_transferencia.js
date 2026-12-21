import { formatNumber, viewFormatNumber } from "../../utils/generales.js";
import Button from "../../Components/button.js";
import { EstadoFormulario, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";

const Multiselect = window["vue-multiselect"]?.default ?? window["vue-multiselect"]?.Multiselect;
const { reactive } = window.Vue;

const cabecera = {
    fecha_reversion: '',
    consecutivo_liquidacion: '',
    fecha_liquidacion: '',
    documento_tercero: '',
    nombre_tercero: '',
    concepto_reversion: '',
};

const app = ({
    components: {
        "boton": Button,
        "multiselect": Multiselect,
    },
    data() {
        return {
            isLoading: false,
            paginaActual: 1,
            intInicioPagina: 1,
            intTotalPaginas: 1,
            intTotalBotones: 1,
            selectPorPagina: 25,
            errores: [],
            arrConsecutivos: [],
            consecutivo: '',
            cabecera: JSON.parse(JSON.stringify(cabecera)),
            listadoConceptosAgregados: [],
            modalLiquidaciones: false,
            searchLiquidaciones: '',
            listadoLiquidacionesPendientes: [],
            fechaBloqueo: '',
        };
    },
    computed: {
        /** Whether the user has filled something that leaving the page would lose. */
        hayCambios() {
            return this.cabecera.fecha_reversion !== "" || this.cabecera.consecutivo_liquidacion !== "" || this.cabecera.concepto_reversion.trim() !== "";
        },
    },
    mounted() {
        protegerSalida(() => this.hayCambios);
        const intPageVal = this.$refs.pageType.value;
        if (intPageVal == 3) {
            //Funcion buscar
        } else if (intPageVal == 2) {
            //Funcion visualizar
        } else {
            //Funcion crear
            this.datosInicialesCrear();
        }
    },
    methods: {
        async datosInicialesCrear() {
            try {
                this.isLoading = true;
                const response = await axios.post(base_url + "/Tesoreria/Recaudos/ReversionLiquidacionRecaudoTransferencia/getDatosInicialesCrear");
                const objData = await response.data;
                this.fechaBloqueo = objData.fecha_bloqueo;
            } catch (error) {
                this.isLoading = false;
                console.error("Error cargando datos iniciales del crear:", error);
                Swal.fire("info", "Error al cargar datos iniciales", "info");
            } finally {
                this.isLoading = false;
            }
        },

        async getLiquidaciones(intPagina=1) {
            try {
                this.paginaActual = intPagina;
                this.isLoading = true;
                const response = await axios.post(base_url + "/Tesoreria/Recaudos/ReversionLiquidacionRecaudoTransferencia/getLiquidaciones", {
                    search: this.searchLiquidaciones,
                    limite_pagina: this.selectPorPagina,
                    pagina_actual: this.paginaActual
                });
                const objData = await response.data;
                this.listadoLiquidacionesPendientes = objData.data;
                this.intInicioPagina = objData.start_page;
                this.intTotalBotones = objData.limit_page;
                this.intTotalPaginas = objData.total_pages;
                this.getBotones();
                this.modalLiquidaciones = true;
            } catch (error) {
                this.isLoading = false;
                console.error("Error cargando datos de liquidaciones:", error);
                Swal.fire("info", "Error al cargar datos de liquidaciones", "info");
            } finally {
                this.isLoading = false;
            }
        },

        async selectItem(type, data) {
            if (type == 'ingreso') {
                this.listadoConceptosAgregados = [];
                const response = await axios.post(base_url + "/Tesoreria/Recaudos/ReversionLiquidacionRecaudoTransferencia/getDetalleLiquidacion", {
                    id: data.id_recaudo
                });
                const objData = await response.data;
                this.listadoConceptosAgregados = objData;
                this.cabecera.consecutivo_liquidacion = data.id_recaudo;
                this.cabecera.fecha_liquidacion = data.fecha;
                this.cabecera.documento_tercero = data.documento_tercero;
                this.cabecera.nombre_tercero = data.nombre_tercero;
                this.modalLiquidaciones = false;
                this.searchLiquidaciones = "";
            }
        },

        async save() {
            try {
                // Validar que la fecha no esté vacía
                if (!this.cabecera.fecha_reversion) {
                    Swal.fire("Advertencia", "La fecha de reversion es requerida", "warning");
                    return;
                }

                // Validar que el documento del tercero no esté vacío
                if (!this.cabecera.consecutivo_liquidacion) {
                    Swal.fire("Advertencia", "El documento de liquidacion es requerido", "warning");
                    return;
                }

                // Validar que el concepto no esté vacío
                if (!this.cabecera.concepto_reversion) {
                    Swal.fire("Advertencia", "El concepto de reversion es requerido", "warning");
                    return;
                }

                // Validar que la fecha sea igual o mayor que fechaBloqueo
                if (this.cabecera.fecha_reversion < this.fechaBloqueo) {
                    Swal.fire("Advertencia", `La fecha de reversion no puede ser menor a ${this.fechaBloqueo}`, "warning");
                    return;
                }

                const result = await mostrarConfirmacionGuardado("documento de reversión", "esta reversión liquidacion recaudo transferencia", false);

                if (result.isConfirmed) {
                    this.isLoading = true;
                    const response = await axios.post(base_url + "/Tesoreria/Recaudos/ReversionLiquidacionRecaudoTransferencia/save", {
                        cabecera: this.cabecera
                    });
                    const objData = await response.data;

                    if (objData.status) {
                        this.errores = [];
                        Swal.fire("Guardado", objData.msg, "success");

                        setTimeout(() => {
                            permitirSalida();
                            window.location.reload();
                        }, 1500);
                    } else {
                        this.errores = [];
                        Swal.fire("Error", objData.msg || "Error al guardar reversar recaudo transferencia", "error");
                        console.error(objData.msg);
                        this.isLoading = false;
                    }
                }
            } catch (error) {
                this.isLoading = false;
                Swal.fire("info", "Error al guardar recaudo transferencia", "info");
                console.error("Error al guardar recaudo transferencia:", error);
            } finally {
                this.isLoading = false;
            }
        },

        /* MÉTODOS GENERALES*/

        formatInputNumber(conFormato, sinFormato) {
            // Obtener valor usando ruta de propiedad
            const getValue = (obj, path) => {
                return path.split('.').reduce((current, prop) => current[prop], obj);
            };
            
            // Establecer valor usando ruta de propiedad
            const setValue = (obj, path, value) => {
                const parts = path.split('.');
                let current = obj;
                for (let i = 0; i < parts.length - 1; i++) {
                    current = current[parts[i]];
                }
                current[parts[parts.length - 1]] = value;
            };

            // Partir del valor sin formato para evitar acumular símbolos
            let valor = getValue(this, conFormato);
            valor = valor.replace(/[^0-9.]/g, "");
            
            const formateado = formatNumber(valor);
            setValue(this, conFormato, formateado);
            setValue(this, sinFormato, valor);
        },

        redireccionVer(id) {
            window.location.href = base_url + '' + id;
        },

        getBotones: function () {
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        nextItem: function (type) {
            let id = this.consecutivo;
            let index = this.arrConsecutivos.findIndex(function (e) { return e.id == id });
            if (type == "next" && this.arrConsecutivos[++index]) {
                id = this.arrConsecutivos[index++].id;
            } else if (type == "prev" && this.arrConsecutivos[--index]) {
                id = this.arrConsecutivos[index--].id;
            }
            this.redireccionVer(id);
        },
    },
});

const App = Vue.createApp(app);
App.config.globalProperties.formatNumber = viewFormatNumber;
App.config.globalProperties.formatFecha = formatFecha;
App.component("estado-formulario", EstadoFormulario);
App.mount("#myapp");
