import MultiselectOption from "../../../Components/multiselect/multiselect_option.js";
import Multiselect from "../../../Components/multiselect/multiselect.js";
import { formatNumber,cleanFormatNumber } from "../../../utils/generales.js";
var app = {
    components:{
        "multiselect":Multiselect,
        "multiselect-option":MultiselectOption,
    },
    data() {
        return {
            //Filtros y paginacion
            intPagina:1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            selectPorPagina:25,
            arrData:[],
            arrBotones:[],

            //Variables
            isLoading:false,
            intPageVal: "",
            intTipoPago:1,
            txtConsecutivo:0,
            txtMes:"",
            txtVigencia:0,
            arrSearch:[],
            arrSearchCopy:[],
            txtSearch:"",
            txtFecha:new Date().toISOString().split("T")[0],
            searchFechaInicial:new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
            searchFechaFinal:new Date().toISOString().split("T")[0],
            searchCodigo:"",
            txtResultados:0,
            arrConsecutivos:[],
            arrNovedades:[],
            arrLiquidacion:[],
            arrDescuentos:[],
            arrRetenciones:[],
            arrLiquidaciones:[],
            arrNeto:[],
            arrParafiscales:[],
            arrInfo:[],
            objNovedad:{det:[]},
            txtEstado:"",
            selectNovedad:"",
            selectLiquidaciones:[],
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        this.intTipoPago = this.$refs.tipoPago.value;
        if(intPageVal == 2){
            this.getEdit();
        }else if(intPageVal == 3){
            this.getSearch();
        }else{
            this.getData();
        }
    },
    methods: {
        getEdit:async function(){
            const codigo = this.$refs.intConsecutivo.value;
            let formData = new FormData();
            formData.append("codigo",codigo);
            formData.append("tipo",this.intTipoPago);
            this.isLoading = true;
            const response = await fetch(base_url+"/GestionHumana/Procesos/Nomina/Liquidacion/Liquidacion/getEdit",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            if(objData.status){
                const detalle = objData.data.detalle;
                this.txtConsecutivo = objData.data.id;
                this.txtMes = objData.data.mes;
                this.txtFecha = objData.data.fecha;
                this.txtVigencia = objData.data.vigencia;
                this.txtEstado = objData.data.estado;
                this.arrConsecutivos = objData.consecutivos;
                this.txtEstado = objData.data.estado;
                this.arrNeto = detalle.neto;
                this.arrLiquidacion = detalle.liquidacion;
                this.arrInfo = objData.data;
            }else{
                if(this.intTipoPago == 1){
                    window.location.href=base_url+'/gestion-humana/procesos/nomina/pagos/ver/'+objData.consecutivo;
                }else{
                    window.location.href=base_url+'/gestion-humana/procesos/nomina/planilla/ver/'+objData.consecutivo;
                }
            }
        },

        getSearch:async function(intPagina=1,tipoBusqueda="buscar",inputBusqueda = ""){
            this.intPagina = intPagina;
            const formData = new FormData();
            formData.append("action","search");
            formData.append("fecha_inicial",this.searchFechaInicial);
            formData.append("fecha_final",this.searchFechaFinal);
            formData.append("codigo",this.searchCodigo);
            formData.append("paginas",this.selectPorPagina);
            formData.append("pagina",this.intPagina);
            formData.append("tipo",this.intTipoPago);
            this.isLoading = true;
            const response = await fetch(base_url+"/GestionHumana/Procesos/Nomina/Liquidacion/Liquidacion/getSearch",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            this.arrData = objData.data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.getBotones();
        },
        
        getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        getData:async function(){
            const formData = new FormData();
            formData.append("action","get");
            formData.append("tipo",this.intTipoPago);
            this.isLoading = true;
            const response = await fetch(base_url+"/GestionHumana/Procesos/Nomina/Liquidacion/Liquidacion/getData",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            if(this.intTipoPago == 1){
                this.arrNovedades = objData;
            }else{
                this.arrLiquidaciones = objData;
            }
        },

        getSelectedNovedad:async function(){
            if(this.selectNovedad !="" || this.filterLiquidaciones.length > 0){
                const formData = new FormData();
                formData.append("tipo",this.intTipoPago);
                formData.append("codigo",this.selectNovedad);
                formData.append("liquidaciones",JSON.stringify(this.filterLiquidaciones));
                this.isLoading = true;
                const response = await fetch(base_url+"/GestionHumana/Procesos/Nomina/Liquidacion/Liquidacion/getSelectNov",{method:"POST",body:formData});
                const objData = await response.json();
                this.isLoading = false;
                this.arrLiquidacion = objData.liquidacion;
                this.arrDescuentos = objData.descuentos;
                this.arrParafiscales = objData.parafiscales;
                this.arrRetenciones = objData.retenciones;
                this.arrNeto = objData.neto;
            }
        },

        exportData:function(){
            const form = document.createElement("form");
            form.method ="post";
            form.target="_blank";
            form.action=base_url+"/gestion-humana/procesos/nomina/pagos/excel";

            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }
            addField("action","excel");
            addField("fecha_inicial",this.txtFechaInicial);
            addField("fecha_final",this.txtFechaFinal);
            addField("tipo",this.intTipoPago);
            addField("data",JSON.stringify(this.arrInfo));
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },

        save:async function(){
            const vueObject = this;
            if(this.selectNovedad=="" && this.filterLiquidaciones.length == 0 && this.txtConsecutivo == 0){
                Swal.fire("Atención!","Debe seleccionar la novedad a liquidar","warning");
                return false;
            }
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
                    const formData = new FormData();
                    formData.append("action","save");
                    formData.append("novedad",JSON.stringify(vueObject.arrNovedades.filter(function(e){return e.id == vueObject.selectNovedad})[0]));
                    formData.append("data",JSON.stringify(vueObject.arrLiquidacion));
                    formData.append("descuentos",JSON.stringify(vueObject.arrDescuentos));
                    formData.append("retenciones",JSON.stringify(vueObject.arrRetenciones));
                    formData.append("liquidaciones",JSON.stringify(vueObject.filterLiquidaciones));
                    formData.append("tipo_pago",vueObject.intTipoPago);
                    formData.append("consecutivo",vueObject.txtConsecutivo);
                    formData.append("fecha",vueObject.txtFecha);
                    vueObject.isLoading = true;
                    const response = await fetch(base_url+"/GestionHumana/Procesos/Nomina/Liquidacion/Liquidacion/save",{method:"POST",body:formData});
                    const objData = await response.json();
                    vueObject.isLoading = false;
                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        if(vueObject.txtConsecutivo == 0){
                            setTimeout(function(){
                                if(vueObject.intTipoPago == 1){
                                    window.location.href=base_url+'/gestion-humana/procesos/nomina/pagos/ver/'+objData.id;
                                }else{
                                    window.location.href=base_url+'/gestion-humana/procesos/nomina/planilla/ver/'+objData.id;
                                }
                            },1500);
                        }
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });
        },

        changeStatus:function(item,modo){
            const vueObject = this;
            Swal.fire({
                title:modo == 0 ? "¿Estás seguro de anular esta liquidación?" : "¿Estás seguro de eliminar esta liquidación?",
                text:"Tendrás que volverla a hacer...",
                icon: 'warning',
                showCancelButton:true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText:"Sí",
                cancelButtonText:"No, cancelar"
            }).then(async function(result){
                if(result.isConfirmed){
                    const formData = new FormData();
                    formData.append("action","change");
                    formData.append("modo",modo);
                    formData.append("id",item.id);
                    formData.append("tipo",vueObject.intTipoPago);
                    const response = await fetch(base_url+"/GestionHumana/Procesos/Nomina/Liquidacion/Liquidacion/changeData",{method:"POST",body:formData});
                    const objData = await response.json();
                    if(objData.status){
                        vueObject.getSearch();
                        Swal.fire(objData.msg,"","success");
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }else{
                    vueObject.getSearch();
                }
            });

        },

        nextItem:function(type){
            let id = this.txtConsecutivo;
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            if(type=="next" && this.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && this.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }
            if(this.intTipoPago == 1){
                window.location.href=base_url+'/gestion-humana/procesos/nomina/pagos/ver/'+id;
            }else{
                window.location.href=base_url+'/gestion-humana/procesos/nomina/planilla/ver/'+id;
            }
        },

        formatMoney:function(valor){
            valor = new String(valor);
            // Separar la parte entera y decimal
            const [integerPart, decimalPart] = valor.split(",");

            // Formatear la parte entera
            const formattedInteger = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, ".");
            return decimalPart !== undefined
            ? `$${formattedInteger},${decimalPart}`
            : `$${formattedInteger}`;
        },

        showTab:function(tab){
            let tabs = this.$refs.rTabs.children;
            let tabsContent = this.$refs.rTabsContent.children;
            for (let i = 0; i < tabs.length; i++) {
                tabs[i].classList.remove("active");
                tabsContent[i].classList.remove("active")
            }
            tabs[tab-1].classList.add("active");
            tabsContent[tab-1].classList.add("active")
        },

        viewEdit:function(id){
            if(this.intTipoPago == 1){
                window.location.href=base_url+'/gestion-humana/procesos/nomina/pagos/ver/'+id;
            }else{
                window.location.href=base_url+'/gestion-humana/procesos/nomina/planilla/ver/'+id;
            }
        },

        /* updateValores:function(){
            let totalArl = 0;
            let totalSaludEmpresa = 0;
            let totalSaludEmpleado = 0;
            let totalPensionEmpresa = 0;
            let totalPensionEmpleado = 0;
            let totalPension = 0;
            let totalSalud = 0;
            let totalFondo = 0;
            let totalAporteCcf = 0;
            let totalAporteSena = 0;
            let totalAporteIcbf = 0;
            let totalAporteInst = 0;
            let totalAporteEsap = 0;
            let totalNeto = 0;
            let totalDescuentos = 0;
            let totalEmpleado = 0;
            let totalResultado = 0;
            let arrNeto = {
                neto_arl:0,
                neto_ccf:0,
                neto_esap:0,
                neto_fsp:0,
                neto_icbf:0,
                neto_inst:0,
                neto_sena:0,
                neto_pension_empleado:0,
                neto_pension_empresa:0,
                neto_salud_empleado:0,
                neto_salud_empresa:0,
                neto_salud:0,
                neto_pension:0,
                neto_total_pagado:0,
                neto_pago:0,
                neto_total_descuentos:0,
                neto_empleado:0,
                neto_resultado:0,
            }

            this.arrLiquidacion.forEach(e => {
                if(e.type=="det"){
                    e.valor_neto = parseFloat(e.valor_neto);
                    e.valor_empleado = parseFloat(e.valor_empleado);
                    if(this.txtConsecutivo == 0){
                        e.valor_total_pension = parseFloat(e.valor_pension_empresa) + parseFloat(e.valor_pension_empleado);
                        e.valor_total_salud = parseFloat(e.valor_salud_empresa) + parseFloat(e.valor_salud_empleado);
                    }else{
                        e.valor_total_pension = parseFloat(e.valor_pension_empresa) + parseFloat(e.pension_empleado);
                        e.valor_total_salud = parseFloat(e.valor_salud_empresa) + parseFloat(e.salud_empleado);
                    }
                    let descuentos = parseFloat(e.valor_retencion)+parseFloat(e.valor_descuento);
                    let valor = parseFloat(e.total);
                    if(this.intTipoPago == 1){
                        let parafiscales =e.valor_salud_empleado+e.valor_pension_empleado+e.valor_fondo;
                        e.valor_neto = valor-(descuentos+parafiscales);
                        if(e.nombre.includes("VACACIONES - SUELDO PERSONAL DE NOMINA")){
                            e.valor_neto = 0;
                        }
                        e.valor_total_descuentos = descuentos+parafiscales;
                    }else{
                        let parafiscales =e.valor_arl+e.valor_salud_empresa+e.valor_pension_empresa
                        +e.valor_aporte_ccf+e.valor_aporte_sena+e.valor_aporte_icbf+e.valor_aporte_inst+e.valor_aporte_esap;
                        e.valor_neto = parafiscales;
                        e.valor_total_descuentos = parafiscales;
                    }
                    e.resultado = e.valor_neto+e.valor_empleado;
                    totalArl += e.valor_arl;
                    totalSaludEmpresa += e.valor_salud_empresa;
                    totalSaludEmpleado += e.valor_salud_empleado;
                    totalPensionEmpresa += e.valor_pension_empresa;
                    totalPensionEmpleado += e.valor_pension_empleado;
                    totalPension += totalPensionEmpresa+totalPensionEmpleado;
                    totalSalud += totalSaludEmpleado+totalSaludEmpresa;
                    totalFondo += e.valor_fondo;
                    totalAporteCcf += e.valor_aporte_ccf;
                    totalAporteSena += e.valor_aporte_sena;
                    totalAporteIcbf += e.valor_aporte_icbf;
                    totalAporteInst += e.valor_aporte_inst;
                    totalAporteEsap += e.valor_aporte_esap;
                    totalNeto+=e.valor_neto;
                    totalEmpleado +=e.valor_empleado;
                    totalResultado+=e.resultado;
                    totalDescuentos+=e.valor_total_descuentos;
                }else{
                    e.total.total_arl = totalArl;
                    e.total.total_salud_empresa = totalSaludEmpresa;
                    e.total.total_salud_empleado = totalSaludEmpleado;
                    e.total.total_pension_empresa = totalPensionEmpresa;
                    e.total.total_pension_empleado = totalPensionEmpleado;
                    e.total.total_salud = totalSalud;
                    e.total.total_pension = totalPension;
                    e.total.total_fondo = totalFondo;
                    e.total.total_aporte_ccf = totalAporteCcf;
                    e.total.total_aporte_sena = totalAporteSena;
                    e.total.total_aporte_icbf = totalAporteIcbf;
                    e.total.total_aporte_inst = totalAporteInst;
                    e.total.total_aporte_esap = totalAporteEsap;
                    e.total.total_neto = totalNeto;
                    e.total.total_descuentos = totalDescuentos;
                    e.total.total_empleado = totalEmpleado;
                    e.total.total_resultado = totalResultado;

                    arrNeto.neto_arl += totalArl;
                    arrNeto.neto_salud_empresa += totalSaludEmpresa;
                    arrNeto.neto_salud_empleado += totalSaludEmpleado;
                    arrNeto.neto_pension_empresa += totalPensionEmpresa;
                    arrNeto.neto_pension_empleado += totalPensionEmpleado;
                    arrNeto.neto_salud += totalSalud;
                    arrNeto.neto_pension += totalPension;
                    arrNeto.neto_fsp += totalFondo;
                    arrNeto.neto_ccf += totalAporteCcf;
                    arrNeto.neto_sena += totalAporteSena;
                    arrNeto.neto_icbf += totalAporteIcbf;
                    arrNeto.neto_inst += totalAporteInst;
                    arrNeto.neto_esap += totalAporteEsap;
                    arrNeto.neto_total_pagado += totalNeto;
                    arrNeto.neto_pago += totalNeto;
                    arrNeto.neto_empleado+=totalEmpleado;
                    arrNeto.neto_resultado+=totalResultado;
                    arrNeto.neto_total_descuentos+=totalDescuentos;


                    totalArl = 0;
                    totalSaludEmpresa = 0;
                    totalSaludEmpleado = 0;
                    totalPensionEmpresa = 0;
                    totalPensionEmpleado = 0;
                    totalSalud = 0;
                    totalPension = 0;
                    totalFondo = 0;
                    totalAporteCcf = 0;
                    totalAporteSena = 0;
                    totalAporteIcbf = 0;
                    totalAporteInst = 0;
                    totalAporteEsap = 0;
                    totalNeto = 0;
                    totalEmpleado = 0;
                }
            });
            this.arrNeto.neto_arl = arrNeto.neto_arl;
            this.arrNeto.neto_salud_empresa = arrNeto.neto_salud_empresa ;
            this.arrNeto.neto_salud_empleado = arrNeto.neto_salud_empleado;
            this.arrNeto.neto_pension_empresa = arrNeto.neto_pension_empresa;
            this.arrNeto.neto_pension_empleado = arrNeto.neto_pension_empleado;
            this.arrNeto.neto_salud = arrNeto.neto_salud;
            this.arrNeto.neto_pension = arrNeto.neto_pension;
            this.arrNeto.neto_fsp = arrNeto.neto_fsp;
            this.arrNeto.neto_ccf = arrNeto.neto_ccf;
            this.arrNeto.neto_sena = arrNeto.neto_sena;
            this.arrNeto.neto_icbf = arrNeto.neto_icbf;
            this.arrNeto.neto_inst = arrNeto.neto_inst;
            this.arrNeto.neto_esap = arrNeto.neto_esap;
            this.arrNeto.neto_total_pagado = arrNeto.neto_total_pagado;
            this.arrNeto.neto_pago = arrNeto.neto_pago;
            this.arrNeto.neto_total_descuentos = arrNeto.neto_total_descuentos;
            this.arrNeto.neto_empleado = arrNeto.neto_empleado;
            this.arrNeto.neto_resultado = arrNeto.neto_resultado;
        }, */

        formatInputNumber(data,conFormato, sinFormato) {
            data[conFormato] = formatNumber(cleanFormatNumber(data[conFormato]));
            data[sinFormato] = cleanFormatNumber(data[conFormato]);
            this.updateValores(data);
        },

        updateValores:function(data){
            
            let valor = parseFloat(data.total);
            if(this.intTipoPago == 1){
                let descuentos = parseFloat(data.valor_retencion)+parseFloat(data.valor_descuento);
                let parafiscales =parseFloat(data.valor_salud_empleado)+parseFloat(data.valor_pension_empleado)+parseFloat(data.valor_fondo);
                data.valor_neto = valor-(descuentos+parafiscales);
                if(data.nombre.includes("VACACIONES - SUELDO PERSONAL DE NOMINA")){
                    data.valor_neto = 0;
                }
                data.valor_total_descuentos = descuentos+parafiscales;
            }else{
                let saludEmpresa = parseFloat(data.valor_salud_empresa);
                let saludEmpleado = data.salud_empleado ? parseFloat(data.salud_empleado) : parseFloat(data.valor_salud_empleado);
                let pensionEmpresa = parseFloat(data.valor_pension_empresa);
                let pensionEmpleado = data.pension_empleado ? parseFloat(data.pension_empleado) : parseFloat(data.valor_pension_empleado);
                let fondo = data.fondo_empleado ? parseFloat(data.fondo_empleado) : parseFloat(data.valor_fondo);
                let parafiscales =parseFloat(data.valor_arl)+saludEmpresa+pensionEmpresa
                +parseFloat(data.valor_aporte_ccf)+parseFloat(data.valor_aporte_sena)+parseFloat(data.valor_aporte_icbf)+parseFloat(data.valor_aporte_inst)
                +parseFloat(data.valor_aporte_esap);
                
                let salud = saludEmpresa+saludEmpleado;
                let pension = pensionEmpresa+pensionEmpleado+fondo;

                data.valor_empleado = pensionEmpleado+saludEmpleado+fondo;
                data.valor_neto = parafiscales;
                data.valor_total_descuentos = parafiscales;
                data.valor_total_salud = salud;
                data.valor_total_pension = pension;
                data.resultado = pensionEmpleado+saludEmpleado+fondo+parafiscales;
            }

            let pagos = this.arrLiquidacion.filter(function(e){return e.type != 'total' && e.documento == data.documento}); 
            let totalSaludEmpleado = 0;
            let totalPensionEmpleado = 0;
            let totalSaludEmpresa = 0;
            let totalPensionEmpresa = 0;
            let totalArl = 0;
            let totalCcf = 0;
            let totalSena = 0;
            let totalIcbf = 0;
            let totalInst = 0;
            let totalEsap = 0;
            let totalFondo = 0;
            let totalRetencion = 0;
            let totalOtrosDesc = 0;
            let totalDescuentos = 0;
            let totalNeto = 0;
            let totalEmpleado = 0;
            let totalResultado = 0;

            pagos.forEach(e => {
                totalSaludEmpleado+=parseFloat(e.valor_salud_empleado);
                totalPensionEmpleado+=parseFloat(e.valor_pension_empleado);
                
                totalFondo+=parseFloat(e.valor_fondo);
                totalRetencion+=parseFloat(e.valor_retencion);
                totalOtrosDesc+=parseFloat(e.valor_descuento);
                totalDescuentos+=parseFloat(e.valor_total_descuentos);
                totalNeto+=parseFloat(e.valor_neto);

                totalArl+=parseFloat(e.valor_arl);
                totalCcf+=parseFloat(e.valor_aporte_ccf);
                totalSena+=parseFloat(e.valor_aporte_sena);
                totalIcbf+=parseFloat(e.valor_aporte_icbf);
                totalInst+=parseFloat(e.valor_aporte_inst);
                totalEsap+=parseFloat(e.valor_aporte_esap);
                totalSaludEmpresa+=parseFloat(e.valor_salud_empresa);
                totalPensionEmpresa+=parseFloat(e.valor_pension_empresa);
                totalEmpleado+=parseFloat(e.valor_empleado);
                totalResultado +=parseFloat(e.resultado);
            });

            const index = this.arrLiquidacion.findIndex(function(e){return e.documento == data.documento && e.type == "total"});
            this.arrLiquidacion[index].total.total_pension_empleado = totalPensionEmpleado;
            this.arrLiquidacion[index].total.valor_total_pension = totalPensionEmpleado;
            this.arrLiquidacion[index].total.total_salud_empleado = totalSaludEmpleado;
            this.arrLiquidacion[index].total.valor_total_salud_empleado = totalSaludEmpleado;
            this.arrLiquidacion[index].total.total_fondo = totalFondo;
            this.arrLiquidacion[index].total.total_otros_desc = totalOtrosDesc;
            this.arrLiquidacion[index].total.total_descuentos = totalDescuentos;
            this.arrLiquidacion[index].total.total_retencion = totalRetencion;
            this.arrLiquidacion[index].total.total_neto = totalNeto;

            this.arrLiquidacion[index].total.total_arl = totalArl;
            this.arrLiquidacion[index].total.total_salud_empresa = totalSaludEmpresa;
            this.arrLiquidacion[index].total.total_pension_empresa = totalPensionEmpresa;
            this.arrLiquidacion[index].total.total_aporte_ccf = totalCcf;
            this.arrLiquidacion[index].total.total_aporte_sena = totalSena;
            this.arrLiquidacion[index].total.total_aporte_icbf = totalIcbf;
            this.arrLiquidacion[index].total.total_aporte_inst = totalInst;
            this.arrLiquidacion[index].total.total_aporte_esap = totalEsap;

            this.arrLiquidacion[index].total.total_salud = totalSaludEmpresa+totalSaludEmpleado;
            this.arrLiquidacion[index].total.total_pension = totalPensionEmpresa+totalPensionEmpleado;
            this.arrLiquidacion[index].total.total_empleado = totalEmpleado;
            this.arrLiquidacion[index].total.total_resultado = totalResultado;
        }

    },
    computed:{
        filterLiquidaciones:function(){
            return this.arrLiquidaciones.filter(function(e){return e.is_checked;});
        },
    
        totales:function(){
            let netoSaludEmpleado = 0;
            let netoPensionEmpleado = 0;
            let netoFsp = 0;
            let netoRetencion = 0;
            let netoOtrosDescuentos = 0;
            let netoTotalDescuentos = 0;
            let netoTotalPagado = 0;

            let netoTotalArl=0;
            let netoTotalCcf=0;
            let netoTotalSena=0;
            let netoTotalIcbf=0;
            let netoTotalInst=0;
            let netoTotalEsap=0;
            let netoTotalSaludEmpresa=0;
            let netoTotalPensionEmpresa=0;
            let netoSalud = 0;
            let netoPension = 0;
            let netoEmpleado = 0;
            let netoResultado = 0;

            this.arrLiquidacion.forEach(function(e){
                if(e.type == "total"){
                    netoSaludEmpleado += parseFloat(e.total.total_salud_empleado);
                    netoPensionEmpleado += parseFloat(e.total.total_pension_empleado);
                    netoFsp += parseFloat(e.total.total_fondo);
                    netoRetencion += parseFloat(e.total.total_retencion);
                    netoOtrosDescuentos += parseFloat(e.total.total_otros_desc);
                    netoTotalDescuentos += parseFloat(e.total.total_descuentos);
                    netoTotalPagado += parseFloat(e.total.total_neto);

                    netoTotalArl += parseFloat(e.total.total_arl);
                    netoTotalCcf += parseFloat(e.total.total_aporte_ccf);
                    netoTotalSena += parseFloat(e.total.total_aporte_sena);
                    netoTotalIcbf += parseFloat(e.total.total_aporte_icbf);
                    netoTotalInst += parseFloat(e.total.total_aporte_inst);
                    netoTotalEsap += parseFloat(e.total.total_aporte_esap);
                    netoTotalSaludEmpresa += parseFloat(e.total.total_salud_empresa);
                    netoTotalPensionEmpresa += parseFloat(e.total.total_pension_empresa);
                    netoSalud += parseFloat(e.total.total_salud);
                    netoPension += parseFloat(e.total.total_pension);
                    
                    netoEmpleado += parseFloat(e.total.total_empleado);
                    netoResultado += parseFloat(e.total.total_resultado);
                }
            });

            return {
                "neto_salud_empleado":netoSaludEmpleado,
                "neto_pension_empleado":netoPensionEmpleado,
                "neto_fsp":netoFsp,
                "neto_retencion":netoRetencion,
                "neto_otros_descuentos":netoOtrosDescuentos,
                "neto_total_descuentos":netoTotalDescuentos,
                "neto_total_pagado":netoTotalPagado,
                "neto_arl":netoTotalArl,
                "neto_ccf":netoTotalCcf,
                "neto_sena":netoTotalSena,
                "neto_icbf":netoTotalIcbf,
                "neto_inst":netoTotalInst,
                "neto_esap":netoTotalEsap,
                "neto_salud_empresa":netoTotalSaludEmpresa,
                "neto_pension_empresa":netoTotalPensionEmpresa,
                "neto_salud":netoSalud,
                "neto_pension":netoPension,
                "neto_empleado":netoEmpleado,
                "neto_resultado":netoResultado,
            }
        }
    }
}

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.config.globalProperties.$cleanFormatNumber = cleanFormatNumber;
App.mount("#myapp");