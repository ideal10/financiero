import { viewFormatNumber } from "../../utils/generales.js";
import Button from "../../Components/button.js";
const app = ({
    components: {"boton": Button},
    data() {
        return {
            /* General */
            isLoading:false,
            paginaActual: 1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            selectPorPagina:25,
            errores:[],
            timerFiltroCuentas: null,

            /* Cabecera */
            arrDependencias: [],
            codigoDependencia: '',
            situacionFondos: 'CSF',
            arrVigenciasGasto: [],
            codigoVigenciaGasto: '1',
            arrVigencias: [],
            vigencia: '',

            /* Detalle */
            arrCatalogo: [],
            arrCuentas: [],
            arrCuentasCompletas: [],

            /* Modal fuentes */
            arrFuentes: [],
            arrFuentesCopy: [],
            isModalFuentes: false,
            searchFuente: '',

            /* Modal atributos */
            isModalAtributos: false,
            valorPresupuesto: '0',
            valorPresupuestoFormat: '0',
            destinacionEspecifica: 'N',
            tipoNorma: '',
            arrTiposNormas: [],
            numeroNorma: '',
            fechaNorma: '',
            detalleSectorial: '0',
            arrDetallesSectorial: [],
            codigoPoliticaPublica: '1',
            arrPoliticasPublicas: [],

            /* Modal terceros oficiales */
            idEntidad: '',
            documentoTercero: '',
            nombreTercero: '',
            arrTerceros: [],
            isModalTerceros: '',
            searchTercero: '',

            /* Modal cuentas */
            isModalFiltroCuentas: false,
            searchCuenta:'',
            arrCuentasFiltro:[],
            isCheckAll: true,

            /* Informacion de rubro */
            informacionRubro: '',
            codigoCuenta: '',
            codigoFuente: '',
        }
    },
    computed: {
        arrCuentasFiltroFiltradas() {
            const buscar = this.searchCuenta.toLowerCase().trim();

            return this.arrCuentasFiltro.filter(item =>
                String(item.codigo).toLowerCase().includes(buscar) ||
                String(item.nombre).toLowerCase().includes(buscar)
            );
        },
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 3){
            this.getDatosIniciales();
        }else if(intPageVal == 2){
            
        }else{
            
        }
    },

    methods: {
        getDatosIniciales: async function() {
            this.isLoading = true;
            let formData = new FormData();
            const response = await fetch(base_url+"/Presupuesto/Procesos/IngresosInicial/getDatosIniciales",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrDependencias = objData.dependencias;
            this.arrVigenciasGasto = objData.vigencias_gasto;
            this.arrVigencias = objData.vigencias;
            this.arrTiposNormas = objData.tipo_normas;
            this.arrDetallesSectorial = objData.detalles_sectorial;
            this.arrPoliticasPublicas = objData.politicas_publicas;
            this.isLoading = false;
        },

        cambioSeleccion: function() {
            this.arrCuentas = this.arrCatalogo = this.arrFuentes = this.arrFuentesCopy = [];
            this.isCheckAll = true;
            this.searchCuenta = '';
            this.arrCuentasCompletas = [];
            this.arrCuentasFiltro = [];
        },

        getCatalogoCuentas: async function() {
            if (this.codigoDependencia == "" || this.situacionFondos == "" || this.codigoVigenciaGasto == "" || this.vigencia == "") {
                Swal.fire("Campos incompletos","Todos los campos con * son obligatorios","info");
                return false;
            }

            this.isLoading = true;
            let formData = new FormData();
            formData.append("codigo_dependencia", this.codigoDependencia);
            const response = await fetch(base_url+"/Presupuesto/Procesos/IngresosInicial/getCatalogoCuentas",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrCatalogo = ordenarArbol(objData.cuentas_mayores, objData.cuentas_auxiliares);
            await this.getValoresCuentas(); 
            this.isLoading = false;
        },

        getValoresCuentas: async function() {
            let formData = new FormData();
            formData.append("codigo_dependencia", this.codigoDependencia);
            formData.append("situacion_fondo", this.situacionFondos);
            formData.append("codigo_vigencia_gasto", this.codigoVigenciaGasto);
            formData.append("vigencia", this.vigencia);
            formData.append("arr_cuentas", JSON.stringify(this.arrCatalogo));
            const response = await fetch(base_url+"/Presupuesto/Procesos/IngresosInicial/getPresupuestoInicialIngresos",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrCuentasCompletas = objData.arr_cuentas;
            const cuentas = this.arrCuentasFiltro.filter(e => e.is_checked);
            if (cuentas.length === 0 || cuentas.length === this.arrCuentasFiltro.length) {
                this.arrCuentas = this.arrCuentasCompletas;
            } else {
                const codigosSeleccionados = cuentas.map(e => e.codigo);
                this.arrCuentas = this.arrCuentasCompletas
                .filter(item =>
                    codigosSeleccionados.some(codigo =>
                        item.codigo === codigo ||
                        codigo.startsWith(item.codigo + '.') ||
                        item.codigo.startsWith(codigo + '.')
                    )
                )
                .map(item => {
                    if (item.tipo === "A") {
                        const total = this.arrCuentasCompletas
                            .filter(detalle =>
                                detalle.tipo === "C" &&
                                detalle.codigo.startsWith(item.codigo + '.') &&
                                codigosSeleccionados.includes(detalle.codigo)
                            )
                            .reduce((suma, detalle) => {
                                return suma + Number(detalle.valor_total || 0);
                            }, 0);

                        return {
                            ...item,
                            valor_total: total
                        };
                    }
                    return item;
                });
            }
        },

        getFuentesPorRubro: async function(cuenta) {
            if (this.codigoDependencia == "" || this.situacionFondos == "" || this.codigoVigenciaGasto == "" || this.vigencia == "") {
                Swal.fire("Campos incompletos","Todos los campos con * son obligatorios","info");
                return false;
            }

            this.isLoading = true;
            let formData = new FormData();
            formData.append("cuenta", cuenta);
            formData.append("codigo_dependencia", this.codigoDependencia);
            formData.append("situacion_fondo", this.situacionFondos);
            formData.append("codigo_vigencia_gasto", this.codigoVigenciaGasto);
            formData.append("vigencia", this.vigencia);
            const response = await fetch(base_url+"/Presupuesto/Procesos/IngresosInicial/getValoresPorFuentes",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrFuentes = this.arrFuentesCopy = objData.arr_fuentes;
            this.isLoading = false;
            this.codigoCuenta = cuenta;
            this.informacionRubro = 'Rubro: ' +  cuenta;
            this.isModalFuentes = true;
        },

        async searchModal(type) {
            if (type == 'fuentes') {
                this.arrFuentes = filterArray(this.arrFuentesCopy, this.searchFuente);
            }
        },

        async selectItem(type, data) {
            if (type == 'tercero') {
                this.idEntidad = data.id_entidad;
                this.documentoTercero = data.nit;
                this.nombreTercero = data.nombre;
                this.isModalTerceros = false;
                this.searchTercero = "";
            }
        },

        async getAtributosPorRubroYFuente(item) {
            this.codigoFuente = item.codigo;
            this.informacionRubro = "Rubro: " + this.codigoCuenta + " - " + this.codigoFuente;
            this.valorPresupuesto = item.valor_fuente;
            this.valorPresupuestoFormat = formatNumber(item.valor_fuente);

            let formData = new FormData();
            formData.append("cuenta", this.codigoCuenta);
            formData.append("fuente", this.codigoFuente);
            formData.append("dependencia", this.codigoDependencia);
            const response = await fetch(base_url+"/Presupuesto/Procesos/IngresosInicial/getAtributos",{method:"POST",body:formData});
            const objData = await response.json();
            if (objData.atributos != false) {
                this.detalleSectorial = objData.atributos.detalle_sectorial == false ? "0" : objData.atributos.detalle_sectorial;
                this.destinacionEspecifica = objData.atributos.destinacion_especifica;
                this.tipoNorma = objData.atributos.tipo_norma == false ? "" : objData.atributos.tipo_norma; 
                this.numeroNorma = objData.atributos.numero_norma;
                this.fechaNorma = objData.atributos.fecha_norma;
                this.codigoPoliticaPublica = objData.atributos.politica_publica == false ? '1' : objData.atributos.politica_publica;
                this.idEntidad = objData.atributos.id_entidad;
                this.documentoTercero = objData.atributos.documento_tercero == false ? "" : objData.atributos.documento_tercero;
                this.nombreTercero = objData.atributos.nombre_tercero == false ? "" : objData.atributos.nombre_tercero;
            }
            this.isModalAtributos = true;
        },

        async getTercerosOficial(intPagina=1) {
            this.isLoading = true;
            this.paginaActual = intPagina;
            let formData = new FormData();
            formData.append("search", this.searchTercero);
            formData.append("limite_pagina", this.selectPorPagina);
            formData.append("pagina_actual", this.paginaActual);
            const response = await fetch(base_url+"/Presupuesto/Procesos/IngresosInicial/getTercerosOficial",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrTerceros = objData.data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.getBotones();
            this.isLoading = false;
            this.isModalTerceros = true;
        },

        guardar: async function() {
            let formData = new FormData();
            formData.append("dependencia", this.codigoDependencia);
            formData.append("situacion_fondo", this.situacionFondos);
            formData.append("vigencia_gasto", this.codigoVigenciaGasto);
            formData.append("vigencia", this.vigencia);
            formData.append("cuenta", this.codigoCuenta);
            formData.append("fuente", this.codigoFuente);
            formData.append("valor_presupuesto", this.valorPresupuesto);
            formData.append("detalle_sectorial", this.detalleSectorial);
            formData.append("destinacion_especifica", this.destinacionEspecifica);
            formData.append("tipo_norma", this.tipoNorma);
            formData.append("numero_norma", this.numeroNorma);
            formData.append("fecha_norma", this.fechaNorma);
            formData.append("politica_publica", this.codigoPoliticaPublica);
            formData.append("id_entidad", this.idEntidad);

            const response = await fetch(base_url+"/Presupuesto/Procesos/IngresosInicial/guardar",{method:"POST",body:formData});
            const objData = await response.json();
            if(objData.status) {
                this.getValoresCuentas();
                this.getFuentesPorRubro(this.codigoCuenta);
                Swal.fire("Guardado",objData.msg,"success");
                this.isModalAtributos = false;
                this.informacionRubro = 'Rubro: ' +  this.codigoCuenta;;
            } else {
                Swal.fire("Error",objData.msg,"error");
            }
        },
        /* --------------------------
            MÉTODOS GENERALES
        --------------------------- */
        getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        formatInputNumber(conFormato, sinFormato) {
            this[conFormato] = formatNumber(this[conFormato]);
            this[sinFormato] = this[conFormato].replace(/[^0-9.]/g, "");
        },
        changeStatus: function(codigo) {
            const index = this.arrCuentasFiltro.findIndex(e => e.codigo == codigo);

            this.arrCuentasFiltro[index].is_checked = !this.arrCuentasFiltro[index].is_checked;

            this.isCheckAll = this.arrCuentasFiltroFiltradas.length > 0 &&
                this.arrCuentasFiltroFiltradas.every(e => e.is_checked);

            this.actualizarFiltroCuentas();
        },

        changeAll: function() {
            if (this.isCheckAll) {
                this.arrCuentasFiltro.forEach(e => {
                    e.is_checked = false;
                });

                this.arrCuentasFiltroFiltradas.forEach(e => {
                    e.is_checked = true;
                });
            } else {
                this.arrCuentasFiltroFiltradas.forEach(e => {
                    e.is_checked = false;
                });
            }

            this.actualizarFiltroCuentas();
        },

        getCuentasFiltro: async function() {
            if (this.arrCuentas.length == 0) {
                Swal.fire("Atención", "Debe generar primero el presupuesto para poder filtrar las cuentas.", "info");
                return false;
            }

            if (this.arrCuentasFiltro.length == 0) {
                let formData = new FormData();
                formData.append("codigo_dependencia", this.codigoDependencia);
                formData.append("situacion_fondo", this.situacionFondos);
                formData.append("codigo_vigencia_gasto", this.codigoVigenciaGasto);
                formData.append("vigencia", this.vigencia);
                formData.append("arr_cuentas", JSON.stringify(this.arrCatalogo));

                const response = await fetch(base_url+"/Presupuesto/Procesos/IngresosInicial/getPresupuestoInicialIngresos", {
                    method: "POST",
                    body: formData
                });

                const objData = await response.json();

                this.arrCuentasFiltro = objData.arr_cuentas
                    .filter(item => item.tipo === "C")
                    .map(item => ({ ...item, is_checked: true }));

                this.isCheckAll = true;
            }

            this.searchCuenta = '';
            this.isModalFiltroCuentas = true;
        },

        debounceSearch(timerProp, callback, delay = 600) {
            clearTimeout(this[timerProp]);
            this[timerProp] = setTimeout(() => { callback();}, delay);
        },

        actualizarFiltroCuentas() {
            this.debounceSearch( 'timerFiltroCuentas',() => this.getValoresCuentas(), 600);
        },

        exportPdf: function() {
            if(!this.vigencia){
                Swal.fire("Atención", "Primero debe seleccionar la vigencia y generar el presupuesto para poder exportarlo.", "info");
                return false;
            }
            let urlExport = base_url + "/Presupuesto/Procesos/IngresosInicial/pdf";
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = urlExport;
            function addField(name, value) {
                const input = document.createElement("input");
                input.type = "hidden";
                input.name = name;
                input.value = value;
                form.appendChild(input);
            }

            addField("codigo_vigencia_gasto", this.codigoVigenciaGasto);
            addField("vigencia", this.vigencia);

            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },

        exportData:function(){
            if (!this.vigencia) {
                Swal.fire("Atención", "Primero debe seleccionar la vigencia y generar el presupuesto para poder exportarlo.", "info");
                return false;
            }
            let urlExport =base_url+"/Presupuesto/Procesos/IngresosInicial/excel";
            const form = document.createElement("form");
            form.method ="post";
            form.target="_blank";
            form.action=urlExport;
            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }
            
            addField("codigo_vigencia_gasto", this.codigoVigenciaGasto);
            addField("vigencia", this.vigencia);
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },     
        
    },
})
const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = viewFormatNumber;
App.mount("#myapp");