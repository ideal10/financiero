import Button from "../../Components/button.js";
import MultiselectOption from "../../../Components/multiselect/multiselect_option.js";
import Multiselect from "../../../Components/multiselect/multiselect.js";
import { formatNumber, cleanFormatNumber, parseDecimal } from "../../utils/generales.js?v=1.0.1";
const app = {
    components: {
        "multiselect": Multiselect,
        "multiselect-option": MultiselectOption,
        "app-button": Button
    },

    data() {
        // Primer día del mes actual
        const fechaInicial = new Date();
        fechaInicial.setDate(1);
        const strFechaInicial = fechaInicial.toISOString().split("T")[0];

        // Último día del mes actual
        const fechaFinal = new Date(fechaInicial.getFullYear(), fechaInicial.getMonth() + 1, 0);
        const strFechaFinal = fechaFinal.toISOString().split("T")[0];

        return {
            currentController: null,

            isLoading: false,
            isModalTercero: false,
            isModalRps:false,
            isModalCuentasContables: false,

            //Paginación
            intPagina: 1,
            intInicioPagina: 1,
            intTotalPaginas: 1,
            intTotalBotones: 1,
            intTotalResultados: 0,
            selectPorPagina: 25,
            arrData: [],

            //Filtros
            strBuscar: "",
            strFechaFinal: new Date().toISOString().split("T")[0],
            strFechaInicial: new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
            strCodigo: "",
            strCodigoCdp:"",
            strTercero: "",

            //Variables
            selectRetencion: "",
            arrRetenciones: [],
            tipoCuenta:"",
            intAuto:true,
            intPorcentaje:0,
            arrTiposMovimiento: [],
            redondeoMiles: false,
            arrConsecutivos: [],
            alertas:[],
            currentController:null,
            indexCuenta:"",
            objRetencion:{
                codigo:"",
                id:"",
                nombre:"",
                porcentaje:0,
                valor:0,
                base:0,
                base_formato:"$0",
                valor_formato:"$0",
                auto:true,
            },

            errores: {},
            objForm: {
                consecutivo: "",
                fecha_inicial:strFechaInicial,
                fecha_final:strFechaFinal,
                fecha: new Date().toISOString().split("T")[0],
                tercero: { cedulanit: "", nombre: "" },
                concepto: "",
                retenciones: [],

                tipo_movimiento: "",
                medio_pago: "",
                anticipo: false,
                comision: false,
                rp:"",
                cdp:"",
                objeto:"",
                detalle:[],
                pagos_anteriores:[],
                descuentos:[],
                pagos_vigencia_formato:"$0",
                iva_formato: "$0",
                pagos_vigencia:0,
                iva: 0,
                valor_rp: 0,
                saldo_rp: 0,
                valor: 0,
                base: 0,
                iva_descontable: "1",
                iva_cuenta_descontable: "",
            },
        }
    },

    async mounted() {
        const intPageVal = this.$refs.pageType.value;
        if (intPageVal == 2) {
            this.getDatos();
        } else if (intPageVal == 3) {
            this.getSearch(1, "buscar");
        } else {
            this.getDatosIniciales();
        }
    },

    methods: {
        save: async function () {
            const vue = this;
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
                    vue.objForm["total_base"] = vue.totalBase;
                    vue.isLoading = true;
                    const response = await fetch(base_url + "/Tesoreria/Pagos/Obligaciones/Obligaciones/guardar", { method: "POST", body: JSON.stringify(vue.objForm) });
                    const objData = await response.json();
                    vue.isLoading = false;

                    if (objData.status) {
                        Swal.fire("Guardado", objData.msg, "success");
                        if(objData.id){
                            /* setTimeout(function () {
                                window.location.reload();
                            }, 1500); */
                        }
                    } else {
                        vue.errores = objData.errores ? objData.errores : [];
                        vue.objForm.detalle = objData.errores.orden_pago;
                        Swal.fire("Error", objData.msg, "error");
                    }
                }
            });
        },

        getDatos: async function () {
            const codigo = this.$refs.intConsecutivo.value;
            let formData = new FormData();
            formData.append("codigo", codigo);
            formData.append("tipo_egreso", this.intTipoEgreso);
            this.isLoading = true;
            const response = await fetch(base_url + "/Tesoreria/Pagos/PagoTerceros/PagoTerceros/getDatos", { method: "POST", body: formData });
            const objData = await response.json();
            this.isLoading = false;
            if (objData.status) {
                this.objForm = objData.data;
                this.objForm.total_pago = this.objForm.valor;
                this.objForm.ajustes = this.objForm.ajustes == 1 ? true : false;
                this.arrMeses = objData.meses;
                this.arrConsecutivos = objData.consecutivos;
            } else {
                window.location.href = base_url + "/tesoreria/pagos/terceros/ver/" + objData.consecutivo;
            }
        },

        getDatosIniciales: async function () {
            this.isLoading = true;
            const response = await fetch(base_url + "/Tesoreria/Pagos/Obligaciones/Obligaciones/getDatosIniciales");
            const objData = await response.json();
            this.isLoading = false;
            if (objData.status) {
                this.arrTiposMovimiento = objData.tiposMovimiento;
                this.arrRetenciones = objData.retenciones;
                this.redondeoMiles = objData.redondeoMiles;
                this.objForm.cuentapagar = objData.cuentapagar;
                this.objForm.idcomp = objData.idcomp;
                this.objForm.vigencia = objData.vigencia;
                this.objForm.fecha = objData.fecha;
                const tipo201 = this.arrTiposMovimiento.find(e => e.codigo == "201");
                this.objForm.tipomovimiento = tipo201 ? "201" : (this.arrTiposMovimiento[0] ? this.arrTiposMovimiento[0].codigo : "");
            }
        },

        selectItem: async function (data, type = "") {
            if (type == "tercero") {
                this.objForm.tercero = data;

                const formData = new FormData();
                formData.append("tercero",this.objForm.tercero.cedulanit);

                this.isLoading = true;
                const response = await fetch(base_url + "/Tesoreria/Pagos/Obligaciones/Obligaciones/getAlertas", { method: "POST", body: formData });
                const objData = await response.json();
                this.isLoading = false;

                this.alertas = objData;

                this.isModalTercero = false;
            } else if (type == "rps") {
                const formData = new FormData();
                formData.append("rp",data.rp);

                this.isLoading = true;
                const response = await fetch(base_url + "/Tesoreria/Pagos/Obligaciones/Obligaciones/getRp", { method: "POST", body: formData });
                const objData = await response.json();
                this.isLoading = false;
                this.alertas = objData.alertas;
                this.objForm = objData.data;
                this.isModalRps = false;
            } else if(type == "cuentas_contables"){
                this.isModalCuentasContables = false;

                if(this.tipoCuenta == "descontable"){
                    this.objForm.iva_cuenta_descontable = data.cuenta;
                }else{
                    const detalle = this.objForm.detalle;
                    const index = this.indexCuenta;
                    const tipoCuenta = "cuenta_"+this.tipoCuenta;
                    
                    detalle[index].cuenta_destino[tipoCuenta] = data.cuenta;
                }
            }
        },

        getSearch: async function (intPagina = 1, tipoBusqueda = "buscar", inputBusqueda = "") {

            if (this.currentController) {
                this.currentController.abort();
            }

            this.currentController = new AbortController();
            const { signal } = this.currentController;

            let strBuscar = inputBusqueda != "" ? inputBusqueda : this.strBuscar;
            this.intPagina = intPagina;
            const formData = new FormData();
            formData.append("paginas", this.selectPorPagina);
            formData.append("pagina", this.intPagina);
            formData.append("fecha_inicial", this.strFechaInicial);
            formData.append("fecha_final", this.strFechaFinal);
            formData.append("codigo", this.strCodigo);
            formData.append("codigo_cdp", this.strCodigoCdp);
            formData.append("tercero", this.strTercero);
            formData.append("tipo", tipoBusqueda);
            formData.append("buscar", strBuscar);

            this.isLoading = true;
            const response = await fetch(
                base_url + "/Tesoreria/Pagos/Obligaciones/Obligaciones/getBuscar", { 
                method: "POST", 
                body: formData,signal 
            });
            const objData = await response.json();
            this.isLoading = false;

            this.arrData = objData.data;
            this.intInicioPagina = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.intTotalResultados = objData.total_records;

            this.getBotones();
        },

        getBotones: function () {
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        addItem: function () {
            if(this.selectRetencion == ""){
                Swal.fire("Atención!","Debe seleccionar una retención / descuento","warning")
                return false;
            }
            
            const retenciones = this.objForm.descuentos;
            const id = this.objRetencion.id;
            const valid = retenciones.filter(function(e){return e.id == id}).length > 0;

            if(valid){
                Swal.fire("Atención!","La retención / descuento ya fue agregada, intente con otra.","warning");
                return false;
            }

            this.calcularRetencion("auto",this.objRetencion);
            this.objForm.descuentos.push({...this.objRetencion});
        },

        onSelectRetencion:function(){
            const codigo = this.selectRetencion;
            if (!codigo) {
                this.objRetencion = {};
                return;
            }

            const encontrada = this.arrRetenciones.find((e) => e.id === codigo);
            if (!encontrada) return;

            this.objRetencion = {
                ...encontrada,
                nombre: `${encontrada.codigo} - ${encontrada.nombre}`,
                base: this.totalBase,
                valor: 0
            };

            this.calcularRetencion("auto",this.objRetencion);
        },

        calcularRetencion: function (tipo, data) {
            if (!data || data.id === "" || data.valor < 0) return;

            const porcentaje = (parseFloat(data.porcentaje) || 0) / 100;

            let base = parseDecimal(data.base) || 0;
            let valor = parseDecimal(data.valor) || 0;

            if (tipo === "base") {
                base = parseDecimal(data.base_formato) || 0;
                valor = porcentaje * base;
                valor = valor > 0 ? Math.round(valor / 1000) * 1000 : 0;

                data.base = base;
                data.valor = valor;
                data.valor_formato = formatNumber(valor);
            } 
            else if (tipo === "valor") {
                valor = parseDecimal(data.valor_formato) || 0;
                base = porcentaje > 0 ? valor / porcentaje : 0;

                data.valor = valor;
                data.base = base;
                data.base_formato = formatNumber(base);
            } 
            else if (tipo === "auto") {
                if (data.auto) {
                    base = this.totalBase;
                    valor = porcentaje * base;
                    valor = valor > 0 ? Math.round(valor / 1000) * 1000 : 0;
                } else {
                    valor = parseDecimal(data.valor) || 0;
                    base = porcentaje > 0 ? valor / porcentaje : 0;
                }

                data.base = base;
                data.valor = valor;
                data.base_formato = formatNumber(base);
                data.valor_formato = formatNumber(valor);
            }
        },

        updateBaseRete:function(){
            const descuentos = this.objForm.descuentos;
            let base = this.totalBase;
            console.log(base)

            for(let i=0;i < descuentos.length;i++){
                const data = descuentos[i];
                if(data["auto"]){
                    const porcentaje = (parseFloat(data.porcentaje) || 0) / 100;
                    let valor = porcentaje * base;
                    valor = valor > 0 ? Math.round(valor / 1000) * 1000 : 0;

                    data.base = base;
                    data.valor = valor;
                    data.base_formato = formatNumber(base);
                    data.valor_formato = formatNumber(valor);
                    descuentos[i] = data;
                }
            }

            this.objForm.descuentos;
        },

        delItem: function (id) {
            let index = this.objForm.descuentos.findIndex(e => e.id == id);
            this.objForm.descuentos.splice(index, 1);
        },

        formatInputNumber:function(data,conFormato, sinFormato) {
            data[conFormato] = formatNumber(cleanFormatNumber(data[conFormato]));
            data[sinFormato] = cleanFormatNumber(data[conFormato]);
        },

        showTab: function (tab) {
            let tabs = this.$refs.rTabs.children;
            let tabsContent = this.$refs.rTabsContent.children;
            for (let i = 0; i < tabs.length; i++) {
                tabs[i].classList.remove("active");
                tabsContent[i].classList.remove("active")
            }
            tabs[tab - 1].classList.add("active");
            tabsContent[tab - 1].classList.add("active")
        },

        nextItem: function (type,tipo="") {
            let id = this.objForm.consecutivo;
            let index = this.arrConsecutivos.findIndex(function (e) { return e.id == id });
            if (type == "next" && this.arrConsecutivos[++index]) {
                id = this.arrConsecutivos[index++].id;
            } else if (type == "prev" && this.arrConsecutivos[--index]) {
                id = this.arrConsecutivos[index--].id;
            }

            if(tipo == "contabilidad"){
                window.location.href = base_url + '/contabilidad/herramientas/pago-recaudo-terceros/ver/' + id;
            }else{
                window.location.href = base_url + '/tesoreria/pagos/terceros/ver/' + id;
            }
        },

        pdf: function (id) {
            window.open(base_url + "/tesoreria/pagos/terceros/pdf/" + id, '_blank');
        },

        view: function (id,tipo="") {
            if(tipo == "contabilidad"){
                window.location.href = base_url + '/contabilidad/herramientas/pago-recaudo-terceros/ver/' + id;
            }else{
                window.location.href = base_url + '/tesoreria/pagos/terceros/ver/' + id;
            }
        },

        del: function (id) {
            const vueObj = this;
            Swal.fire({
                title: "¿Esta seguro de anular?",
                text: "",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: "Sí, anular",
                cancelButtonText: "No, cancelar"
            }).then(async function (result) {
                if (result.isConfirmed) {
                    const formData = new FormData();
                    formData.append("id", id);
                    vueObj.isLoading = true;
                    const response = await fetch(base_url + "/Tesoreria/Pagos/PagoTerceros/PagoTerceros/delDatos", { method: "POST", body: formData });
                    const objData = await response.json();
                    vueObj.isLoading = false;
                    if (objData.status) {
                        Swal.fire("Guardado", objData.msg, "success");
                        vueObj.getSearch(vueObj.intPagina, "buscar");
                    }
                }
            });
        },
    },

    computed:{
        totalPagosAnteriores:function(){
            let total = 0;
            const datos = this.objForm.pagos_anteriores;
            
            for(let i=0; i < datos.length;i++){
                let e = datos[i];
                if(e.pagos) total += parseFloat(e.valor);
            }

            return total;
        },

        totalOrden:function(){
            let total = 0;
            const datos = this.objForm.detalle;
            
            for(let i=0; i < datos.length;i++){
                let e = datos[i];
                total += parseFloat(e.saldo);
            }

            return total;
        },

        totalBase:function(){
            let total = 
            (parseFloat(this.totalPagosAnteriores)+
            parseFloat(this.totalOrden)+
            parseFloat(this.objForm.pagos_vigencia)) - 
            parseFloat(this.objForm.iva);
            return total;
        },

        totalPago:function(){
            let total = parseFloat(this.totalOrden)-(parseFloat(this.totalRetenciones));
            return total
        },
        

        totalRetenciones:function(){
            let total = 0;
            const datos = this.objForm.descuentos;
            
            for(let i=0; i < datos.length;i++){
                let e = datos[i];
                total += parseFloat(e.valor);
            }

            return total;
        }
    }
}

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.config.globalProperties.$cleanFormatNumber = cleanFormatNumber;
App.config.globalProperties.$parseDecimal = parseDecimal;
App.mount("#myapp");
