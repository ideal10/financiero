const URL = "presupuesto_ccpet/registroContrato/controllers/registro_controller.php";
// const URLEXCEL = "";carguePaa_functions
const URLPDF = "presupuesto_ccpet/registroContrato/controllers/registroExport_controller.php";
const URLMINUTA = "presupuesto_ccpet/registroContrato/controllers/registroMinuta_controller.php";
const URL_ACTA_INICIO = "presupuesto_ccpet/registroContrato/controllers/registroActaInicio_controller.php";
const URL_FORMATO_CARGUE_INVENTARIO = "presupuesto_ccpet/registroContrato/controllers/registro_formato_cargue_inventario.php";

const inicialFormArticulo = () => ({
    codigoArticulo: '',
    nombreArticulo: '',
    unidadMedida: '',
    cantidad: '',
    valorUnitario: '',
    valorUnitarioFormat: '',
    subTotal: '',
});

var app = new Vue({
    el: "#myapp",
    data() {
        return {
            /* general */
            isLoading: false,
            txtSearch: '',
            id: 0,
            tabs: '1',

            fecha: new Date().toISOString().split("T")[0],
            strFechaInicio: new Date().toISOString().split("T")[0],
            strFechaTerminacion: "",
            codCdp: '',
            objeto: '',
            valor: '',
            valorFormat: '',
            valorEstimado: '',
            tipoDocumento: '',
            codPaa: '',
            nombreModalidad: '',
            numero_acto: '',
            fecha_acto: '',
            tipoContrato: '',
            numeroContrato: '',
            duracion: 0,
            duracion_dias: 0,
            garantias: '',
            terceroDoc: '',
            terceroName: '',
            formaPago: '',
            strSecopCodigo: "",
            strSecopUrl: "",
            isAdicion: false,
            isAdicionContrato: false,
            isReserva: false,
            isModalContratos: false,
            codContratoAdicion: '',
            objContratoAdicion: {},
            objAdicion: {
                consvigencia: "",
                objeto: "",
                bpim: "",
                nombre_area: "",
                valor_format: "",
                valor: 0,
                meses: 0,
                dias: 0,
            },
            arrAdiciones: [],
            objDocumentos: {
                precontractual: {
                    certificado_plan_compras: "",
                    certificado_banco_proyectos: "",
                    certificado_disponibilidad: "",
                    estudio_sector: "",
                    estudio_previo: "",
                    matriz_riesgos: "",
                    otro: "",
                },
                contractual: {
                    pliego_condiciones: "",
                    resolucion_adjudicacion: "",
                    contrato: "",
                    designacion_interventoria: "",
                    otro: "",
                },
                postcontractual: {
                    aprobacion: "",
                    acta_inicio: "",
                    informes: "",
                    modificaciones: "",
                    acta_terminacion: "",
                    acta_liquidacion: "",
                },
            },
            intTotalAdiciones: 0,
            pdfCompras: "",
            pdfProyectos: "",
            pdfDisponibilidad: "",
            pdfSector: "",
            pdfPrevio: "",
            pdfMatriz: "",
            pdfOtro: "",
            pdfPliego: "",
            pdfResolucion: "",
            pdfContrato: "",
            pdfDesignacion: "",
            pdfOtroContractual: "",
            pdfAprobacion: "",
            pdfActaInicio: "",
            pdfInformes: "",
            pdfModificaciones: "",
            pdfActaTerminacion: "",
            pdfActaLiquidacion: "",

            /* Filtro y modales */
            isModalCdp: false,
            isModalTercero: false,
            arrAreas: [],
            selectArea: 0,
            strBuscar: "",
            strFechaInicial: new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
            strFechaFinal: new Date().toISOString().split("T")[0],
            strCdp: "",
            intTipoCdp: 1,
            intSolicitud: "",


            /* items */
            descripcion: '',
            unidadMedida: '',
            cantidad: '',
            valorUnitario: '',
            valorUnitarioFormat: '',
            subTotal: '',
            totalItems: '',
            arrayItems: [],

            /* bancos */
            numCuentaBanco: '',
            bancos: [], bancosCopy: [],
            modalBanco: false,
            txtSearchBanco: '',

            /* pagina buscar */
            arrSearch: [], arrSearchCopy: [],
            txtConsecutivo: '',
            txtCdp: '',
            txtContrato: '',
            txtCodigoSecop: '',
            txtTercero: '',
            txtObjeto: '',
            selectEsAdicion: '',

            /* pagina visualizar */
            consecutivo: '',
            arrConsecutivos: [],
            estado: '',

            //Paginación
            intPagina: 1,
            intInicioPagina: 1,
            intTotalPaginas: 1,
            intTotalBotones: 1,
            intTotalResultados: 0,
            selectPorPagina: 25,
            arrData: [],
            arrBotones: [],

            //informacion minuta
            tipoDoc: '',
            expedida: '',
            tipoCuentaBanco: '',
            numero_cuenta: '',
            banco: '',
            direccion: '',
            telefono: '',
            email: '',
            infoRubro: '',
            fechaCdp: '',

            tiposDeContrato: [
                { value: 1, text: "Obra" },
                { value: 2, text: "Consultora servicio" },
                { value: 3, text: "Suministro y/o compraventa" },
                { value: 4, text: "Prestacion de servicios profesionales" },
                { value: 5, text: "Otro" },
                { value: 6, text: "Prestacion de servicios de apoyo a la gestión" },
            ],
            tipoContratoGobernacion: 1,
            tipoContratoSecop: 4,
            tipoTercero: 0,
            objCesionTercero: {
                cedulanit: "",
                nombre: "",
            },

            arrContratosGobernacion: [],
            arrContratosSecop: [],
            supervisor: '',
            supervisorName: '',
            isModalSupervisor: false,
            codArea: '',

            /* Informacion de almacen */
            ingresaAlmacen: 'N',

            listArticulos: [],
            searchArticulo: '',
            searchUnspsc: '',
            isModalArticulo: false,

            formArticulo: inicialFormArticulo(),

            inputFile: "",
            listArticulosAgregados: [],
            valorTotalArticulos: '',
        }
    },
    mounted() {
        this.intPageVal = this.$refs.pageType.value;

        if (this.intPageVal == 1) {
            this.get();
        } else if (this.intPageVal == 2) {
            this.getSearch();
        } else if (this.intPageVal == 3) {
            this.getVisualizar();
        }
    },
    methods: {
        storageUrl: (...args) => window.storageUrl(...args),
        calcularFechaFinal: function () {
            const mes = parseFloat(this.duracion);
            const dias = parseFloat(this.duracion_dias);
            //Fecha actual
            const fechaActual = new Date(this.strFechaInicio);

            // Se calcula el mes y dias cuandos e ingresa el mes de forma decimal, por ejemplo: 6.5 = 6 meses y 0.5 dias
            const meses = Math.floor(mes);
            const mesFraccionado = mes - meses;

            // Se crea la nueva fecha
            const fechaConMeses = new Date(fechaActual);
            fechaConMeses.setMonth(fechaConMeses.getMonth() + meses);

            // Se calcula los dias ingresados con los dias adicionales
            const diasAdicionales = Math.round(mesFraccionado * 30.44) + parseFloat(dias); // 30.44 es el promedio de dias por mes

            // Add the days
            const fechaFinal = new Date(fechaConMeses);
            fechaFinal.setDate(fechaFinal.getDate() + diasAdicionales - 1);
            this.strFechaTerminacion = fechaFinal.toISOString().split("T")[0];
        },
        /* metodos para traer información */
        async get() {
            const formData = new FormData();
            formData.append("action", "get");
            this.isLoading = true;
            const response = await fetch(URL, { method: "POST", body: formData });
            const objData = await response.json();
            this.cdps = this.cdpsCopy = objData.cdps;
            this.arrAreas = objData.areas;
            this.arrContratosSecop = objData.contratos_secop;
            this.arrContratosGobernacion = objData.contratos_gobernacion;
            this.isLoading = false;
        },

        async getSearch(intPagina = 1, tipoBusqueda = "buscar", inputBusqueda = "") {
            let strBuscar = inputBusqueda != "" ? inputBusqueda : (this.strBuscar != "") ? this.strBuscar : this.txtObjeto;
            this.intPagina = intPagina;
            const formData = new FormData();
            formData.append("paginas", this.selectPorPagina);
            formData.append("pagina", this.intPagina);
            formData.append("codigo", this.txtConsecutivo);
            formData.append("cdp", this.txtCdp);
            formData.append("contrato", this.txtContrato);
            formData.append("codigo_secop", this.txtCodigoSecop);
            formData.append("tercero", this.txtTercero);
            formData.append("buscar", strBuscar);
            formData.append("tipo_busqueda", tipoBusqueda);
            formData.append("area", this.selectArea);
            formData.append("fecha_inicial", this.strFechaInicial);
            formData.append("fecha_final", this.strFechaFinal);
            formData.append("es_adicion", this.selectEsAdicion);
            formData.append("action", "getSearch");
            this.isLoading = true;
            const response = await fetch(URL, { method: "POST", body: formData });
            const objData = await response.json();
            this.isLoading = false;

            this.intInicioPagina = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.intTotalResultados = objData.total_records;
            this.arrData = objData.data;

            if (tipoBusqueda == "terceros" && inputBusqueda != "") {
                if (this.arrData.length > 0) {
                    console.log(this.arrData);
                    let data = this.arrData[0];
                    this.terceroDoc = data.cedulanit;
                    this.terceroName = data.nombre;
                }
            } else if (tipoBusqueda == "cdp" && inputBusqueda != "") {
                if (this.arrData.length > 0) {
                    let data = this.arrData[0];
                    if (this.intTipoCdp == 1) {
                        this.codCdp = data.consvigencia;
                        this.objeto = data.objeto;
                        this.valor = data.valor;
                        this.valorFormat = this.formatNumber(data.valor);
                        this.valorEstimado = data.valor;
                        this.getDataSolicitud(data.consvigencia);
                    } else {
                        this.objAdicion = data;
                    }
                }
            } else if (tipoBusqueda == "supervisor" && inputBusqueda != "") {
                if (this.arrData.length > 0) {
                    let data = this.arrData[0];
                    this.supervisor = data.cedulanit;
                    this.supervisorName = data.nombre;
                    this.buscarAreaSupervisor();
                }
            }
            this.getBotones();
        },
        getBotones: function () {
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },
        async getVisualizar() {
            await this.get();
            this.id = new URLSearchParams(window.location.search).get('id');
            const formData = new FormData();
            formData.append("action", "visualizar");
            formData.append("id", this.id);
            const response = await fetch(URL, { method: "POST", body: formData });
            const objData = await response.json();
            this.consecutivo = objData.arrCab.consecutivo;
            this.tipoContratoSecop = objData.arrCab.tipo_secop;
            this.tipoContratoGobernacion = objData.arrCab.tipo_contrato_gobernacion;
            this.fecha = objData.arrCab.fecha;
            this.strFechaInicio = objData.arrCab.fecha_inicio;
            this.strFechaTerminacion = objData.arrCab.fecha_terminacion;
            this.codCdp = objData.arrCab.cdp;
            this.intSolicitud = objData.arrCab.id_solicitud;
            this.tipoDocumento = objData.arrCab.tipo_documento;
            this.tipoContrato = objData.arrCab.tipo_contrato;
            this.numeroContrato = objData.arrCab.contrato;
            this.numero_acto = objData.arrCab.numero_acto;
            this.fecha_acto = objData.arrCab.fecha_acto;
            this.objeto = objData.arrCab.objeto;
            this.terceroDoc = objData.arrCab.tercero;
            this.tipoDoc = objData.arrCab.tipodoc;
            this.expedida = objData.arrCab.municipio + ", " + objData.arrCab.departamento;
            this.tipoCuentaBanco = objData.arrCab.tipo_cuenta;
            this.numero_cuenta = objData.arrCab.numero_cuenta;
            this.banco = objData.arrCab.banco;
            this.direccion = objData.arrCab.direccion;
            this.telefono = objData.arrCab.telefono;
            this.email = objData.arrCab.email;
            this.infoRubro = objData.arrCab.info_rubro;
            this.fechaCdp = objData.arrCab.fecha_cdp;
            this.terceroName = objData.arrCab.nombre_tercero;
            this.numCuentaBanco = objData.arrCab.cuenta_banco;
            this.codPaa = objData.arrCab.codigo_paa;
            this.nombreModalidad = objData.arrCab.nombre_modalidad;
            this.valorFormat = objData.arrCab.valor;
            this.valor = objData.arrCab.valor;
            this.duracion = objData.arrCab.plazo;
            this.duracion_dias = objData.arrCab.plazo_dias;
            this.garantias = objData.arrCab.garantias;
            this.formaPago = objData.arrCab.forma_pago;
            this.estado = objData.arrCab.estado;
            this.strSecopCodigo = objData.arrCab.secop_codigo;
            this.strSecopUrl = objData.arrCab.secop_url;
            this.ingresaAlmacen = objData.arrCab.ingresa_almacen;
            this.isAdicion = objData.arrCab.es_adicion == 0 ? false : true;
            this.isAdicionContrato = objData.arrCab.es_adicion == 0 ? false : true;
            this.isReserva = objData.arrCab.es_reserva == 1 ? true : false;
            this.codContratoAdicion = objData.arrCab.codigo_principal || '';
            this.objContratoAdicion = {
                id: objData.arrCab.registro_id_principal || 0,
                codigo: objData.arrCab.codigo_principal || ''
            };
            if (objData.arrArticulos !== undefined) { this.arrayItems = objData.arrDet || []; this.listArticulosAgregados = objData.arrArticulos || []; } else if (this.ingresaAlmacen == 'N') this.arrayItems = objData.arrDet;
            else this.listArticulosAgregados = objData.arrDet;
            this.arrAdiciones = objData.arrAdiciones;
            this.intTotalAdiciones = this.arrAdiciones.reduce((acc, item) => acc + parseFloat(item.valor), 0);
            if (this.tabs == '5' && (this.isAdicionContrato || this.arrAdiciones.length == 0)) {
                this.tabs = '1';
            }
            this.totalItems = this.arrayItems.reduce((acc, item) => acc + parseFloat(item.subtotal), 0);
            this.valorTotalArticulos = this.listArticulosAgregados.reduce((acc, item) => acc + parseFloat(item.subtotal), 0);
            this.arrConsecutivos = objData.arrIds;
            this.objDocumentos = objData.arrDocumentos;
            this.formatInputNumber('valorFormat', 'valor');
            this.supervisor = objData.arrCab.supervisor;
            this.supervisorName = objData.arrCab.nombre_supervisor;
            this.codArea = objData.arrCab.codAreaSupervisor.nombre_area;
            this.objCesionTercero = {
                cedulanit: objData.arrCab.cesion_contrato,
                nombre: objData.arrCab.nombre_cesion
            }
            /* this.tipoContrato = objData.arrCab.tipo_contrato;
            this.tipoDocumento = objData.arrCab.tipo_documento; */
        },

        viewContrato() {
            if (this.strSecopUrl == "") {
                Swal.fire("Atención!", "La URL del contrato no se encuentra cargado, preguntar a la persona de registro de contratos", "warning");
                return false;
            }

            window.open(this.strSecopUrl, '_blank').focus();
        },

        viewCrearArticulo() {
            let urlCrearArticulo = "almacen/recursos/articulo/crear";
            window.open(urlCrearArticulo, '_blank').focus();
        },

        async getDataSolicitud(codCdp) {
            const formData = new FormData();
            formData.append("action", "dataSolicitud");
            formData.append("codCdp", codCdp);
            const response = await fetch(URL, { method: "POST", body: formData });
            const objData = await response.json();
            this.tipoDocumento = objData.dataSolicitud.tipo_documento;
            this.tipoContrato = objData.dataSolicitud.tipo_contrato;
            this.codPaa = objData.dataSolicitud.codigo_paa;
            this.nombreModalidad = objData.dataSolicitud.nombre_modalidad
            this.numero_acto = objData.dataSolicitud.numero_acto;
            this.fecha_acto = objData.dataSolicitud.fecha_acto;
            this.duracion = objData.dataSolicitud.duracion;
            this.intSolicitud = objData.dataSolicitud.id;
            this.calcularFechaFinal();
        },

        async getBancos() {
            if (this.terceroDoc == "") {
                Swal.fire("Atención", "Por favor, selecciona un tercero para visualizar los bancos disponibles.", "warning");
                return false;
            }
            const formData = new FormData();
            formData.append("action", "bancos");
            formData.append("documento", this.terceroDoc);
            const response = await fetch(URL, { method: "POST", body: formData });
            const objData = await response.json();
            this.bancos = this.bancosCopy = objData.bancos;
        },

        /* metodos para procesar información */
        deployModal(type = "") {
            if (type == "bancos") {
                this.getBancos();
                this.modalBanco = true;
            } else if (type == "contratos") {
                if (this.codCdp == "") {
                    Swal.fire("Atención", "Por favor, selecciona primero el CDP antes de elegir el contrato principal.", "warning");
                    return false;
                }
                this.strBuscar = "";
                this.isModalContratos = true;
                this.getSearch(1, "contratos");
            }
        },

        async filter(type = "") {
            if (type == "area") {
                if (this.selectArea != 0) {
                    this.cdps = [...this.cdpsCopy.filter((e) => { return e.area == app.selectArea })];
                } else {
                    this.cdps = this.cdpsCopy;
                }

            } else if (type == "modalCdpTxt") {
                let search = this.txtSearch.toLowerCase();
                this.cdps = [...this.cdpsCopy.filter(e => e.consvigencia.toLowerCase().includes(search) || e.bpim.toLowerCase().includes(search) || e.objeto.toLowerCase().includes(search))];
            } else if (type == "isModalTerceroTxt") {

                /* const formData = new FormData();
                formData.append("action","searchTerceros");
                formData.append("tercero",this.txtSearch.toLowerCase());
                const response = await fetch(URL,{method:"POST",body:formData});
                const objData = await response.json();
                this.terceros = objData.terceros; */
                let search = this.txtSearch.toLowerCase();
                this.terceros = [...this.tercerosCopy.filter(e => e.cedulanit.toLowerCase().includes(search) || e.nombre.toLowerCase().includes(search))];
            } else if (type == "modalBancoTxt") {
                let search = this.txtSearchBanco.toLowerCase();
                this.bancos = [...this.bancosCopy.filter(e => e.numero_cuenta.toLowerCase().includes(search) || e.tipo_cuenta.toLowerCase().includes(search))];
            }
        },

        filterByDate() {
            if (this.fechaIni == "" || this.fechaFin == "") {
                this.cdps = this.cdpsCopy;
                return false;
            }

            const start = new Date(this.fechaIni);
            const end = new Date(this.fechaFin);

            this.cdps = this.cdpsCopy.filter(cdp => {
                const cdpDate = new Date(cdp.fecha);
                return cdpDate >= start && cdpDate <= end;
            });
        },

        filtersSearch(type) {
            if (type == "consecutivo") {
                let search = this.txtConsecutivo.toLowerCase();
                this.arrSearch = [...this.arrSearchCopy.filter(e => e.codigo.toLowerCase().includes(search))];
            } else if (type == "cdp") {
                let search = this.txtCdp.toLowerCase();
                this.arrSearch = [...this.arrSearchCopy.filter(e => e.cdp.toLowerCase().includes(search))];
            } else if (type == "contrato") {
                let search = this.txtContrato.toLowerCase();
                this.arrSearch = [...this.arrSearchCopy.filter(e => e.contrato.toLowerCase().includes(search) || e.acto_adm.toLowerCase().includes(search))];
            } else if (type == "tercero") {
                let search = this.txtTercero.toLowerCase();
                this.arrSearch = [...this.arrSearchCopy.filter(e => e.tercero.toLowerCase().includes(search) || e.beneficiario.toLowerCase().includes(search))];
            } else if (type == "objeto") {
                let search = this.txtObjeto.toLowerCase();
                this.arrSearch = [...this.arrSearchCopy.filter(e => e.objeto.toLowerCase().includes(search))];
            }
        },

        async selectItem(item, type = "") {
            if (type == "cdp") {
                if (this.intTipoCdp == 1) {
                    this.codCdp = item.consvigencia;
                    this.objeto = item.objeto;
                    this.valor = item.valor;
                    this.valorFormat = this.formatNumber(item.valor);
                    this.valorEstimado = item.valor;
                    this.getDataSolicitud(item.consvigencia);
                } else {
                    item.meses = 0;
                    item.dias = 0;
                    this.objAdicion = item;
                    this.formatInputNumber('valorFormat', 'valor')
                }
                this.isModalCdp = false;
            } else if (type == "tercero") {

                if (this.tipoTercero == 0) {
                    this.terceroDoc = item.cedulanit;
                    this.terceroName = item.nombre;
                } else {
                    this.objCesionTercero = item;
                    this.tipoTercero = 0;
                }

                this.isModalTercero = false;
            } else if (type == "banco") {
                this.numCuentaBanco = item.numero_cuenta;
                this.modalBanco = false;
                this.bancos = this.bancosCopy;
            } else if (type == "supervisor") {
                this.supervisor = item.cedulanit;
                this.supervisorName = item.nombre;
                this.isModalSupervisor = false;

                this.buscarAreaSupervisor();

            } else if (type == 'articulo') {
                this.formArticulo.codigoArticulo = item.cod_articulo;
                this.formArticulo.nombreArticulo = item.nombre;
                this.formArticulo.unidadMedida = item.unidad;
                this.searchArticulo = "";
                this.isModalArticulo = false;
            } else if (type == 'contrato') {
                if (this.id > 0 && item.id == this.id) {
                    Swal.fire("Atención", "No puede seleccionar el mismo registro como consecutivo principal.", "warning");
                    return false;
                }
                this.codContratoAdicion = item.codigo;
                this.objContratoAdicion = item;
                this.tipoContratoGobernacion = item.tipo_contrato_gobernacion;
                this.tipoDocumento = item.tipo_documento;
                this.tipoContrato = item.tipo_contrato;
                this.numeroContrato = item.contrato;
                this.terceroDoc = item.tercero;
                this.terceroName = item.nombre_tercero;
                this.numCuentaBanco = item.cuenta_banco;
                this.supervisor = item.supervisor;
                this.supervisorName = item.nombre_supervisor;
                this.strSecopCodigo = item.secop_codigo;
                this.formaPago = item.forma_pago;
                this.tipoContratoSecop = item.tipo_secop;
                if (this.supervisor != "") {
                    this.buscarAreaSupervisor();
                } else {
                    this.codArea = "";
                }
                this.isModalContratos = false;
            }
        },

        changeEsAdicionContrato() {
            this.isAdicion = this.isAdicionContrato;
            if (!this.isAdicionContrato) {
                this.codContratoAdicion = '';
                this.objContratoAdicion = {};
            }
        },

        async buscarAreaSupervisor() {
            const formData = new FormData();
            formData.append("action", "getAreaSupervisor");
            formData.append("cedulaSupervisor", this.supervisor);
            const response = await fetch(URL, { method: "POST", body: formData });
            const objData = await response.json();
            this.codArea = objData.areas.nombre_area;
        },

        calcularSubTotal(type) {
            if (type == 'no_almacen') {
                if (this.cantidad == "" || this.valorUnitario == "") {
                    return false;
                }

                let total = parseFloat(this.cantidad) * parseFloat(this.valorUnitario);
                total = total.toFixed(2);
                this.subTotal = total;
            } else if (type == 'si_almacen') {
                const cantidad = this.formArticulo.cantidad != "" ? parseFloat(this.formArticulo.cantidad) : 0;
                const valorUnitario = this.formArticulo.valorUnitario != "" ? parseFloat(this.formArticulo.valorUnitario) : 0;
                let valorSubTotal = (valorUnitario * cantidad).toFixed(2);
                this.formArticulo.subTotal = valorSubTotal;
            }
        },

        addItem(tipo = "item") {
            if (tipo == "item") {
                /* if(this.codPaa == 0) {
                    Swal.fire("Atención", "Este CDP no requiere de agregar ITEMS porque seleccionaste como PAA 'No Aplica'","warning");
                    return false;
                } */

                if (this.descripcion == "" || this.unidadMedida == "" || this.cantidad == "" || this.valorUnitario == "") {
                    Swal.fire("Atención!", "Todos los campos con (*) son obligatorios", "warning");
                    return false;
                }

                if (this.subTotal <= 0) {
                    Swal.fire("Atención", "El valor subtotal debe ser mayor a 0 para poder agregar el ITEM", "warning");
                    return false;
                }

                this.arrayItems.push({
                    "descripcion": this.descripcion,
                    "unidad": this.unidadMedida.toUpperCase(),
                    "valor": parseInt(this.valorUnitario),
                    "cantidad": this.cantidad,
                    "subtotal": this.subTotal
                });

                this.totalItems = this.arrayItems.reduce((acc, item) => acc + parseFloat(item.subtotal), 0);
            } else if (tipo == "adiciones") {

                if (this.objAdicion.consvigencia == "") {
                    Swal.fire("Atención", "Debe seleccionar el CDP", "warning");
                    return false;
                }
                if (this.objAdicion.meses < 0 || this.objAdicion.dias < 0) {
                    Swal.fire("Atención", "La duración en meses y dias no puede ser menor a 0", "warning");
                    return false;
                }
                const arrActual = this.arrAdiciones.filter(function (e) { return app.objAdicion.consvigencia == e.consvigencia });
                if (arrActual.length > 0) {
                    Swal.fire("Atención", "Este CDP ya fue agregado, pruebe con otro.", "warning");
                    return false;
                }
                this.arrAdiciones.push(this.objAdicion);
                this.duracion = parseFloat(this.duracion) + parseFloat(this.objAdicion.meses);
                this.duracion_dias = parseFloat(this.duracion_dias) + parseFloat(this.objAdicion.dias);
                this.calcularFechaFinal();
                this.intTotalAdiciones = this.arrAdiciones.reduce((acc, item) => acc + parseFloat(item.valor), 0);
                this.objAdicion = {
                    consvigencia: "",
                    objeto: "",
                    bpim: "",
                    nombre_area: "",
                    valor_format: "",
                    valor: 0,
                    meses: 0,
                    dias: 0,
                }
            } else if (tipo == 'almacen') {
                if (this.formArticulo.codigoArticulo == "" || this.formArticulo.nombreArticulo == "" || this.formArticulo.unidadMedida == "" || this.formArticulo.cantidad == "" || this.formArticulo.valorUnitario == "") {
                    Swal.fire("Atención!", "Todos los campos con (*) son obligatorios, para agregar un articulo", "warning");
                    return false;
                }

                if (parseFloat(this.formArticulo.subTotal) <= 0) {
                    Swal.fire("Atención", "El valor subtotal debe ser mayor a 0 para poder agregar el ITEM", "warning");
                    return false;
                }

                this.listArticulosAgregados.push({
                    "codigo_articulo": this.formArticulo.codigoArticulo,
                    "nombre_articulo": this.formArticulo.nombreArticulo,
                    "unidad_medida": this.formArticulo.unidadMedida,
                    "cantidad": this.formArticulo.cantidad,
                    "valor_unitario": this.formArticulo.valorUnitario,
                    "subtotal": this.formArticulo.subTotal
                });

                this.valorTotalArticulos = this.listArticulosAgregados.reduce((acc, item) => acc + parseFloat(item.subtotal), 0);

                this.formArticulo = inicialFormArticulo();
            }
        },

        delItem(index, tipo = "item") {
            if (tipo == "item") {
                this.arrayItems.splice(index, 1);
                this.totalItems = this.arrayItems.reduce((acc, item) => acc + parseFloat(item.subtotal), 0);
            } else if (tipo == "adiciones") {
                const adicion = this.arrAdiciones[index];
                this.arrAdiciones.splice(index, 1);
                this.duracion = parseFloat(this.duracion) - parseFloat(adicion.meses);
                this.duracion_dias = parseFloat(this.duracion_dias) - parseFloat(adicion.dias);
                this.intTotalAdiciones = this.arrAdiciones.reduce((acc, item) => acc + parseFloat(item.valor), 0);
                this.calcularFechaFinal();
            } else if (tipo == 'articulo') {
                this.listArticulosAgregados.splice(index, 1);
                this.valorTotalArticulos = this.listArticulosAgregados.reduce((acc, item) => acc + parseFloat(item.subtotal), 0);
            }
        },

        async getDatosArticulos(intPagina = 1) {
            this.paginaActual = intPagina;
            let formData = new FormData();
            formData.append("action", "getDataArticulos");
            formData.append("search_articulo", this.searchArticulo);
            formData.append("search_unspsc", this.searchUnspsc);
            formData.append("limite_pagina", this.selectPorPagina);
            formData.append("pagina_actual", this.paginaActual);
            this.isLoading = true;
            const response = await fetch(URL, { method: "POST", body: formData });
            const objData = await response.json();
            this.listArticulos = objData.articulos;
            this.intInicioPagina = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.getBotones();
            this.isModalArticulo = true;
            this.isLoading = false;
        },

        nextItem: function (type) {
            let id = this.id;
            let index = this.arrConsecutivos.findIndex(function (e) { return e.id == id });
            if (type == "next" && this.arrConsecutivos[++index]) {
                id = this.arrConsecutivos[index++].id;
            } else if (type == "prev" && this.arrConsecutivos[--index]) {
                id = this.arrConsecutivos[index--].id;
            }
            window.location.href = "ccp-registroContratoEditar" + '?id=' + id;
        },

        /* Metodos para guardar o actualizar información */
        async save() {
            if (this.isAdicionContrato && this.codContratoAdicion == "") {
                Swal.fire("Atención", "Debe seleccionar el consecutivo principal", "warning");
                return false;
            }

            if (this.tipoDocumento != 2 && !this.isReserva) {
                if (String(this.numeroContrato || "").trim() == "") {
                    Swal.fire("Atención", "El número de contrato no puede quedar vacío", "warning");
                    return false;
                }

                if (String(this.strSecopCodigo || "").trim() == "") {
                    Swal.fire("Atención", "El código SECOP no puede quedar vacío", "warning");
                    return false;
                }
            }

            if (this.tipoContratoGobernacion == "") {
                Swal.fire("Atención", "Debe seleccionar el tipo de contrato de gobernación", "warning");
                return false;
            }

            if (this.tipoContratoSecop == "") {
                Swal.fire("Atención", "Debe seleccionar el tipo de contratación SECOP", "warning");
                return false;
            }

            //generales
            if (this.fecha == "" || this.codCdp == "" || this.objeto == "" || this.terceroDoc == "") {
                Swal.fire("Atención", "Todos los campos con (*) son obligatorios", "warning");
                return false;
            }

            if (this.codPaa != 0 && this.codPaa != "NO APLICA") {
                if (this.duracion == "" && this.garantias == "") {
                    Swal.fire("Atención", "La duración y las garantias son obligatorias llenarlas", "warning");
                    return false;
                }
                /*
                if (this.arrayItems.length == 0) {
                    Swal.fire("Atención", "Debes agregar al menos un ITEM para poder guardar la información","warning");
                    return false;
                }

                if (parseFloat(this.totalItems) != parseFloat(this.valor)) {
                    Swal.fire("Atención", "El valor total de los items debe ser igual al valor del CDP","warning");
                    return false;
                }*/
            }

            const formData = new FormData();
            formData.append("action", "save");
            formData.append("consecutivo", this.consecutivo);
            formData.append("tipo_contrato_gobernacion", this.tipoContratoGobernacion);
            formData.append("tipo_contrato_secop", this.tipoContratoSecop);
            formData.append("consecutivo", this.consecutivo);
            formData.append("id", this.id);
            formData.append("fecha", this.fecha);
            formData.append("fecha_inicio", this.strFechaInicio);
            formData.append("fecha_terminacion", this.strFechaTerminacion);
            formData.append("tipo_contrato", this.tipoContrato);
            formData.append("tipo_documento", this.tipoDocumento);
            formData.append("id_solicitud", this.intSolicitud);
            formData.append("secop_url", this.strSecopUrl);
            formData.append("secop_codigo", this.strSecopCodigo);
            formData.append("codCdp", this.codCdp);
            formData.append("numContrato", this.numeroContrato);
            formData.append("numero_acto", this.numero_acto);
            formData.append("fecha_acto", this.fecha_acto);
            formData.append("tercero", this.terceroDoc);
            formData.append("objeto", this.objeto);
            formData.append("plazo", this.duracion);
            formData.append("plazo_dias", this.duracion_dias);
            formData.append("garantias", this.garantias);
            formData.append("valor", this.valor);
            formData.append("formaPago", this.formaPago);
            formData.append("cuentaBanco", this.numCuentaBanco);
            formData.append("es_adicion", this.isAdicion);
            formData.append("es_adicion_contrato", this.isAdicionContrato);
            formData.append("es_reserva", this.isReserva);
            formData.append("contrato_principal", this.codContratoAdicion);
            formData.append("registro_id_principal", this.objContratoAdicion.id || 0);
            formData.append("ingresa_almacen", this.ingresaAlmacen);
            formData.append("adiciones", JSON.stringify(this.arrAdiciones));
            formData.append("items", JSON.stringify(this.arrayItems));
            formData.append("articulos", JSON.stringify(this.listArticulosAgregados));
            formData.append("precontractual_compras", this.pdfCompras);
            formData.append("precontractual_proyectos", this.pdfProyectos);
            formData.append("precontractual_disponibilidad", this.pdfDisponibilidad);
            formData.append("precontractual_sector", this.pdfSector);
            formData.append("precontractual_previo", this.pdfPrevio);
            formData.append("precontractual_matriz", this.pdfMatriz);
            formData.append("precontractual_otro", this.pdfOtro);
            formData.append("contractual_pliego", this.pdfPliego);
            formData.append("contractual_resolucion", this.pdfResolucion);
            formData.append("contractual_contrato", this.pdfContrato);
            formData.append("contractual_designacion", this.pdfDesignacion);
            formData.append("contractual_otro", this.pdfOtroContractual);
            formData.append("postcontractual_aprobacion", this.pdfAprobacion);
            formData.append("postcontractual_acta_inicio", this.pdfActaInicio);
            formData.append("postcontractual_informes", this.pdfInformes);
            formData.append("postcontractual_modificaciones", this.pdfModificaciones);
            formData.append("postcontractual_acta_terminacion", this.pdfActaTerminacion);
            formData.append("postcontractual_acta_liquidacion", this.pdfActaLiquidacion);
            formData.append("supervisor", this.supervisor);
            formData.append("cesion_contrato", this.objCesionTercero.cedulanit);

            Swal.fire({
                title: "¿Estás segur@ de guardar?",
                text: "",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: "Sí, guardar",
                cancelButtonText: "No, cancelar"
            }).then(async function (result) {
                if (result.isConfirmed) {
                    const response = await fetch(URL, { method: "POST", body: formData });
                    const objData = await response.json();
                    if (objData.status) {
                        Swal.fire("Guardado", objData.msg, "success");
                        if (app.consecutivo == 0) {
                            setTimeout(function () {
                                window.location.href = "ccp-registroContratoEditar" + '?id=' + objData.id;
                            }, 1500);
                        } else {
                            app.getVisualizar();
                        }
                    }
                    else {
                        Swal.fire("Error!", objData.msg, "warning");
                    }
                }
            });
        },

        async anular(id) {
            const formData = new FormData();
            formData.append("action", "anula");
            formData.append("id", id);
            Swal.fire({
                title: "¿Estás segur@ de anular?",
                text: "",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: "Sí, anular",
                cancelButtonText: "No, cancelar"
            }).then(async function (result) {
                if (result.isConfirmed) {
                    const response = await fetch(URL, { method: "POST", body: formData });
                    const objData = await response.json();

                    if (objData.status) {
                        app.getSearch(app.intPagina, 'buscar');
                        Swal.fire("Anulado", objData.msg, "success");
                    }
                    else {
                        Swal.fire("Error!", objData.msg, "warning");
                    }
                }
            });
        },

        /* Formatos para mostrar información */
        formatInputNumber(conFormato, sinFormato, objeto = false) {
            if (!objeto) {
                this[conFormato] = this.formatNumber(this[conFormato]);
                this[sinFormato] = this[conFormato].replace(/[^0-9.]/g, "");
            } else {
                const arrConFormato = conFormato.split(".");
                const arrSinFormato = sinFormato.split(".");
                this[arrConFormato[0]][arrConFormato[1]] = this.formatNumber(this[arrConFormato[0]][arrConFormato[1]]);
                this[arrSinFormato[0]][arrSinFormato[1]] = this[arrConFormato[0]][arrConFormato[1]].replace(/[^0-9.]/g, "");
            }
        },

        formatNumber(number) {
            if (!number) return ""; // Si no hay entrada, retorna vacío

            // Elimina caracteres no válidos (excepto números y el punto decimal)
            number = String(number).replace(/[^0-9.]/g, "");

            // Divide la parte entera y decimal
            const [integerPart, decimalPart] = number.split(".");

            // Formatear la parte entera con separador de miles
            const formattedInteger = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, ",");

            // Si hay parte decimal, la une; si no, devuelve solo la parte entera
            return decimalPart !== undefined
                ? `${formattedInteger}.${decimalPart.slice(0, 2)}` // Limita a 2 decimales si es necesario
                : formattedInteger;
        },

        viewFormatNumber: function (valor) {
            return new Intl.NumberFormat("en-US", { style: "currency", currency: "USD" }).format(valor);
        },

        formatNumberType(number) {
            if (!number) return "";
            number = number.toString().replace(/[^0-9.]/g, "");
            const [integerPart, decimalPart] = number.split(".");
            const formattedInteger = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, ",");
            return decimalPart !== undefined
                ? `${formattedInteger}.${decimalPart.slice(0, 2)}`
                : formattedInteger;
        },

        formatInputNumberArray(conFormatoPath, sinFormatoPath) {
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
            // Primero extraer solo números y punto decimal del valor actual
            const cleanValue = currentValue.replace(/[^0-9.]/g, "");

            // Guardar el valor limpio en el campo sin formato
            setNested(this, sinFormatoPath, cleanValue);

            // Solo formatear si el valor tiene contenido
            if (cleanValue) {
                const formatted = this.formatNumberType(cleanValue);
                setNested(this, conFormatoPath, formatted);
            }
        },

        formatFecha: function (fecha) {
            // Separar la fecha en componentes
            const parts = fecha.split('-');
            if (parts.length !== 3) {
                throw new Error('Formato de fecha inválido. Use Y-m-d.');
            }
            const year = parts[0];
            const month = parts[1];
            const day = parts[2];

            // Retornar la fecha en el formato deseado
            return `${day}/${month}/${year}`;
        },
        uploadFile: function (element, tipo) {
            if (tipo == "compras") {
                this.pdfCompras = element.event.target.files[0];
            } else if (tipo == "proyectos") {
                this.pdfProyectos = element.event.target.files[0];
            } else if (tipo == "disponibilidad") {
                this.pdfDisponibilidad = element.event.target.files[0];
            } else if (tipo == "sector") {
                this.pdfSector = element.event.target.files[0];
            } else if (tipo == "previo") {
                this.pdfPrevio = element.event.target.files[0];
            } else if (tipo == "matriz") {
                this.pdfMatriz = element.event.target.files[0];
            } else if (tipo == "otro") {
                this.pdfOtro = element.event.target.files[0];
            } else if (tipo == "pliego") {
                this.pdfPliego = element.event.target.files[0];
            } else if (tipo == "resolucion") {
                this.pdfResolucion = element.event.target.files[0];
            } else if (tipo == "contrato") {
                this.pdfContrato = element.event.target.files[0];
            } else if (tipo == "designacion") {
                this.pdfDesignacion = element.event.target.files[0];
            } else if (tipo == "otro_contractual") {
                this.pdfOtroContractual = element.event.target.files[0];
            } else if (tipo == "aprobacion") {
                this.pdfAprobacion = element.event.target.files[0];
            } else if (tipo == "acta_inicio") {
                this.pdfActaInicio = element.event.target.files[0];
            } else if (tipo == "informes") {
                this.pdfInformes = element.event.target.files[0];
            } else if (tipo == "modificaciones") {
                this.pdfModificaciones = element.event.target.files[0];
            } else if (tipo == "acta_terminacion") {
                this.pdfActaTerminacion = element.event.target.files[0];
            } else if (tipo == "acta_liquidacion") {
                this.pdfActaLiquidacion = element.event.target.files[0];
            }
        },
        /* enviar informacion excel o pdf */
        pdf: function () {
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = URLPDF;

            function addField(name, value) {
                const input = document.createElement("input");
                input.type = "hidden";
                input.name = name;
                input.value = value;
                form.appendChild(input);
            }

            addField("action", "pdf");
            addField("consecutivo", this.consecutivo);
            addField("fecha", this.fecha);
            addField("codCdp", this.codCdp);
            addField("tipoDocumento", this.tipoDocumento);
            addField("valor", this.valorFormat);
            addField("codPaa", this.codPaa);
            addField("nombreModalidad", this.nombreModalidad);
            addField("tipoContrato", this.tipoContrato);
            addField("numeroContrato", this.numeroContrato);
            addField("numero_acto", this.numero_acto);
            addField("fecha_acto", this.fecha_acto);
            addField("duracion_meses", this.duracion);
            addField("duracion_dias", this.duracion_dias);
            addField("garantias", this.garantias);
            addField("terceroDoc", this.terceroDoc);
            addField("terceroName", this.terceroName);
            addField("numCuentaBanco", this.numCuentaBanco);
            addField("objeto", this.objeto);
            addField("formaPago", this.formaPago);
            addField("estado", this.estado);
            addField("ingresa_almacen", this.ingresaAlmacen);
            if (this.ingresaAlmacen == 'N') addField("items", JSON.stringify(this.arrayItems));
            else addField("items", JSON.stringify(this.listArticulosAgregados));

            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },

        generarMinuta: function () {
            const formData = new FormData();

            function addField(name, value) {
                formData.append(name, value ?? "");
            }

            // DATOS DE LA MINUTA
            addField("contrato_numero", this.numeroContrato);
            addField("contratista", this.terceroName);
            addField("cedula", this.terceroDoc);
            addField("objeto", this.objeto);
            addField("valor", this.valor);
            addField("valor_format", this.valorFormat);
            addField("plazo", this.duracion + " meses y " + (this.duracion_dias === 0 ? "" : this.duracion_dias + " días"));
            addField("fecha", this.formatFecha(this.strFechaInicio));
            addField("forma_pago", this.formaPago);
            addField("banco", this.banco);
            addField("tipoDoc", this.tipoDoc);
            addField("direccion", this.direccion);
            addField("telefono", this.telefono);
            addField("email", this.email);
            addField("expedida", this.expedida);
            addField("tipoCuentaBanco", this.tipoCuentaBanco);
            addField("cuentaBanco", this.numCuentaBanco === "" ? this.numero_cuenta : this.numCuentaBanco);
            addField("info_rubro", this.infoRubro);
            addField("fecha_cdp", this.fechaCdp);
            addField("cod_cdp", this.codCdp);
            addField("seFirma", this.fecha);
            addField('tipo_contrato', this.tiposDeContrato.find((tipo) => tipo.value == this.tipoContrato)?.text ?? '');
            addField('codArea', this.codArea);

            const contrato = this.tiposDeContrato?.[Number(this.tipoContrato) - 1];

            addField(
                "tipo_con_x",
                contrato?.text?.toLowerCase().includes('profesionales')
                    ? 'X'
                    : ''
            );
            /* addField("tipo_con_x", includes(this.tiposDeContrato[this.tipoContrato-1].text, 'profesionales') ? 'X' : ''); */

            // ITEMS DE LA MINUTA
            addField("items", JSON.stringify(this.arrayItems));

            this.descargarDocumento(URLMINUTA, formData);
        },

        downloadActaInicio: function () {
            const formData = new FormData();

            function addField(name, value) {
                formData.append(name, value ?? "");
            }

            // DATOS DE LA MINUTA
            addField("contrato_numero", this.numeroContrato);
            addField("contratista", this.terceroName);
            addField("cedula", this.terceroDoc);
            addField("tipoDoc", this.tipoDoc);
            addField("objeto", this.objeto);
            addField("valor", this.valor);
            addField("valor_format", this.valorFormat);
            addField("plazo", this.duracion + " meses y " + (this.duracion_dias === 0 ? "" : this.duracion_dias + " días"));
            addField("fecha", this.formatFecha(this.strFechaInicio));
            addField("info_rubro", this.infoRubro);
            /* addField("forma_pago", this.formaPago); */
            addField("fecha_cdp", this.fechaCdp);
            addField("cod_cdp", this.codCdp);
            addField("fecha_termino", this.formatFecha(this.strFechaTerminacion));
            addField("supervisor", this.supervisorName);
            addField("fecha_registro", this.formatFecha(this.fecha));

            addField("expedida", this.expedida);
            addField("tipoCuentaBanco", this.tipoCuentaBanco);
            addField("cuentaBanco", this.numCuentaBanco === "" ? this.numero_cuenta : this.numCuentaBanco);

            addField('tipo_contrato', this.tiposDeContrato.find((tipo) => tipo.value == this.tipoContrato)?.text ?? '');


            addField("seFirma", this.fecha);
            addField('codArea', this.codArea);

            // ITEMS DE LA MINUTA
            addField("items", JSON.stringify(this.arrayItems));

            this.descargarDocumento(URL_ACTA_INICIO, formData);
        },


        /**
         * Generates a contract document (minuta, acta de inicio) and downloads
         * it without opening a tab; when the server refuses it (for example,
         * the entity has not uploaded the template) shows its message.
         */
        async descargarDocumento(url, formData) {
            this.isLoading = true;
            try {
                const response = await fetch(url, { method: "POST", body: formData });
                const tipo = response.headers.get("Content-Type") || "";
                if (!response.ok || !tipo.includes("officedocument")) {
                    const objData = tipo.includes("application/json") ? await response.json() : {};
                    Swal.fire("Error", objData.msg || "No se pudo generar el documento, intente de nuevo.", "error");
                    return;
                }

                // Header values arrive byte by byte as Latin-1; the file name is UTF-8.
                const cabecera = (response.headers.get("Content-Disposition") || "").match(/filename="([^"]+)"/)?.[1];
                const nombre = cabecera ? new TextDecoder().decode(Uint8Array.from(cabecera, (c) => c.charCodeAt(0))) : "documento.docx";

                const enlace = document.createElement("a");
                enlace.href = window.URL.createObjectURL(await response.blob());
                enlace.download = nombre;
                document.body.appendChild(enlace);
                enlace.click();
                enlace.remove();
                window.URL.revokeObjectURL(enlace.href);
            } catch (error) {
                Swal.fire("Error", "No se pudo generar el documento, intente de nuevo.", "error");
            } finally {
                this.isLoading = false;
            }
        },

        async downloadFormatoInventario() {
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = URL_FORMATO_CARGUE_INVENTARIO;

            function addField(name, value) {
                const input = document.createElement("input");
                input.type = "hidden";
                input.name = name;
                input.value = value;
                form.appendChild(input);
            }

            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },

        getFile(element) {
            this.inputFile = "";
            this.inputFile = element.event.target.files;
        },

        async cargueFormatoInventario() {
            let inputFile = this.inputFile;
            this.listArticulosAgregados = [];
            this.valorTotalArticulos = 0;

            if (inputFile.length == 0) {
                Swal.fire("Error", "Debe subir la plantilla.", "error");
                return false;
            }

            let file = inputFile[0];
            let extension = file.name.split(".")[1];

            if (extension != "xlsx") {
                Swal.fire("Error", "El archivo es incorrecto; por favor, utiliza nuestra plantilla.", "error");
                return false;
            }


            let formData = new FormData();
            formData.append("action", "carguePlantillaInventario");
            formData.append("file", file);

            this.isLoading = true;
            const response = await fetch(URL, { method: "POST", body: formData });
            const objData = await response.json();
            if (objData.status) {
                this.listArticulosAgregados = objData.data;
                this.valorTotalArticulos = this.listArticulosAgregados.reduce((acc, item) => acc + parseFloat(item.subtotal), 0);
                Swal.fire("Exito", objData.msg, "success");
            } else {
                Swal.fire("Error", objData.msg, "error");
            }
            this.isLoading = false;
        }
    },
})
