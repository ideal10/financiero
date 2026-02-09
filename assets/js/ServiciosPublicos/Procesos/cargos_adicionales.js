import { viewFormatNumber } from "../../utils/generales.js";
import Button from "../../Components/button.js";
import MultiselectOption from "../../../Components/multiselect/multiselect_option.js";
import Multiselect from "../../../Components/multiselect/multiselect.js";

const inicialFormOtroCobro = () => ({
    otroCobroId: '',
    otroCobroNombre: '',
    otroCobroValorFormat: '',
    otroCobroValor: '',
    servicioNombre: '',
    servicioId: '',
    tipoCobro: '',
    numeroCuotas: '',
    valorCuota: '',
    valorCuotaFormat: '',
});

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

            /* Información usuario */
            formUsuario: {
                fecha: '',
                codigoUsuario: '',
                nombreUsuario: '',
                usuarioId: '',
                valorTotal: 0,
            },

            /* Modal de usuarios */
            modalUsuarios: false,
            arrUsuarios: [],
            searchUsuario: '',

            /* Modal de otros cobros */
            arrOtrosCobros: [],
            servicios: [],
            servicioId: '',
            searchOtrosCobros: '',
            modalOtrosCobros: false,

            /* Información detalle otro cobro */
            formOtroCobro: inicialFormOtroCobro(),

            /* Detalle y botones */
            listadoCargosAdicionales: [],
            arrBotones: [],

            /* Listado de otros cobros */
            listadoCargosAdicionales: [],
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if (intPageVal == 3) {
            // this.getInitialDataSearch();
            // this.getDataBuscar();
        } else if (intPageVal == 2) {
            // this.getDataVer();
        } else {
            this.datosInicialesCrear();
        }
    },
    methods: {
        /* --------------------------
            MÉTODOS PARA CREAR
        --------------------------- */
        limpiarFormulario() {
            this.formOtroCobro = inicialFormOtroCobro();
        },

        async datosInicialesCrear() {
            try {
                this.isLoading = true;
                const response = await axios.post(base_url + "/ServiciosPublicos/Procesos/CargosAdicionales/datosInicialesCrear");
                const objData = await response.data;
                this.servicios = objData;
            } catch (error) {
                this.isLoading = false;
                console.error("Error cargando datos iniciales del crear:", error);
                Swal.fire("info", "Error al cargar datos iniciales del crear", "info");
            } finally {
                this.isLoading = false;
            }
        },

        async getDataUsuarios(intPagina = 1) {
            try {
                this.isLoading = true;
                this.paginaActual = intPagina;
                const response = await axios.post(base_url + "/ServiciosPublicos/Procesos/CargosAdicionales/getDataUsuarios", {
                    search: this.searchUsuario,
                    limite_pagina: this.selectPorPagina,
                    pagina_actual: this.paginaActual
                });
                const objData = await response.data;
                this.arrUsuarios = objData.data;
                this.intInicioPagina = objData.start_page;
                this.intTotalBotones = objData.limit_page;
                this.intTotalPaginas = objData.total_pages;
                this.getBotones();
                this.modalUsuarios = true;
            } catch (error) {
                this.isLoading = false;
                console.error("Error cargando usuarios:", error);
                Swal.fire("info", "Error al cargar usuarios", "info");
            } finally {
                this.isLoading = false;
            }
        },

        async getDataOtrosCobros(intPagina = 1) {
            try {
                this.paginaActual = intPagina;
                this.isLoading = true;
                const response = await axios.post(base_url + "/ServiciosPublicos/Procesos/CargosAdicionales/getDataOtrosCobros", {
                    search: this.searchOtrosCobros,
                    servicio_id: this.servicioId,
                    limite_pagina: this.selectPorPagina,
                    pagina_actual: this.paginaActual
                });
                const objData = await response.data;
                this.arrOtrosCobros = objData.data;
                this.intInicioPagina = objData.start_page;
                this.intTotalBotones = objData.limit_page;
                this.intTotalPaginas = objData.total_pages;
                this.getBotones();
                this.modalOtrosCobros = true;
            } catch (error) {
                this.isLoading = false;
                console.error("Error cargando otros cobros:", error);
                Swal.fire("info", "Error al cargar otros cobros", "info");
            } finally {
                this.isLoading = false;
            }
        },

        selectItem(type, item) {
            if (type == 'usuario') {
                this.listadoCargosAdicionales = [];
                this.formUsuario.valorTotal = 0;
                this.formUsuario.codigoUsuario = item.cod_usuario;
                this.formUsuario.nombreUsuario = item.nombre_usuario;
                this.formUsuario.usuarioId = item.id;
                this.modalUsuarios = false;
                this.searchUsuario = "";
            } else if (type == 'otroCobro') {
                this.formOtroCobro.otroCobroNombre = item.nombre;
                this.formOtroCobro.otroCobroId = item.id,
                this.formOtroCobro.otroCobroValorFormat = formatNumber(item.valor_cobro),
                this.formOtroCobro.otroCobroValor = item.valor_cobro;
                this.formOtroCobro.servicioNombre = item.nombre_servicio;
                this.formOtroCobro.servicioId = item.servicio_id;
                this.modalOtrosCobros = false;
                this.searchOtrosCobros = "";
            }
        },

        calculaValorCuota() {
            const rawValor = String(this.formOtroCobro.otroCobroValor ?? '').replace(/[^0-9.\-]/g, '');
            const rawCuotas = String(this.formOtroCobro.numeroCuotas ?? '').replace(/[^0-9]/g, '');

            const valorOtroCobro = parseFloat(rawValor);
            const numeroCuotas = parseInt(rawCuotas, 10);

            if (!isFinite(valorOtroCobro) || valorOtroCobro <= 0 || !Number.isInteger(numeroCuotas) || numeroCuotas <= 0) {
                this.formOtroCobro.numeroCuotas = 0;
                this.formOtroCobro.valorCuota = 0;
                this.formOtroCobro.valorCuotaFormat = formatNumber(this.formOtroCobro.valorCuota);
                return false;
            }

            const valorCuota = valorOtroCobro / numeroCuotas;
            this.formOtroCobro.valorCuota = Number(valorCuota.toFixed(2));
            this.formOtroCobro.valorCuotaFormat = formatNumber(this.formOtroCobro.valorCuota);
            return true;
        },

        async agregarOtroCobroADetalle() {
            if (this.formOtroCobro.otroCobroNombre == "" || this.formOtroCobro.otroCobroValor <= 0 || this.formOtroCobro.tipoCobro == "") {
                Swal.fire("Error", "Los campos con (*) son obligatorios", "error");
                return false;
            }

            if (this.formOtroCobro.tipoCobro == 'F' && (this.formOtroCobro.numeroCuotas == 0 || this.formOtroCobro.valorCuota <= 0)) {
                Swal.fire("Error", "Si el cobro va ser financiado los campos número cuotas y valor cuota son obligatorios", "error");
                return false;
            }

            if (this.formOtroCobro.tipoCobro == 'I') {
                const response = await axios.post(base_url + "/ServiciosPublicos/Procesos/CargosAdicionales/getEstadoFactura", {
                    cliente_id: this.formUsuario.usuarioId
                });
                const objData = await response.data;

                if (objData.status) {
                    if (objData.estado_pago != 'S') {
                        Swal.fire("Error", "La factura del usuario no se encuentra pendiente de pago, no se puede seleccionar el tipo de pago inmediato", "error");
                        return false;
                    }
                } else {
                    Swal.fire("Error", objData.msg, "error");
                }
            }

            this.listadoCargosAdicionales.push({
                otro_cobro_id: this.formOtroCobro.otroCobroId,
                otro_cobro_nombre: this.formOtroCobro.otroCobroNombre,
                valor: this.formOtroCobro.otroCobroValor,
                servicio_id: this.formOtroCobro.servicioId,
                servicio_nombre: this.formOtroCobro.servicioNombre,
                tipo_cobro: this.formOtroCobro.tipoCobro,
                numero_cuotas: this.formOtroCobro.numeroCuotas != 0 ? this.formOtroCobro.numeroCuotas : 0,
                valor_cuota: this.formOtroCobro.valorCuota != 0 ? this.formOtroCobro.valorCuota : 0
            });

            this.limpiarFormulario();

            this.formUsuario.valorTotal = this.listadoCargosAdicionales.reduce((acc, item) => acc + parseFloat(item.valor), 0).toFixed(2);
        },

        eliminaOtroCobro(index) {
            this.listadoCargosAdicionales.splice(index, 1);
            this.formUsuario.valorTotal = this.listadoCargosAdicionales.reduce((acc, item) => acc + parseFloat(item.valor), 0);
            this.formUsuario.valorTotal = this.formUsuario.valorTotal.toFixed(2);
        },

        async save() {
            const vue = this;
            try {
                this.isLoading = true;
                const response = await axios.post(base_url + "/ServiciosPublicos/Procesos/CargosAdicionales/save", {
                    fecha: this.formUsuario.fecha,
                    codigo_usuario: this.formUsuario.codigoUsuario,
                    nombre_usuario: this.formUsuario.nombreUsuario,
                    usuario_id: this.formUsuario.usuarioId,
                    valor_total: this.formUsuario.valorTotal,
                    listado_cargos_adicionales: this.listadoCargosAdicionales
                });
                const objData = await response.data;

                if (objData.status) {
                    this.errores = [];
                    Swal.fire("Guardado", objData.msg, "success");

                    setTimeout(function(){
                        vue.redireccionVer(objData.id);
                    },1500);
                } else {
                    this.errores = [];
                    Swal.fire("Error", "Error al guardar cargos adicionales", "error");
                    console.error(objData.msg);
                    this.errores = objData.errores;
                    this.isLoading = false;
                }
            } catch (error) {
                this.isLoading = false;
                Swal.fire("info", "Error al guardar cargos adicionales", "info");
                console.error("Error al guardar cargos adicionales:", error);
            } finally {
                this.isLoading = false;
            }
        },

        redireccionVer(id) {
            window.location.href=base_url+'/servicios-publicos/procesos/cargo-adicional/ver/'+id;
        },

        /* --------------------------
            MÉTODOS GENERALES
        --------------------------- */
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
    },
})
const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = viewFormatNumber;
App.mount("#myapp");