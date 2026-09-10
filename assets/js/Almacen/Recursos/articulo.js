import { viewFormatNumber } from "../../utils/generales.js";
import Button from "../../Components/button.js";

const Multiselect = window["vue-multiselect"]?.default ?? window["vue-multiselect"]?.Multiselect;
const { reactive } = window.Vue;

const articuloOriginal = {
    unspsc: '',
    descripcion: '',
    unidad_medida: '',
    grupo_inventario: '',
    consecutivo: '',
};

const formBuscar = {
    searchArticulo: '',
    searchUnspsc: '',
    grupoInventario: ''
};


const app = ({
    components: {
        "app-button": Button,
        "multiselect": Multiselect,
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

            articulo: JSON.parse(JSON.stringify(articuloOriginal)),
            listUnidadesMedida: [],
            listGruposInventario: [],
            isModalUnspsc: false,
            searchUnspsc: '',
            listUnspsc: [],
            formBuscar: JSON.parse(JSON.stringify(formBuscar)),
            listadoArticulos: [],
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if (intPageVal == 3) {
            this.datosInicialesBuscar();
        } else if (intPageVal == 2) {
            this.datosInicialesCrear();
            this.datosInicialesVer();
        } else {
            this.datosInicialesCrear();
        }
    },
    computed: {
        unidadMedidaSeleccionado: {
            get() {
                return this.listUnidadesMedida.find(g => g.unidad_medida === this.articulo.unidad_medida) || null;
            },
            set(objetoSeleccionado) {
                this.articulo.unidad_medida = objetoSeleccionado ? objetoSeleccionado.unidad_medida : '';
            }
        },

        grupoInventarioSeleccionado: {
            get() {
                return this.listGruposInventario.find(g => g.codigo === this.articulo.grupo_inventario) || null;
            },
            set(objetoSeleccionado) {
                this.articulo.grupo_inventario = objetoSeleccionado ? objetoSeleccionado.codigo : '';
            }
        }
    },
    methods: {
        /* --------------------------
            MÉTODOS PARA CREAR
        --------------------------- */
        async datosInicialesCrear() 
        {
            try {
                this.isLoading = true;
                const response = await axios.post(base_url + "/Almacen/Recursos/Articulo/getDatosInicialesCrear");
                const objData = await response.data;
                this.listUnidadesMedida = objData.unidades_medida;
                this.listGruposInventario = objData.grupos_inventario;
            } catch (error) {
                this.isLoading = false;
                console.error("Error cargando datos iniciales del crear:", error);
                Swal.fire("info", "Error al cargar datos iniciales", "info");
            } finally {
                this.isLoading = false;
            }
        },

        async getCatalogoUnspsc(intPagina=1) 
        {
            try {
                this.paginaActual = intPagina;
                this.isLoading = true;
                const response = await axios.post(base_url + "/Almacen/Recursos/Articulo/getCatalogoUnspsc", {
                    search: this.searchUnspsc,
                    limite_pagina: this.selectPorPagina,
                    pagina_actual: this.paginaActual
                });
                const objData = await response.data;
                this.listUnspsc = objData.data;
                this.intInicioPagina = objData.start_page;
                this.intTotalBotones = objData.limit_page;
                this.intTotalPaginas = objData.total_pages;
                this.getBotones();
                this.isModalUnspsc = true;
            } catch (error) {
                this.isLoading = false;
                console.error("Error cargando catalogo unspsc:", error);
                Swal.fire("info", "Error al cargar catalogo unspsc", "info");
            } finally {
                this.isLoading = false;
            }
            this.isLoading = false;
        },

        async buscarDescripcionUnspsc() 
        {
            try {
                this.isLoading = true;
                const response = await axios.post(base_url + "/Almacen/Recursos/Articulo/getDescripcionUnspsc", {
                    codigo: this.articulo.unspsc
                });
                const objData = await response.data;
                if (objData.status) {
                    this.articulo.descripcion = objData.descripcion;
                } else {
                    this.articulo.descripcion = "";
                    this.articulo.unspsc = "";
                    Swal.fire("info", "Código UNPSCS no ha sido encontrado", "info");
                }
            } catch (error) {
                this.isLoading = false;
                console.error("Error buscando descripción UNSPSC:", error);
            } finally {
                this.isLoading = false;
            }
        },

        selectItem(type, data) 
        {
            if (type == 'unspsc') {
                this.articulo.unspsc = data.codigo;
                this.articulo.descripcion = data.nombre;
                this.isModalUnspsc = false;
                this.searchUnspsc = "";
            }
        },

        async getConsecutivo() 
        {
            try {
                this.isLoading = true;
                const response = await axios.post(base_url + "/Almacen/Recursos/Articulo/getConsecutivo", {
                    grupo_inventario: this.articulo.grupo_inventario
                });
                const objData = await response.data;
                this.articulo.consecutivo = objData;
            } catch (error) {
                this.isLoading = false;
                console.error("Error al traer el consecutivo:", error);
            } finally {
                this.isLoading = false;
            }
        },

        async save() {
            try {
                const result = await mostrarConfirmacionGuardado("articulo", this.articulo.descripcion, false);

                if (result.isConfirmed) {
                    this.isLoading = true;
                    const response = await axios.post(base_url + "/Almacen/Recursos/Articulo/save", {
                        articulo: this.articulo
                    });
                    const objData = await response.data;
                    if (objData.status) {
                        mostrarExitoGuardado("Articulo", "guardado");
                        setTimeout(() => {
                            this.redireccionVer(objData.cod);
                        }, 1500)
                    } else {
                        this.errores = objData.errores;
                        mostrarErrorGuardado(objData.msg);
                    }
                }
            } catch (error) {
                console.error("Error guardando artículo:", error);
                mostrarErrorGuardado();
            } finally {
                this.isLoading = false;
            }
        },  
        /* --------------------------
            MÉTODOS PARA BUSCAR
        --------------------------- */
        async datosInicialesBuscar(intPagina=1)
        {
            try {
                this.paginaActual = intPagina;
                this.isLoading = true;

                const response = await axios.post(base_url + "/Almacen/Recursos/Articulo/getAllArticulos", {
                    filtro_busqueda: this.formBuscar,
                    limite_pagina: this.selectPorPagina,
                    pagina_actual: this.paginaActual
                });
                const objData = await response.data;

                this.datosInicialesCrear();
                this.listadoArticulos = objData.data;
                this.intInicioPagina = objData.start_page;
                this.intTotalBotones = objData.limit_page;
                this.intTotalPaginas = objData.total_pages;
                this.getBotones();
            } catch (error) {
                Swal.fire("Error", "Error al cargar datos de visualizar", "error");
                console.error(error);
            } finally {
                this.isLoading = false;
            }
        },

        async update()
        {
            try {
                const result = await mostrarConfirmacionGuardado("articulo", this.articulo.descripcion, true);

                if (result.isConfirmed) {
                    this.isLoading = true;
                    const response = await axios.post(base_url + "/Almacen/Recursos/Articulo/update", {
                        articulo: this.articulo
                    });
                    const objData = await response.data;
                    if (objData.status) {
                        mostrarExitoGuardado("Articulo", "actualizado");
                    } else {
                        this.errores = objData.errores;
                        mostrarErrorGuardado(objData.msg);
                    }
                }
            } catch (error) {
                console.error("Error guardando artículo:", error);
                mostrarErrorGuardado();
            } finally {
                this.isLoading = false;
            }
        },

        /* --------------------------
            MÉTODOS PARA VISUALIZAR
        --------------------------- */
        async datosInicialesVer() 
        {
            if (this.$refs.intConsecutivo.value <= 0) {
                return false;
            }

            const codigoArticulo = this.$refs.intConsecutivo.value;
            this.isLoading = true;

            try {
                const response = await axios.post(base_url + "/Almacen/Recursos/Articulo/getDataArticulo", {
                    codigo_articulo: codigoArticulo,
                });
                const objData = await response.data;

                if (objData.status) {
                    this.articulo.unspsc = objData.data_articulo.codunspsc;
                    this.articulo.descripcion = objData.data_articulo.nombre;
                    this.articulo.unidad_medida = objData.data_articulo.unidad_medida;
                    this.articulo.grupo_inventario = codigoArticulo.substring(0, 4);
                    this.articulo.consecutivo = codigoArticulo.substring(4, 9);
                } else {
                    Swal.fire("Error", objData.msg, "error");
                }
            } catch (error) {
                Swal.fire("Error", "Error al cargar datos de visualizar", "error");
                console.error(error);
            } finally {
                this.isLoading = false;
            }
        },

        /* --------------------------
            MÉTODOS GENERALES
        --------------------------- */
        redireccionVer(id) {
            window.location.href=base_url+'/almacen/recursos/articulo/ver/'+id;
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

        async exportData(type) {
            let urlExport ="";
            const form = document.createElement("form");
            form.method ="post";
            form.target="_blank";
            if(type=="excel"){
                urlExport = base_url+"/Tesoreria/Ingresos/OtrosRecaudos/excelBuscar"
            }else if(type=="pdf"){
                // urlExport = base_url+"/ServiciosPublicos/Procesos/Usuarios/pdfBuscar"
            }

            form.action=urlExport;
            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }

            const data = {
                search_consecutivo: this.searchConsecutivo,
                search_tercero: this.searchTercero,
                search_estado: this.searchEstado
            };
            
            addField("data", JSON.stringify(data));

            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },
    },
})
const App = Vue.createApp(app);
App.config.globalProperties.formatNumber = viewFormatNumber;
App.config.globalProperties.formatFecha = formatFecha;
App.mount("#myapp");