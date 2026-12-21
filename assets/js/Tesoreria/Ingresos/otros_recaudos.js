
import { viewFormatNumber, exportarPost } from "../../utils/generales.js";
import Button from "../../Components/button.js";
import MultiselectOption from "../../../Components/multiselect/multiselect_option.js";
import Multiselect from "../../../Components/multiselect/multiselect.js";
import { EstadoFormulario, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";

const detalleOriginal = {
    codigo: '',
    descripcion: '',
    cantidad: 1,
    valor: '',
    valorFormateado: '',
    valorOriginal: '',
};

const app = ({
    components: {
        "app-button": Button,
        "multiselect": Multiselect,
        "multiselect-option": MultiselectOption,
    },
    data() {
        return {
            /* General */
            isLoading: false,
            paginaActual: 1,
            intInicioPagina: 1,
            intTotalPaginas: 1,
            intTotalBotones: 1,
            selectPorPagina: 25,
            errores: [],

            fechaBloqueo: '',
            cabecera: {
                fecha: '',
                documento_tercero: '',
                nombre_tercero: '',
                concepto: '',
                estado: 'N'
            },

            detalle: JSON.parse(JSON.stringify(detalleOriginal)),

            listadoConceptosAgregados: [],

            listTerceros: [],
            searchTerceros: '',
            isModalTerceros: false,

            listConceptosIngresos: [],
            searchConceptosIngresos: '',
            isModalConceptosIngresos: false,

            listDiscriminacionContable: [],

            searchConsecutivo: '',
            searchTercero: '',
            searchEstado: '',
            searchFechaIni: new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
            searchFechaFin: new Date().toISOString().split("T")[0],
            listadoRecaudos: [],

            esCreacion: false,
            consecutivo: '',
            arrConsecutivos: [],
            fechaReversion: '',
            conceptoReversion: '',
        }
    },
    computed: {
        /** Create page only: the user entered something that leaving would lose. */
        hayCambios() {
            return this.esCreacion && (this.cabecera.fecha !== '' || this.cabecera.documento_tercero !== '' || this.cabecera.concepto.trim() !== '' || this.listadoConceptosAgregados.length > 0 || this.detalle.codigo !== '');
        },
    },
    mounted() {
        protegerSalida(() => this.hayCambios);
        const intPageVal = this.$refs.pageType.value;
        if (intPageVal == 3) {
            this.getDatosBuscar();
            this.datosInicialesCrear();
        } else if (intPageVal == 2) {
            this.getDatosVisualizar();
        } else {
            this.esCreacion = true;
            this.datosInicialesCrear();
        }
    },
    watch: {
        'detalle.cantidad'(newVal) {
            this.calcularValor();
        }
    },
    methods: {
        /* --------------------------
            MÉTODOS PARA CREAR
        --------------------------- */
        async datosInicialesCrear() {
            try {
                this.isLoading = true;
                const response = await axios.post(base_url + "/Tesoreria/Ingresos/OtrosRecaudos/getDatosInicialesCrear");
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

        async getDatosTerceros(intPagina=1) {
            try {
                this.paginaActual = intPagina;
                this.isLoading = true;
                const response = await axios.post(base_url + "/Tesoreria/Ingresos/OtrosRecaudos/getDataTercero", {
                    search: this.searchTerceros,
                    limite_pagina: this.selectPorPagina,
                    pagina_actual: this.paginaActual
                });
                const objData = await response.data;
                this.listTerceros = objData.data;
                this.intInicioPagina = objData.start_page;
                this.intTotalBotones = objData.limit_page;
                this.intTotalPaginas = objData.total_pages;
                this.getBotones();
                this.isModalTerceros = true;
            } catch (error) {
                this.isLoading = false;
                console.error("Error cargando datos de terceros:", error);
                Swal.fire("info", "Error al cargar datos de terceros", "info");
            } finally {
                this.isLoading = false;
            }
        },

        async getDatosConceptosIngresos(intPagina=1) {
            try {
                this.paginaActual = intPagina;
                this.isLoading = true;
                const response = await axios.post(base_url + "/Tesoreria/Ingresos/OtrosRecaudos/getDataConceptosIngresos", {
                    search: this.searchConceptosIngresos,
                    limite_pagina: this.selectPorPagina,
                    pagina_actual: this.paginaActual
                });
                const objData = await response.data;
                this.listConceptosIngresos = objData.data;
                this.intInicioPagina = objData.start_page;
                this.intTotalBotones = objData.limit_page;
                this.intTotalPaginas = objData.total_pages;
                this.getBotones();
                this.isModalConceptosIngresos = true;
            } catch (error) {
                this.isLoading = false;
                console.error("Error cargando datos de conceptos de ingresos:", error);
                Swal.fire("info", "Error al cargar datos de conceptos de ingresos", "info");
            } finally {
                this.isLoading = false;
            }
        },

        async selectItem(type, data) {
            if (type == 'tercero') {
                this.cabecera.documento_tercero = data.cedulanit;
                this.cabecera.nombre_tercero = data.nombre;
                this.isModalTerceros = false;
                this.searchTerceros = "";
            } else if (type == 'ingreso') {
                this.detalle = JSON.parse(JSON.stringify(detalleOriginal));
                this.detalle.codigo = data.codigo;
                this.detalle.descripcion = data.nombre;
                this.detalle.valorOriginal = data.precio;
                this.detalle.valor = data.precio;
                this.detalle.valorFormateado = formatNumber(data.precio);
                this.detalle.cantidad = 1;
                this.isModalConceptosIngresos = false;
                this.searchConceptosIngresos = "";
            }
        },

        agregarDetalle() {
            // Validar que el valor no sea cero
            if (!this.detalle.valor || this.detalle.valor == 0) {
                Swal.fire("Advertencia", "El valor no puede ser cero", "warning");
                return;
            }

            // Validar que la cantidad sea mayor o igual a 1
            if (!this.detalle.cantidad || this.detalle.cantidad < 1) {
                Swal.fire("Advertencia", "La cantidad debe ser mayor a 0", "warning");
                return;
            }

            // Validar que el código no esté vacío
            if (!this.detalle.codigo) {
                Swal.fire("Advertencia", "Debe seleccionar un concepto de ingreso", "warning");
                return;
            }

            // Validar que no exista un código duplicado
            const codigoDuplicado = this.listadoConceptosAgregados.some(item => item.codigo === this.detalle.codigo);
            if (codigoDuplicado) {
                Swal.fire("Advertencia", "Este concepto ya ha sido agregado", "warning");
                return;
            }

            // Agregar el detalle a la lista
            this.listadoConceptosAgregados.push({
                codigo: this.detalle.codigo,
                descripcion: this.detalle.descripcion,
                cantidad: this.detalle.cantidad,
                valor: this.detalle.valor,
                valor_formateado: this.detalle.valorFormateado
            });

            // Resetear el detalle a su estado original (crear una copia nueva)
            this.detalle = JSON.parse(JSON.stringify(detalleOriginal));
            Swal.fire("Éxito", "Concepto agregado correctamente", "success");
        },

        eliminarDetalle(index) {
            Swal.fire({
                title: "¿Está seguro?",
                text: "¿Desea eliminar este concepto?",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#3085d6",
                cancelButtonColor: "#d33",
                confirmButtonText: "Sí, eliminar",
                cancelButtonText: "Cancelar"
            }).then((result) => {
                if (result.isConfirmed) {
                    this.listadoConceptosAgregados.splice(index, 1);
                    Swal.fire("Eliminado", "El concepto ha sido eliminado", "success");
                }
            });
        },

        async save() {
            try {
                // Validar que la fecha no esté vacía
                if (!this.cabecera.fecha) {
                    Swal.fire("Advertencia", "La fecha es requerida", "warning");
                    return;
                }

                // Validar que el documento del tercero no esté vacío
                if (!this.cabecera.documento_tercero) {
                    Swal.fire("Advertencia", "El documento del tercero es requerido", "warning");
                    return;
                }

                // Validar que el concepto no esté vacío
                if (!this.cabecera.concepto) {
                    Swal.fire("Advertencia", "El concepto es requerido", "warning");
                    return;
                }

                // Validar que la fecha sea igual o mayor que fechaBloqueo
                if (this.cabecera.fecha < this.fechaBloqueo) {
                    Swal.fire("Advertencia", `La fecha no puede ser menor a ${this.fechaBloqueo}`, "warning");
                    return;
                }

                // Validar que exista al menos un concepto agregado
                if (this.listadoConceptosAgregados.length === 0) {
                    Swal.fire("Advertencia", "Debe agregar al menos un concepto", "warning");
                    return;
                }

                // Calcular el total
                let totalRecaudo = 0;
                this.listadoConceptosAgregados.forEach(item => {
                    totalRecaudo += parseFloat(item.valor) || 0;
                });

                const result = await mostrarConfirmacion("guardar", "guardar");

                if (result.isConfirmed) {
                    this.isLoading = true;
                    const response = await axios.post(base_url + "/Tesoreria/Ingresos/OtrosRecaudos/save", {
                        cabecera: this.cabecera,
                        listado_conceptos_agregados: this.listadoConceptosAgregados,
                        valor_total: totalRecaudo,
                    });
                    const objData = await response.data;

                    if (objData.status) {
                        this.errores = [];
                        Swal.fire("Guardado", objData.msg, "success");

                        setTimeout(() => {
                            permitirSalida();
                            this.redireccionVer(objData.id);
                        }, 1500);
                    } else {
                        this.errores = [];
                        Swal.fire("Error", objData.msg || "Error al guardar otros recaudos", "error");
                        console.error(objData.msg);
                        this.errores = objData.errores;
                        this.isLoading = false;
                    }
                }
            } catch (error) {
                this.isLoading = false;
                Swal.fire("info", "Error al guardar otros recaudos", "info");
                console.error("Error al guardar otros recaudos:", error);
            } finally {
                this.isLoading = false;
            }
        },

        /* --------------------------
            MÉTODOS PARA BUSCAR
        --------------------------- */
        async getDatosBuscar(intPagina=1) {
            if ((this.searchFechaIni != '' && this.searchFechaFin == '') || (this.searchFechaIni != '' && this.searchFechaFin == '')) {
                Swal.fire("info", "Seleccione tanto la fecha inicial como la final para continuar", "info");
                return false;
            }

            try {
                this.paginaActual = intPagina;
                this.isLoading = true;
                const response = await axios.post(base_url + "/Tesoreria/Ingresos/OtrosRecaudos/getDatosBuscar", {
                    search: {
                        search_consecutivo: this.searchConsecutivo,
                        search_tercero: this.searchTercero,
                        search_estado: this.searchEstado,
                        search_fecha_ini: this.searchFechaIni,
                        search_fecha_fin: this.searchFechaFin
                    },
                    limite_pagina: this.selectPorPagina,
                    pagina_actual: this.paginaActual
                });
                const objData = await response.data;
                this.listadoRecaudos = objData.data;
                this.intInicioPagina = objData.start_page;
                this.intTotalBotones = objData.limit_page;
                this.intTotalPaginas = objData.total_pages;
                this.getBotones();
            } catch (error) {
                this.isLoading = false;
                console.error("Error cargando datos de otros cobros:", error);
                Swal.fire("info", "Error al cargar datos de otros cobros", "info");
            } finally {
                this.isLoading = false;
            }
        },

        async anularRecaudo(id) {
            if (!id || this.cabecera.estado !== 'S') return;

            const result = await mostrarConfirmacion("anular", "anular");

            if (result.isConfirmed) {
                try {
                    this.isLoading = true;
                    const response = await axios.post(base_url + "/Tesoreria/Ingresos/OtrosRecaudos/anular", {
                        id: id
                    });
                    const objData = await response.data;

                    if (objData.status) {
                        this.cabecera.estado = 'N';
                        Swal.fire("Guardado", objData.msg, "success");
                        setTimeout(() => {
                            this.redireccionVer(id);
                        }, 1500);
                    } else {
                        Swal.fire("Error", objData.msg || "Error al anular liquidacion otros tributos", "error");
                        console.error(objData.msg);
                    }
                } catch (error) {
                    console.error("Error al anular liquidacion otros tributos:", error);
                    Swal.fire("Error", "Error al anular liquidacion otros tributos", "error");
                } finally {
                    this.isLoading = false;
                }
            }
        },

        /* --------------------------
            MÉTODOS PARA VISUALIZAR
        --------------------------- */

        async getDatosVisualizar() {
            const codigo = this.$refs.intConsecutivo.value;
            try {
                this.isLoading = true;
                const response = await axios.post(base_url + "/Tesoreria/Ingresos/OtrosRecaudos/getDatosVisualizar", {
                    id: codigo
                });
                const objData = await response.data;
                if (objData.status) {
                    this.cabecera = objData.cabecera;
                    this.listadoConceptosAgregados = objData.detalle;
                    this.consecutivo = codigo;
                    this.arrConsecutivos = objData.consecutivos;
                    this.fechaReversion = objData.cabecera.fecha_reversion;
                    this.conceptoReversion = objData.cabecera.concepto_reversion;
                }
            } catch (error) {
                this.isLoading = false;
                console.error("Error cargando datos de otros cobros:", error);
                Swal.fire("info", "Error al cargar datos de otros cobros", "info");
            } finally {
                this.isLoading = false;
            }
        },

        /* --------------------------
            MÉTODOS GENERALES
        --------------------------- */
        redireccionVer(id) {
            window.location.href=base_url+'/tesoreria/ingresos/otros-recaudos/ver/'+id;
        },
        
        calcularTotalConceptos() {
            let total = 0;
            this.listadoConceptosAgregados.forEach(item => {
                total += parseFloat(item.valor) || 0;
            });
            return viewFormatNumber(total);
        },

        calcularValor() {
            if (this.detalle.valorOriginal && this.detalle.cantidad) {
                this.detalle.valor = this.detalle.valorOriginal * this.detalle.cantidad;
                this.detalle.valorFormateado = this.formatNumber(this.detalle.valor);
            }
        },

        getBotones() {
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        formatInputNumber(conFormatoPath, sinFormatoPath) {
            // Soporta rutas con punto, p.ej. "formOtroCobro.otroCobroValorFormat"
            const getNested = (obj, path) => {
                return path.split('.').reduce((acc, key) => (acc && acc[key] !== undefined) ? acc[key] : undefined, obj);
            };
            const setNested = (obj, path, value) => {
                const keys = path.split('.');
                const last = keys.pop();
                const parent = keys.reduce((acc, key) => {
                    if (!acc[key]) acc[key] = {};
                    return acc[key];
                }, obj);
                parent[last] = value;
            };

            const currentValue = getNested(this, conFormatoPath) || '';
            const formatted = formatNumber(currentValue);
            setNested(this, conFormatoPath, formatted);

            const raw = (formatted && typeof formatted === 'string') ? formatted.replace(/[^0-9.]/g, "") : "";
            setNested(this, sinFormatoPath, raw);
        },

        exportData(type) {
            if (type === "excel") {
                // Usa el helper genérico exportarPost() para enviar los filtros actuales por POST
                exportarPost(base_url + "/Tesoreria/Ingresos/OtrosRecaudos/excelBuscar", {
                    search_consecutivo: this.searchConsecutivo,
                    search_tercero: this.searchTercero,
                    search_estado: this.searchEstado,
                    search_fecha_ini: this.searchFechaIni,
                    search_fecha_fin: this.searchFechaFin
                });
            }
        },

        nextItem:function(type){
            let id = this.consecutivo;
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            if(type=="next" && this.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && this.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }
            this.redireccionVer(id);
        },
    },
})
const App = Vue.createApp(app);
App.config.globalProperties.formatNumber = viewFormatNumber;
App.config.globalProperties.formatFecha = formatFecha;
App.component("estado-formulario", EstadoFormulario);
App.mount("#myapp");