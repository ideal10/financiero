import { formatNumber, viewFormatNumber } from "../../utils/generales.js";
import Button from "../../Components/button.js";
import MultiselectOption from "../../../Components/multiselect/multiselect_option.js";
import Multiselect from "../../../Components/multiselect/multiselect.js";
const { reactive } = window.Vue;

const formAcuerdo = reactive({
    busqueda: {
        numeroFactura: '',
        fechaAcuerdo: '',
        mesFactura: '',
    },

    suscriptor: {
        codigo: '',
        documento: '',
        nombre: '',
        direccion: '',
        cliente_id: '',
    },

    liquidacion: {
        valorFactura: '0',
        valorAbono: '0',
        valorAbonoFormat: '0',
        numeroCuotas: 0,
        valorCuota: '0',
        medioPago: '',
        banco: ''
    },

    soporte: {
        motivo: ''
    }
});

const formBuscar = reactive({
    codigoUsuario: '',
    tercero: '',
    numeroFactura: '',
    consecutivo: '',
    estado: '',
});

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
            
            formAcuerdo: JSON.parse(JSON.stringify(formAcuerdo)),
            bancos: [],
            cuotas: [],
            formBuscar: JSON.parse(JSON.stringify(formBuscar)),
            listadoAcuerdos: [],
            arrConsecutivos: [],
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if (intPageVal == 3) {
            this.getDataAcuerdos();
        } else if (intPageVal == 2) {
            this.getDatosInicialesVer();
        } else {
            this.getDatosInicialesCrear();
        }
    },
    methods: {
        async getDatosInicialesCrear() 
        {
            try {
                this.isLoading = true;
                const response = await axios.post(base_url + "/ServiciosPublicos/Procesos/RecaudoAnticipo/getDataCrear");
                const objData = await response.data;
                this.bancos = objData.bancos;
            } catch (error) {
                this.isLoading = false;
                console.error("Error cargando datos iniciales del crear:", error);
                Swal.fire("info", "Error al cargar datos iniciales", "info");
            } finally {
                this.isLoading = false;
            }
        },

        getDataFactura: async function () {
            this.formAcuerdo.suscriptor = JSON.parse(JSON.stringify(formAcuerdo.suscriptor));
            this.formAcuerdo.liquidacion = JSON.parse(JSON.stringify(formAcuerdo.liquidacion));
            if (this.numeroFactura == "") {
                return false;
            }

            this.isLoading = true;

            try {
                const response = await axios.post(base_url + "/ServiciosPublicos/Procesos/RecaudoDoce/getDataFactura", {
                    numero_factura: this.formAcuerdo.busqueda.numeroFactura
                });
                const objData = await response.data;

                if (objData.status) {
                    this.formAcuerdo.suscriptor.codigo = objData.data_cliente.cod_usuario;
                    this.formAcuerdo.suscriptor.documento = objData.data_cliente.documento_tercero;
                    this.formAcuerdo.suscriptor.nombre = objData.data_cliente.nombre_tercero;
                    this.formAcuerdo.suscriptor.direccion = objData.data_cliente.direccion;
                    this.formAcuerdo.suscriptor.cliente_id = objData.data_cliente.id;
                    this.formAcuerdo.liquidacion.valorFactura = objData.valor_factura;
                } else {
                    Swal.fire("Error", objData.msg, "error");
                }

                const responseData = await axios.post(base_url + "/ServiciosPublicos/Procesos/AcuerdoDoce/getMesFactura", {
                    numero_factura: this.formAcuerdo.busqueda.numeroFactura
                });
                const objDataMes = await responseData.data;
                this.formAcuerdo.busqueda.mesFactura = objDataMes.mes;
            } catch (error) {
                Swal.fire("Error", "Error al cargar datos de factura", "error");
                console.error(error);
            } finally {
                this.isLoading = false;
            }
        },

        validarValorAbono() {
            this.formAcuerdo.liquidacion.numeroCuotas = '0';
            this.formAcuerdo.liquidacion.valorCuota = '0';

            const valorAbono = parseFloat(this.formAcuerdo.liquidacion.valorAbono) || 0;
            const valorFactura = parseFloat(this.formAcuerdo.liquidacion.valorFactura) || 0;

            // Validar que no sea negativo
            if (valorAbono <= 0) {
                Swal.fire("Advertencia", "El valor abono no puede ser negativo", "warning");
                this.formAcuerdo.liquidacion.valorAbonoFormat = '0';
                this.formAcuerdo.liquidacion.valorAbono = '0';
                return false;
            }

            // Validar que no exceda el valor factura
            if (valorAbono > valorFactura) {
                Swal.fire("Advertencia", "El valor abono no puede ser mayor al valor factura", "warning");
                this.formAcuerdo.liquidacion.valorAbonoFormat = '0';
                this.formAcuerdo.liquidacion.valorAbono = '0';
                return false;
            }
        },

        async calcularValorCuota() {
            const valorFactura = parseFloat(this.formAcuerdo.liquidacion.valorFactura) || 0;
            const valorAbono = parseFloat(this.formAcuerdo.liquidacion.valorAbono) || 0;
            const numeroCuotas = parseInt(this.formAcuerdo.liquidacion.numeroCuotas) || 1;

            // Validar que no hay división por cero
            if (numeroCuotas <= 0) {
                this.formAcuerdo.liquidacion.valorCuota = '0';
                this.cuotas = [];
                return;
            }

            // Calcular: (Valor factura - Valor abono) / Número de cuotas
            const saldoPendiente = valorFactura - valorAbono;
            const valorCuota = saldoPendiente / numeroCuotas;

            // Validar que la cuota no sea negativa
            if (valorCuota < 0) {
                Swal.fire("Advertencia", "El valor de la cuota no puede ser negativo", "warning");
                this.formAcuerdo.liquidacion.valorCuota = '0';
                this.cuotas = [];
                return;
            }

            // Redondear a 2 decimales
            const valorCuotaRedondeado = Math.round(valorCuota * 100) / 100;

            // Formatear y asignar
            this.formAcuerdo.liquidacion.valorCuota = valorCuotaRedondeado;

            // Generar tabla de cuotas proyectadas
            this.cuotas = [];
            const mesesNombres = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
            const mesesMapeo = {
                'ENERO': 1, 'Enero': 1,
                'FEBRERO': 2, 'Febrero': 2,
                'MARZO': 3, 'Marzo': 3,
                'ABRIL': 4, 'Abril': 4,
                'MAYO': 5, 'Mayo': 5,
                'JUNIO': 6, 'Junio': 6,
                'JULIO': 7, 'Julio': 7,
                'AGOSTO': 8, 'Agosto': 8,
                'SEPTIEMBRE': 9, 'Septiembre': 9,
                'OCTUBRE': 10, 'Octubre': 10,
                'NOVIEMBRE': 11, 'Noviembre': 11,
                'DICIEMBRE': 12, 'Diciembre': 12
            };
            
            // Obtener el número del mes de factura (desde el nombre)
            let mesFacultaNum = mesesMapeo[this.formAcuerdo.busqueda.mesFactura] || 1;
            
            // Iniciar cuotas desde el mes siguiente al de la factura
            for (let i = 1; i <= numeroCuotas; i++) {
                const mesProyectado = ((mesFacultaNum + i - 1) % 12) + 1;
                const mesNombre = mesesNombres[mesProyectado - 1];
                
                this.cuotas.push({
                    numero: i,
                    mes: mesNombre,
                    valor: formatNumber(valorCuotaRedondeado.toString())
                });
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
                try {
                        this.isLoading = true;
                    const response = await axios.post(base_url + "/ServiciosPublicos/Procesos/AcuerdoDoce/save", {
                        form_acuerdo: this.formAcuerdo
                    });
                    const objData = await response.data;
                    if (objData.status) {
                        this.errores = [];
                        Swal.fire("éxito", "Acuerdo guardado correctamente", "success");
                        this.redireccionVer(objData.id);
                    } else {
                        this.errores = objData.errores;
                        Swal.fire("error", objData.mensaje || "Error al guardar el acuerdo de pago", "error");
                    }
                } catch (error) {
                    this.errores = [];
                    console.error("Error guardando acuerdo de pago:", error);
                    Swal.fire("error", "Error al guardar el acuerdo de pago", "error");
                } finally {
                    this.isLoading = false;
                }
            }
        },  

        async getDataAcuerdos(intPagina = 1) {
            try {
                this.isLoading = true;
                this.paginaActual = intPagina;
                const response = await axios.post(base_url + "/ServiciosPublicos/Procesos/AcuerdoDoce/getAcuerdos", {
                    filtro_busqueda: this.formBuscar,
                    limite_pagina: this.selectPorPagina,
                    pagina_actual: this.paginaActual
                });
                const objData = await response.data;
                this.listadoAcuerdos = objData.data;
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

        async anularAcuerdo(consecutivo, numeroFactura, index) {
            const result = await mostrarConfirmacion("anular", "anular");

            if (result.isConfirmed) {
                const response = await axios.post(base_url + "/ServiciosPublicos/Procesos/AcuerdoDoce/anular", {
                    consecutivo: consecutivo,
                    numero_factura: numeroFactura
                });
                const objData = await response.data;

                if(objData.status) {
                    Swal.fire("Actualizado",objData.msg,"success");
                    this.listadoAcuerdos[index].estado = 'N';
                } else {
                    Swal.fire("Error",objData.msg,"error");
                }
            }
        },

        async getDatosInicialesVer() {
            if (this.$refs.intConsecutivo.value <= 0) {
                return false;
            }

            this.consecutivo = this.$refs.intConsecutivo.value;
            this.isLoading = true;

            try {
                const response = await axios.post(base_url + "/ServiciosPublicos/Procesos/AcuerdoDoce/getVerAcuerdo", {
                    consecutivo: this.consecutivo
                });
                const objData = await response.data;

                if (objData.status) {
                    await this.getDatosInicialesCrear();
                    this.formAcuerdo.busqueda.fechaAcuerdo = objData.data.fecha;
                    this.formAcuerdo.busqueda.numeroFactura = objData.data.numero_factura;
                    this.formAcuerdo.busqueda.mesFactura = objData.mes;
                    this.formAcuerdo.suscriptor.codigo = objData.data.cod_usuario;
                    this.formAcuerdo.suscriptor.documento = objData.data.cedulanit;
                    this.formAcuerdo.suscriptor.nombre = objData.data.nombre;
                    this.formAcuerdo.suscriptor.direccion = objData.data.direccion;
                    this.formAcuerdo.liquidacion.valorFactura = objData.data.valor_inicial;
                    this.formAcuerdo.liquidacion.valorAbono = objData.data.valor_abono;
                    this.formAcuerdo.liquidacion.numeroCuotas = objData.data.cuotas_inicial;
                    this.formAcuerdo.liquidacion.medioPago = objData.data.medio_pago;
                    this.formAcuerdo.liquidacion.banco = objData.data.cuenta;
                    this.formAcuerdo.soporte.motivo = objData.data.motivo;
                    this.arrConsecutivos = objData.consecutivos;
                    this.calcularValorCuota();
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
            window.location.href = base_url + '/servicios-publicos/procesos/acuerdo-doce/ver/' + id;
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

        async exportData(type) {
            let urlExport = "";
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            if (type == "excel") {
                urlExport = base_url + "/ServiciosPublicos/Procesos/AcuerdoDoce/excelBuscar"
            } else if (type == "pdf") {
                urlExport = base_url + "/ServiciosPublicos/Procesos/AcuerdoDoce/pdfVer"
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
                    consecutivo: this.consecutivo,
                    fecha_acuerdo: this.formAcuerdo.busqueda.fechaAcuerdo,
                    numero_factura: this.formAcuerdo.busqueda.numeroFactura,
                    codigo_usuario: this.formAcuerdo.suscriptor.codigo,
                    documento_tercero: this.formAcuerdo.suscriptor.documento,
                    nombre_tercero: this.formAcuerdo.suscriptor.nombre,
                    direccion: this.formAcuerdo.suscriptor.direccion,
                    valor_factura: parseFloat(this.formAcuerdo.liquidacion.valorFactura),
                    valor_abono: parseFloat(this.formAcuerdo.liquidacion.valorAbono),
                    numero_cuotas: parseFloat(this.formAcuerdo.liquidacion.numeroCuotas),
                    valor_cuota: parseFloat(this.formAcuerdo.liquidacion.valorCuota),
                    medio_pago: this.formAcuerdo.liquidacion.medioPago,
                    banco: this.formAcuerdo.liquidacion.banco,
                    concepto: this.formAcuerdo.soporte.motivo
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