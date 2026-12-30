import { formatNumber } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { EstadoFormulario, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
import { cuentasPaginadas, ventanaCuentas } from "../cuentas_bancarias.js";
// This screen runs on Vue 2: the badge is registered globally before the instance is created.
Vue.component("estado-formulario", EstadoFormulario);
// La ventana de cuentas (modal_cuentas.php) muestra el saldo con él, como en Vue 3.
Vue.prototype.$formatNumber = formatNumber;
var app = new Vue({
    el:"#myapp",
    mixins:[ventanaCuentas],
    data() {
        return {
            isLoading:false,
            intTipoPagina:0,
            isModalNominasAprobadas:false,
            isModalTercero:false,

            //Paginación
            intPagina:1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            intTotalResultados:0,
            selectPorPagina:25,
            arrData:[],

            //Filtros
            strFechaInicial:new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
            strFechaFinal:new Date().toISOString().split("T")[0],
            strBuscar:"",
            strCodigo:"",
            strEstado:"",
            strLiquidacion:"",
            strTercero:"",
            arrEstados:[],


            //Variables
            arrConsecutivos:[],
            intConsecutivo:0,
            selectFormaPago:"transferencia",
            selectMedioPago:"CSF",
            objNomina:{
                id:"",
                descripcion:"",
                detalle:{
                    liquidacion:[],
                    neto:[],
                }
            },
            objEgreso:{
                id_orden:"",
                cuentabanco:"",
                nombre_banco:"",
                concepto:"",
                valortotal:"",
                medio_pago:"",
                estado:"",
                detalle:[],
            },
            objRutas:{
                1:base_url+"/tesoreria/pagos/nomina/empleados/ver/1/",
                2:base_url+"/tesoreria/pagos/nomina/planilla/ver/2/",
                3:base_url+"/tesoreria/pagos/nomina/descuentos/ver/3/",
            },
            objBanco:{cuenta_banco:"",nombre:""},
            objTercero:{cedulanit:"",nombre:""},
            intValorTotal:0,
            intTipoEgreso:1,
            strTransferencia:"",
            isCheckAll:true,
            strFecha:new Date().toISOString().split("T")[0],
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        this.intTipoEgreso = this.$refs.tipoEgreso.value;
        this.intTipoPagina = Number(intPageVal);
        protegerSalida(() => this.hayCambios);
        if(intPageVal == 2){
            this.getDatos();
        }else if(intPageVal == 3){
            this.getSearch(1,"buscar");
        }else{

        }
    },
    computed: {
        /** La elegida, para resaltarla en la ventana. */
        objCuenta:function(){
            return this.arrCuentas.find((cuenta) => cuenta.number == this.objBanco.cuenta_banco) || null;
        },
        /**
         * Create only: an approved payroll, bank account, third party or transfer number was entered
         * (the default date, payment form and medium do not count). View and search have nothing to lose.
         */
        hayCambios:function(){
            return this.intTipoPagina == 1 && (String(this.objNomina.id).trim() != "" || String(this.objBanco.cuenta_banco).trim() != "" || String(this.objTercero.cedulanit).trim() != "" || String(this.strTransferencia).trim() != "");
        },
    },
    methods: {
        abrirCuentas:async function(){
            if(this.arrCuentas.length == 0){
                this.isLoading = true;
                this.arrCuentas = await cuentasPaginadas(base_url+"/Tesoreria/Pagos/EgresoNomina/EgresoNomina/getBuscar");
                this.isLoading = false;
            }
            this.mostrarCuentas();
        },

        elegirCuenta:function(cuenta){
            if(!this.tieneNumero(cuenta)){
                return;
            }
            this.objBanco = {...cuenta.banco};
            this.isModalCuentas = false;
        },

        save:async function(){
            if(this.objNomina.id == "" || this.selectFormaPago == "" || this.objNomina.descripcion == ""){
                Swal.fire("Atención!","Todos los campos con (*) son obligatorios","warning");
                return false;
            }
            if(this.selectFormaPago != "caja" && this.objBanco.cuenta_banco == ""){
                Swal.fire("Atención!","Debe seleccionar la cuenta bancaria","warning");
                return false;
            }
            if(this.intTipoEgreso == 2 && this.objTercero.cedulanit == "" ){
                Swal.fire("Atención!","Debe seleccionar el tercero","warning");
                return false;
            }
            let objNomina = JSON.parse(JSON.stringify(this.objNomina));
            let arrData = objNomina.detalle.liquidacion.filter(e=>e.selected);

            if(arrData.length == 0){
                Swal.fire("Atención!","Debe pagar al menos un tercero","warning");
                return false;
            }
            objNomina.detalle.liquidacion = arrData;
            Swal.fire({
                title:"¿Estás segur@ de guardar?",
                text:"",
                icon: 'warning',
                showCancelButton:true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText:"Sí, guardar",
                cancelButtonText:"No, cancelar"
            }).then(async function(result){
                if(result.isConfirmed){
                    const obj = {
                        "banco":app.objBanco,
                        "nomina":objNomina,
                        "tercero":app.objTercero.cedulanit,
                        "fecha":app.strFecha,
                        "forma_pago":app.selectFormaPago,
                        "medio_pago":app.selectMedioPago,
                        "numero_transfrencia":app.strTransferencia,
                        "consecutivo":app.intConsecutivo,
                        "total":app.intValorTotal,
                        "tipo_egreso":app.intTipoEgreso
                    }

                    app.isLoading = true;
                    const response = await fetch(base_url+"/Tesoreria/Pagos/EgresoNomina/EgresoNomina/setEgreso",{method:"POST",body:JSON.stringify(obj)});
                    const objData = await response.json();
                    app.isLoading = false;
                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        if(objData.id && app.intConsecutivo == 0){
                            permitirSalida();
                            setTimeout(function(){
                                window.location.href=app.objRutas[app.intTipoEgreso]+objData.id;
                            },1500);
                        }else{
                            app.getDatos();
                        }
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });
        },
        
        getSearch:async function (intPagina=1,tipoBusqueda="buscar",inputBusqueda = ""){

            let strBuscar = inputBusqueda != "" ? inputBusqueda : this.strBuscar;
            this.intPagina = intPagina;
            const formData = new FormData();
            formData.append("paginas",this.selectPorPagina);
            formData.append("pagina",this.intPagina);
            formData.append("fecha_inicial",this.strFechaInicial);
            formData.append("fecha_final",this.strFechaFinal);
            formData.append("codigo",this.strCodigo);
            formData.append("tercero",this.strTercero);
            formData.append("tipo",tipoBusqueda);
            formData.append("tipo_egreso",this.intTipoEgreso);
            formData.append("buscar",strBuscar);
            formData.append("estado",this.strEstado);
            formData.append("liquidacion",this.strLiquidacion);
            this.isLoading = true;
            const response = await fetch(base_url+"/Tesoreria/Pagos/EgresoNomina/EgresoNomina/getBuscar",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            this.arrData = objData.data;
            this.arrExportData = objData.full_data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.intTotalResultados = objData.total_records;
            this.arrEstados = objData.estados;
            if(tipoBusqueda == "nominas" && inputBusqueda != ""){
                this.objNomina = this.arrData.length > 0 ? this.arrData[0] : {id:"",descripcion:"",detalle:{
                    liquidacion:[],
                    neto:[],
                }};
                this.objNomina['detalle'] = {liquidacion:[],mes:""}
                this.getNominaDetalle();
            }else if(tipoBusqueda == "bancos" && inputBusqueda != ""){
                this.objBanco = this.arrData.length > 0 ? this.arrData[0] : {cuenta_banco:"",nombre:""};
            }else if(tipoBusqueda == "terceros" && inputBusqueda != ""){
                this.objTercero = this.arrData.length > 0 ? this.arrData[0] : {cedulanit:"",nombre:""};
            }
            this.getBotones();
        },

        getDatos:async function(){
            const codigo = this.$refs.intConsecutivo.value;
            let formData = new FormData();
            formData.append("codigo",codigo);
            formData.append("tipo_egreso",this.intTipoEgreso);
            this.isLoading = true;
            const response = await fetch(base_url+"/Tesoreria/Pagos/EgresoNomina/EgresoNomina/getDatos",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            if(objData.status){
                this.objEgreso = objData.data;
                this.strFecha = this.objEgreso.fecha;
                this.arrConsecutivos = objData.consecutivos;
                this.intConsecutivo = this.objEgreso.id_egreso;
                this.strTransferencia = this.objEgreso.cheque;
                this.selectFormaPago = this.objEgreso.pago;
                this.selectMedioPago = this.objEgreso.medio_pago;
            }else{
                window.location.href=this.objRutas[this.intTipoEgreso]+objData.consecutivo;
            }
        },

        getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        selectItem: function ({...data},type=""){
            if(type=="nominas"){
                this.isModalNominasAprobadas = false;
                this.objNomina = data;
                this.objNomina['detalle'] = {liquidacion:[],mes:""}
                this.getNominaDetalle();
            }else if(type=="tercero"){
                this.objTercero = data;
                this.isModalTercero = false;
            }
        },

        getNominaDetalle:async function(){
            const formData = new FormData();
            formData.append("data",JSON.stringify(this.objNomina));
            formData.append("tipo",this.intTipoEgreso);
            this.isLoading = true;
            const response = await fetch(base_url+"/Tesoreria/Pagos/EgresoNomina/EgresoNomina/getLiquidacion",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            this.objNomina.detalle = objData;
            if(app.objNomina.detalle.liquidacion.length == 0){
                if(this.intTipoEgreso == 3){
                    Swal.fire("Atención!","Todos los descuentos ya tienen egreso","warning");
                }else if(this.intTipoEgreso == 2){
                    Swal.fire("Atención!","Todos los parafiscales ya tienen egreso","warning");
                }else if(this.intTipoEgreso == 1){
                    Swal.fire("Atención!","Todos los pagos ya tienen egreso","warning");
                }
            }
            this.getTotales();
        },

        formatMoney:function(valor){
            if(valor === null || valor === undefined || valor === "") return "$0";
            valor = String(valor).trim();
            const prefix = valor.startsWith("-") ? "-$" : "$";
            // Separar la parte entera y decimal
            const [integerPart, decimalPart] = valor.replace("-","").split(",");

            // Formatear la parte entera
            const formattedInteger = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, ".");
            return decimalPart !== undefined
            ? `${prefix}${formattedInteger},${decimalPart}`
            : `${prefix}${formattedInteger}`;
        },

        changeAll:function(){
            this.objNomina.detalle.liquidacion.forEach(e => {
                e.selected = this.isCheckAll;
            });
            this.getTotales();
        },

        changeStatus:function(index){
            const data = this.objNomina.detalle.liquidacion[index];
            data.selected = !data.selected;
            this.objNomina.detalle.liquidacion.forEach(function(e){
                if(e.documento == data.tercero || data.tercero == e.documento_entidad){ e.selected = data.selected; }
            });
            this.objNomina.detalle.liquidacion[index] = data;
            const flag = this.objNomina.detalle.liquidacion.every((e)=>e.selected == true);
            this.isCheckAll = flag;
            this.getTotales();
        },

        getTotales:function(){
            this.intValorTotal = 0;
            this.objNomina.detalle.liquidacion.forEach(e => {
                if(e.selected && e.type =='total'){
                    this.intValorTotal += parseFloat(e.total_neto);
                }
            });
        },

        anular:function(item){
            const idEgreso = (typeof item === "object" && item !== null) ? item.id_egreso : (item || app.objEgreso.id_egreso || app.intConsecutivo);
            if(!idEgreso || app.objEgreso.estado !== "S") return;
            Swal.fire({
                title:"¿Estás segur@ de anular?",
                text:"",
                icon: 'warning',
                showCancelButton:true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText:"Sí",
                cancelButtonText:"No, cancelar"
            }).then(async function(result){
                if(result.isConfirmed){
                    const formData = new FormData();
                    formData.append("id",idEgreso);
                    app.isLoading = true;
                    const response = await fetch(base_url+"/Tesoreria/Pagos/EgresoNomina/EgresoNomina/setAnular",{method:"POST",body:formData});
                    const objData = await response.json();
                    app.isLoading = false;
                    if(objData.status){
                        app.objEgreso.estado = "N";
                        Swal.fire("",objData.msg,"success");
                        setTimeout(function(){
                            window.location.href = app.objRutas[app.intTipoEgreso] + idEgreso;
                        },1500);
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });

        },

        nextItem:function(type){
            let id = this.intConsecutivo;
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            console
            if(type=="next" && app.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && app.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }
            window.location.href=this.objRutas[this.intTipoEgreso]+id;
        },

        exportData:function(){
            let urlExport =base_url+"/Tesoreria/Pagos/EgresoNomina/EgresoNomina/excel/"+this.intTipoEgreso;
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
            addField("data",JSON.stringify(this.arrExportData));
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },
    },
})
