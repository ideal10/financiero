import { viewFormatNumber } from "../../utils/generales.js";
import Button from "../../Components/button.js";
import MultiselectOption from "../../../Components/multiselect/multiselect_option.js";
import Multiselect from "../../../Components/multiselect/multiselect.js";
const app = ({
    components: {
        "boton": Button,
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
            /* Crear */
            fechaRecaudo: '',
            numeroFactura: '',
            codigoUsuario: '',
            valorPago: '0',
            clienteId: '',
            documentoTercero: '',
            nombreTercero: '',
            direccionUsuario: '',
            medioPago: '',
            banco: '',
            arrBancos: [],
            conceptoPago: '',
            /* Vista */
            intCodigo: '',
            arrConsecutivos: [],
            /* Buscar */
            formBuscar: {
                codigoUsuario: '',
                tercero: '',
                numeroFactura: '',
                consecutivoRecaudo: '',
                estadoFactura: ''
            },
            listadoRecaudos: [],
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if (intPageVal == 3) {
            this.getDataRecaudosFactura();
        } else if (intPageVal == 2) {
            this.getDatosInicialesVer();
        } else {
            this.getDatosInicialesCrear();
        }
    },
    methods: {
        getDatosInicialesCrear: async function () {
            this.isLoading = true;

            try {
                const response = await axios.post(base_url + "/ServiciosPublicos/Procesos/RecaudoAnticipo/getDataCrear");
                const objData = await response.data;
                this.arrBancos = objData.bancos;
            } catch (error) {
                Swal.fire("Error", "Error al cargar datos inicial del crear", "error");
                console.error(error);
            } finally {
                this.isLoading = false;
            }
        },

        getDataFactura: async function () {
            if (this.numeroFactura == "") {
                return false;
            }

            this.isLoading = true;

            try {
                const response = await axios.post(base_url + "/ServiciosPublicos/Procesos/RecaudoDoce/getDataFactura", {
                    numero_factura: this.numeroFactura
                });
                const objData = await response.data;

                if (objData.status) {
                    this.codigoUsuario = objData.data_cliente.cod_usuario;
                    this.valorPago = objData.valor_factura;
                    this.documentoTercero = objData.data_cliente.documento_tercero;
                    this.nombreTercero = objData.data_cliente.nombre_tercero;
                    this.direccionUsuario = objData.data_cliente.direccion;
                    this.clienteId = objData.data_cliente.id;
                } else {
                    Swal.fire("Error", objData.msg, "error");
                }
            } catch (error) {
                Swal.fire("Error", "Error al cargar datos de factura", "error");
                console.error(error);
            } finally {
                this.isLoading = false;
            }
        },

        async save() {
            if (this.medioPago == "banco" && this.banco == "") {
                Swal.fire("Error", "La cuenta de banco es obligatoria", "error");
                return false;
            }
            const vue = this;
            const result = await mostrarConfirmacion("guardar", "guardar");

            if (result.isConfirmed) {
                this.isLoading = false;

                try {
                    const response = await axios.post(base_url + "/ServiciosPublicos/Procesos/RecaudoDoce/save", {
                        numero_factura: this.numeroFactura,
                        cliente_id: this.clienteId,
                        medio_pago: this.medioPago,
                        numero_cuenta: this.banco,
                        concepto: this.conceptoPago,
                        fecha: this.fechaRecaudo,
                        valor_pago: this.valorPago,
                        documento: this.documentoTercero,
                        nombre: this.nombreTercero,
                        codigo_usuario: this.codigoUsuario
                    });
                    const objData = await response.data;

                    if (objData.status) {
                        this.errores = [];
                        Swal.fire("Guardado", objData.msg, "success");
                        setTimeout(function () {
                            vue.redireccionVer(objData.id);
                        }, 1500);
                    } else {
                        Swal.fire("Error", objData.msg, "error");
                        this.errores = objData.errores;
                    }
                } catch (error) {
                    Swal.fire("Error", "Error al guardar recaudo", "error");
                    console.error(error);
                } finally {
                    this.isLoading = false;
                }
            }
        },

        async getDataRecaudosFactura(intPagina = 1) {
            try {
                this.isLoading = true;
                this.paginaActual = intPagina;
                const response = await axios.post(base_url + "/ServiciosPublicos/Procesos/RecaudoDoce/getRecaudosFacturas", {
                    filtro_busqueda: this.formBuscar,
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
                console.error("Error cargando recaudos de factura:", error);
                Swal.fire("info", "Error al cargar recaudos de factura", "info");
            } finally {
                this.isLoading = false;
            }
        },

        async anularRecaudo(consecutivo, numeroFactura, index) {
            const result = await mostrarConfirmacion("anular", "anular");

            if (result.isConfirmed) {
                const response = await axios.post(base_url + "/ServiciosPublicos/Procesos/RecaudoDoce/anularRecaudo", {
                    consecutivo: consecutivo,
                    numero_factura: numeroFactura
                });
                const objData = await response.data;

                if(objData.status) {
                    Swal.fire("Actualizado",objData.msg,"success");
                    this.listadoRecaudos[index].estado = 'N';
                } else {
                    Swal.fire("Error",objData.msg,"error");
                }
            }
        },

        async getDatosInicialesVer() {
            if (this.$refs.intConsecutivo.value <= 0) {
                return false;
            }

            this.intCodigo = this.$refs.intConsecutivo.value;
            this.isLoading = true;

            try {
                const response = await axios.post(base_url + "/ServiciosPublicos/Procesos/RecaudoDoce/getDatosInicialesVer", {
                    consecutivo: this.intCodigo
                });
                const objData = await response.data;

                if (objData.status) {
                    await this.getDatosInicialesCrear();
                    this.fechaRecaudo = objData.data_recaudo.fecha;
                    this.numeroFactura = objData.data_recaudo.numero_factura;
                    this.codigoUsuario = objData.data_recaudo.cod_usuario;
                    this.valorPago = objData.data_recaudo.valor_pago;
                    this.documentoTercero = objData.data_recaudo.cedulanit;
                    this.nombreTercero = objData.data_recaudo.nombre;
                    this.direccionUsuario = objData.data_recaudo.direccion;
                    this.medioPago = objData.data_recaudo.medio_pago;
                    this.banco = objData.data_recaudo.numero_cuenta;
                    this.conceptoPago = objData.data_recaudo.concepto;
                    this.arrConsecutivos = objData.consecutivos;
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
            window.location.href = base_url + '/servicios-publicos/procesos/recaudo-doce/ver/' + id;
        },

        getBotones: function () {
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        nextItem: function (type) {
            let id = this.intCodigo;
            let index = this.arrConsecutivos.findIndex(function (e) { return e.id == id });
            if (type == "next" && this.arrConsecutivos[++index]) {
                id = this.arrConsecutivos[index++].id;
            } else if (type == "prev" && this.arrConsecutivos[--index]) {
                id = this.arrConsecutivos[index--].id;
            }
            this.redireccionVer(id);
        },

        async exportData(type) {
            let urlExport = "";
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            if (type == "excel") {
                urlExport = base_url + "/ServiciosPublicos/Procesos/RecaudoDoce/excelBuscar"
            } else if (type == "pdf") {
                urlExport = base_url + "/ServiciosPublicos/Procesos/RecaudoDoce/pdfVer"
            }

            form.action = urlExport;
            function addField(name, value) {
                const input = document.createElement("input");
                input.type = "hidden";
                input.name = name;
                input.value = value;
                form.appendChild(input);
            }

            if (type == "excel") {
                addField("filtro_busqueda", JSON.stringify(this.formBuscar));
                addField("limite_pagina", this.selectPorPagina);
                addField("pagina_actual", this.paginaActual);

            } else if (type == "pdf") {
                const data = {
                    consecutivo: this.intCodigo,
                    fecha_recaudo: this.fechaRecaudo,
                    numero_factura: this.numeroFactura,
                    codigo_usuario: this.codigoUsuario,
                    valor_pago: parseFloat(this.valorPago),
                    documento_tercero: this.documentoTercero,
                    nombre_tercero: this.nombreTercero,
                    direccion: this.direccionUsuario,
                    medio_pago: this.medioPago,
                    banco: this.banco,
                    concepto: this.conceptoPago
                };

                addField("data", JSON.stringify(data));
            }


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