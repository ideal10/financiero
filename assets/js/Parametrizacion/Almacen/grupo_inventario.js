import { formatNumber, viewFormatNumber } from "../../utils/generales.js";
import Button from "../../Components/button.js";

const Multiselect = window["vue-multiselect"]?.default ?? window["vue-multiselect"]?.Multiselect;
const { reactive } = window.Vue;

const formGrupoInventario = {
    codigo: '',
    nombre: '',
    concepto_contable: '',
    estado: "S"
};

const formBuscar = {
    codigo: '',
    nombre: '',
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

            grupo: JSON.parse(JSON.stringify(formGrupoInventario)),
            arrConceptosContables: [],
            listadoGruposInventario: [],
            formBuscar: JSON.parse(JSON.stringify(formBuscar)),
        };
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if (intPageVal == 3) {
            //Funcion buscar
            this.getAllGruposInventario();
        } else if (intPageVal == 2) {
            //Funcion visualizar
            this.datosInicialesCrear();
            this.datosInicialesVer();
        } else {
            //Funcion crear
            this.datosInicialesCrear();
        }
    },
    methods: {
        async datosInicialesCrear() 
        {
            try {
                this.isLoading = true;
                const response = await axios.post(base_url + "/Parametrizacion/Almacen/GrupoInventario/getDatosInicialesCrear");
                const objData = await response.data;
                this.arrConceptosContables = objData.conceptos_contables;
                this.grupo.codigo = objData.consecutivo;
            } catch (error) {
                this.isLoading = false;
                console.error("Error cargando datos iniciales del crear:", error);
                Swal.fire("info", "Error al cargar datos iniciales", "info");
            } finally {
                this.isLoading = false;
            }
        },

        async save() 
        {
            try {
                const result = await mostrarConfirmacion("guardar", "guardar");

                if (result.isConfirmed) {
                    
                    modalLoading('Guardando...');
                    const response = await axios.post(base_url + "/Parametrizacion/Almacen/GrupoInventario/save", {
                        form_grupo: this.grupo
                    });
                    const objData = await response.data;

                    if (objData.status) {
                        this.errores = [];
                        Swal.fire("Guardado", objData.msg, "success");

                        setTimeout(() => {
                            this.redireccionVer(objData.id);
                        }, 1500);
                    } else {
                        Swal.fire("Error", "Error al guardar grupo inventario", "error");
                        console.log(objData.msg);
                        this.errores = objData.errores;
                    }
                }
            } catch (error) {
                Swal.fire("info", "Error al guardar grupo inventario", "info");
                console.error("Error al guardar grupo inventario:", error);
            } finally {
                
            }
        },

        /* ------ METODOS BUSCAR ------ */
        async getAllGruposInventario(intPagina=1)
        {
            try {
                this.paginaActual = intPagina;
                this.isLoading = true;

                const response = await axios.post(base_url + "/Parametrizacion/Almacen/GrupoInventario/getAllGruposInventario", {
                    filtro_busqueda: this.formBuscar,
                    limite_pagina: this.selectPorPagina,
                    pagina_actual: this.paginaActual
                });
                const objData = await response.data;

                this.listadoGruposInventario = objData.data;
                this.intInicioPagina = objData.start_page;
                this.intTotalBotones = objData.limit_page;
                this.intTotalPaginas = objData.total_pages;
                this.getBotones();
            } catch (error) {
                Swal.fire("Error", "Error al cargar datos de grupos de inventario", "error");
                console.error(error);
            } finally {
                this.isLoading = false;
            }
        },

        /* ------ METODOS VER ------ */

        async datosInicialesVer()
        {
            if (this.$refs.intConsecutivo.value <= 0) {
                return false;
            }

            const codigo = this.$refs.intConsecutivo.value;

            try {
                this.isLoading = true;
                const response = await axios.post(base_url + "/Parametrizacion/Almacen/GrupoInventario/getDatosInicialesVer", {
                    codigo: codigo
                });
                const objData = await response.data;
                this.grupo.codigo = objData.data_grupo.codigo;
                this.grupo.nombre = objData.data_grupo.nombre;
                this.grupo.estado = objData.data_grupo.estado;
                this.grupo.concepto_contable = {
                    "codigo": objData.data_grupo.codigo_concepto,
                    "nombre": objData.data_grupo.nombre_concepto
                };
                this.arrConsecutivos = objData.consecutivos;
            } catch (error) {
                this.isLoading = false;
                console.error("Error cargando datos iniciales del ver:", error);
                Swal.fire("info", "Error al cargar datos iniciales", "info");
            } finally {
                this.isLoading = false;
            }
        },

        async update() 
        {
            try {
                const result = await mostrarConfirmacion("actualizar", "actualizar");

                if (result.isConfirmed) {
                    
                    modalLoading('Actualizando...');
                    const response = await axios.post(base_url + "/Parametrizacion/Almacen/GrupoInventario/update", {
                        form_grupo: this.grupo
                    });
                    const objData = await response.data;

                    if (objData.status) {
                        this.errores = [];
                        Swal.fire("Actualizado", objData.msg, "success");
                    } else {
                        Swal.fire("Error", "Error al guardar grupo inventario", "error");
                        console.log(objData.msg);
                        this.errores = objData.errores;
                    }
                }
            } catch (error) {
                Swal.fire("info", "Error al guardar grupo inventario", "info");
                console.error("Error al guardar grupo inventario:", error);
            } finally {
                
            }
        },
        
        async cambioEstado()
        {
            let mensaje = this.grupo.estado == 'S' ? "desactivar" : "activar";
            const estado = this.grupo.estado == 'S' ? 'N' : 'S';

            try {
                const result = await mostrarConfirmacion("cambiar el estado", mensaje);

                if (result.isConfirmed) {
                    this.isLoading = true;   
                    const response = await axios.post(base_url + "/Parametrizacion/Almacen/GrupoInventario/cambioEstado", {
                        codigo: this.grupo.codigo,
                        estado: estado
                    });
                    const objData = await response.data;

                    if (objData.status) {
                        this.errores = [];
                        Swal.fire("Cambiado de estado", objData.msg, "success");
                        this.grupo.estado = estado;
                    } else {
                        Swal.fire("Error", "Error al cambiar estado", "error");
                        console.log(objData.msg);
                        this.errores = objData.errores;
                    }
                }
            } catch (error) {
                Swal.fire("info", "Error al cambiar estado", "info");
                console.error("Error al cambiar estado:", error);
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
            window.location.href=base_url+'/parametrizacion/almacen/grupo-inventario/ver/'+id;
        },

        getBotones: function () {
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        nextItem: function (type) {
            let id = this.grupo.codigo;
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
App.mount("#myapp");
