import { viewFormatNumber, formatNumber } from "../../utils/generales.js";
import Button from "../../Components/button.js";
import MultiselectOption from "../../../Components/multiselect/multiselect_option.js";
import Multiselect from "../../../Components/multiselect/multiselect.js";
const app = ({
    components: {
        "app-button": Button,
        "multiselect":Multiselect,
        "multiselect-option":MultiselectOption,
    },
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
            /* Crear */
            fecha: '',
            codigoPaa: '',
            objeto: '',
            valorVigenciaPaa: '',
            valorVigenciaPaaFormat: '',
            saldo: '',
            saldoFormat: '',
            valor: '',
            valorFormat: '',
            arrProductos: [],
            checkAprobar: false,
            checkAlmacen: false,

            modalPaa: false,
            searchPaa: '',
            arrPaa: [],
            
            /* Buscar */
            certificadosList: [],
            searchCertificado: '',
            searchPaa: '',
            searchEstado: '',

            /* Visualizar */
            id: '',
            codigo: '',
            estado: '',
            vigencia: '',
            arrConsecutivos: [],
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 3){
            this.getDataBuscar();
        }else if(intPageVal == 2){
            this.getDataVer();
        }else{
            // this.getDataCrear();
        }
    },
    methods: {
        /* --------------------------
            MÉTODOS PARA CREAR
        --------------------------- */
        async getDataPAA(intPagina=1) {
            try {
                this.isLoading = true;
                this.paginaActual = intPagina;
                const formData = new FormData();
                formData.append("search", this.searchPaa);
                formData.append("limite_pagina", this.selectPorPagina);
                formData.append("pagina_actual", this.paginaActual);
                const response = await fetch(base_url+"/Almacen/Movimientos/CertificadoPaa/getPlanAnulAdquisicion",{method:"POST", body:formData});
                const objData = await response.json();
                this.arrPaa = objData.data;
                this.intInicioPagina  = objData.start_page;
                this.intTotalBotones = objData.limit_page;
                this.intTotalPaginas = objData.total_pages;
                this.getBotones();
                this.modalPaa = true;
            } catch (error) {
                console.error("Error cargando plan de compras:", error);
                alert("Error al cargar plan de compras");
            } finally {
                this.isLoading = false;
            }
        },
        cambiaCheck() {
            // Alterna la columna 'aprobar' según el estado de checkIndicadorProducto
            try {
                const aprobarVal = !!this.checkAprobar;
                const ingresaVal = !!this.checkAlmacen;
                this.arrProductos.forEach(prod => {
                    if (typeof prod.aprobar !== 'undefined') prod.aprobar = aprobarVal;
                    if (typeof prod.ingresa_almacen !== 'undefined') prod.ingresa_almacen = ingresaVal;
                });
            } catch (error) {
                console.error('Error en cambiar estado:', error);
            }
        },

        async selectItem(type, item) {
            if (type == 'paa') {
                this.codigoPaa = item.codplan;
                this.objeto = item.descripcion;
                this.valorVigenciaPaa = item.valorestvigactual;
                this.valorVigenciaPaaFormat = formatNumber(this.valorVigenciaPaa);
                // Procesar códigos UNSPSC separados por guiones
                if (item.codigosunspsc) {
                    const arrCodigos = item.codigosunspsc.split('-');
                    this.arrProductos = arrCodigos.map(codigo => ({
                        codigo: codigo,
                        aprobar: false,
                        ingresa_almacen: false
                    }));
                } else {
                    this.arrProductos = [];
                }
                
                this.isLoading = true;
                try {
                    const formData = new FormData();
                    formData.append("codigo_paa", this.codigoPaa);
                    formData.append("productos", JSON.stringify(this.arrProductos));
                    const response = await fetch(base_url+"/Almacen/Movimientos/CertificadoPaa/getDataPaa",{method:"POST", body:formData});
                    const objData = await response.json();
                    this.arrProductos = objData.data;
                    let valorSolicitado = objData.valor_solicitado;
                    this.saldo = parseFloat(this.valorVigenciaPaa - valorSolicitado);
                    this.saldoFormat = formatNumber(this.saldo);
                    this.modalPaa = false;
                } catch (error) {
                    console.error("Error cargando productos:", error);
                    alert("Error al cargar productos");
                } finally {
                    this.isLoading = false;
                }
            }
        },

        async save() {
            let valorSaldo = parseFloat(this.saldo);
            let valorSolicitado = parseFloat(this.valor);

            if (valorSolicitado > valorSaldo) {
                Swal.fire("Error","El valor solicitado no puede ser mayor al valor de saldo","error");
                return false;
            }

            const result = await mostrarConfirmacion("guardar", "guardar");

            if (result.isConfirmed) {
                const vue = this;
                let formData = new FormData();
                const data = {
                    fecha: this.fecha,
                    codigo_paa: parseInt(this.codigoPaa),
                    objeto: this.objeto,
                    valor_solicitado: parseFloat(this.valor),
                };
                
                formData.append("data", JSON.stringify(data));
                formData.append("productos", JSON.stringify(this.arrProductos));
                const response = await fetch(base_url+"/Almacen/Movimientos/CertificadoPaa/saveCertificado",{method:"POST", body:formData});
                const objData = await response.json();
    
                if(objData.status) {
                    vue.errores = [];
                    Swal.fire("Guardado",objData.msg,"success");
                    setTimeout(function(){
                        vue.redireccionVer(objData.id);
                    },1500);
                } else {
                    Swal.fire("Error",objData.msg,"error");
                    vue.errores = objData.errores;
                }
            }
        },

        async getDataBuscar(intPagina=1) {
            try {
                this.isLoading = true;
                this.paginaActual = intPagina;
                const formData = new FormData();
                formData.append("search_certificado", this.searchCertificado);
                formData.append("search_paa", this.searchPaa);
                formData.append("search_estado", this.searchEstado);
                formData.append("limite_pagina", this.selectPorPagina);
                formData.append("pagina_actual", this.paginaActual);
                const response = await fetch(base_url+"/Almacen/Movimientos/CertificadoPaa/getCertificados",{method:"POST", body:formData});
                const objData = await response.json();
                this.certificadosList = objData.data;
                this.intInicioPagina  = objData.start_page;
                this.intTotalBotones = objData.limit_page;
                this.intTotalPaginas = objData.total_pages;
                this.getBotones();
            } catch (error) {
                console.error("Error cargando certificados:", error);
                alert("Error al cargar certificados");
            } finally {
                this.isLoading = false;
            }
        },

        async anularCertificado(id, index) {
            const result = await mostrarConfirmacion("anular", "anular");

            if (result.isConfirmed) {
                let formData = new FormData();
                formData.append("id", id);
                const response = await fetch(base_url+"/Almacen/Movimientos/CertificadoPaa/anularCertificado",{method:"POST", body:formData});
                const objData = await response.json();

                if(objData.status) {
                    this.certificadosList[index].estado = 'N';
                    Swal.fire("Anulado",objData.msg,"success");
                } else {
                    Swal.fire("Error",objData.msg,"error");
                }
            }
        },

        redireccionVer(id) {
            window.location.href=base_url+'/almacen/movimientos/certificado-paa/ver/'+id;
        },

        async getDataVer() {
            if (this.$refs.intConsecutivo.value <= 0) {
                return false;
            }

            this.id = this.$refs.intConsecutivo.value;

            try {
                this.isLoading = true;
                let formData = new FormData();
                formData.append("id", this.id);
                const response = await fetch(base_url+"/Almacen/Movimientos/CertificadoPaa/getDataVisualizar",{method:"POST", body:formData});
                const objData = await response.json();
                this.codigo = objData.data_cab.codigo;
                this.fecha = objData.data_cab.fecha;
                this.codigoPaa = objData.data_cab.codigo_paa;
                this.objeto = objData.data_cab.descripcion;
                this.estado = objData.data_cab.estado;
                this.vigencia = objData.data_cab.vigencia;
                this.valor = objData.data_cab.valor_solicitado;
                this.valorFormat = formatNumber(objData.data_cab.valor_solicitado);
                this.valorVigenciaPaa = objData.data_cab.valor_paa;
                this.valorVigenciaPaaFormat = formatNumber(objData.data_cab.valor_paa);
                this.arrProductos = objData.data_det;

            } catch (error) {
                console.error("Error visualizar de certificado:", error);
                alert("Error al cargar visualizar de certificado");
            } finally {
                this.isLoading = false;
            }
        },

        async exportarPdf() {
            let urlExport ="";
            const form = document.createElement("form");
            form.method ="post";
            form.target="_blank";
            urlExport = base_url+"/Almacen/Movimientos/CertificadoPaa/pdf"

            form.action=urlExport;
            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }
            const data = {
                codigo: this.codigo,
                vigencia: this.vigencia,
                fecha: this.fecha,
                codigo_paa: parseInt(this.codigoPaa),
                objeto: this.objeto,
                valor_paa: parseFloat(this.valorVigenciaPaa),
                valor_solicitado: parseFloat(this.valor),
                estado: this.estado
            };
            addField("data_cab",JSON.stringify(data));
            addField("data_productos",JSON.stringify(this.arrProductos));
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },

        async update() {
            const result = await mostrarConfirmacion("actualizar", "actualizar");

            if (result.isConfirmed) {
                const vue = this;
                let formData = new FormData();
                formData.append("id", this.id);
                formData.append("fecha", this.fecha);
                formData.append("valor", this.valor);
                formData.append("valor_paa", this.valorVigenciaPaa);
                formData.append("codigo_paa", this.codigoPaa);
                const response = await fetch(base_url+"/Almacen/Movimientos/CertificadoPaa/update",{method:"POST", body:formData});
                const objData = await response.json();
    
                if(objData.status) {
                    vue.errores = [];
                    Swal.fire("Actualizado",objData.msg,"success");
                } else {
                    Swal.fire("Error",objData.msg,"error");
                    vue.errores = objData.errores;
                }
            }
        },
        /* --------------------------
            MÉTODOS GENERALES
        --------------------------- */
        getBotones(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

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

        nextItem:function(type){
            let id = this.id;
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
App.config.globalProperties.$formatNumber = viewFormatNumber;
App.config.globalProperties.formatFecha = formatFecha;
App.mount("#myapp");