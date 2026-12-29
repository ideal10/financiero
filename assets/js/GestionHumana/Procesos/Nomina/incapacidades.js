import { formatNumber,cleanFormatNumber } from "../../../utils/generales.js"
import { anioDe, usarSalarioDelAnio } from "./salario_del_anio.js"

const URL_DATOS = base_url+"/GestionHumana/Procesos/Nomina/Incapacidades/Incapacidades/getData";

const app = {
    data() {
        return {
            isLoading:false,
            isModalContrato:false,
            intPageVal: "",
            intPagina:1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            selectPorPagina:25,
            arrData:[],
            arrBotones:[],
            txtConsecutivo:0,
            txtSearch:"",
            txtResultados:0,
            txtSearchContrato:"",
            txtResultadosContrato:0,
            arrConsecutivos:[],
            arrContratos:[],
            arrContratosCopy:[],
            //El año del salario que muestran los contratos
            strVigenciaSalario:String(new Date().getFullYear()),
            arrMeses:[],
            arrDetalle:[],
            arrPorcentajes:[],
            arrLicencias:[],
            txtEstado:"",
            objContrato:{codigo:"",nombre:"",salario:""},
            txtFecha:new Date().toISOString().split("T")[0],
            txtFechaInicial:new Date().toISOString().split("T")[0],
            txtFechaFinal:"",
            txtCodEps:"",
            txtCodAntEps:"",
            txtVigencia:new Date().getFullYear(),
            txtValor:0,
            txtDias:1,
            objSalariosMinimos:{},
            searchFechaInicial:new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
            searchFechaFinal:new Date().toISOString().split("T")[0],
            searchCodigo:"",
            searchTercero:"",
            selectMes:1,
            selectLicencia:"",
            selectPorcentaje:"",
            checkEps:true,
            checkArl:false,
            checkPara:false,
            txtTotal:0,
        }
    },

    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 2){
            this.getEdit();
        }else if(intPageVal == 3){
            this.getSearch(1,"buscar");
        }else{
            this.getData();
        }
    },

    computed:{
        valorDato:function() {
            return this.formatMoney(this.objContrato.salario)
        },
    },

    methods: {

        getData:async function(){
            const response = await fetch(URL_DATOS);
            const objData = await response.json();
            this.arrContratos = objData.contratos;
            this.arrContratosCopy = objData.contratos;
            this.arrLicencias = objData.licencias;
            this.arrPorcentajes = objData.porcentajes;
            this.selectPorcentaje = this.arrPorcentajes[0].porcentaje;
            this.selectLicencia = this.arrLicencias[0].id;
            this.objSalariosMinimos = objData.salarios_minimos;
            this.txtResultadosContrato = objData.contratos.length;
            this.arrMeses = objData.meses;
        },

        search:function(type=""){
            let search = "";
            if(type == "modal_contrato")search = this.txtSearchContrato.toLowerCase();
            if(type=="cod_contrato")search = this.objContrato.codigo;
            if(type=="modal_contrato"){
                this.arrContratosCopy = [...this.arrContratos.filter(e=>e.codigo.toLowerCase().includes(search) || e.nombre.toLowerCase().includes(search)
                    || e.tercero.toLowerCase().includes(search))];
                this.txtResultadosContrato = this.arrContratosCopy.length;
            }else if(type=="cod_contrato"){
                const data = [...this.arrContratos.filter(e=>e.codigo == search)];
                this.objContrato = data.length > 0 ? JSON.parse(JSON.stringify(data[0])) : {codigo:"",nombre:"",salario:""};
                this.arrDetalle = [];
            }
        },

        getEdit:async function(){
            const app = this;
            const codigo = this.$refs.intConsecutivo.value;
            let formData = new FormData();
            formData.append("codigo",codigo);
            const response = await fetch(base_url+"/GestionHumana/Procesos/Nomina/Incapacidades/Incapacidades/getEdit",{method:"POST",body:formData});
            const objData = await response.json();
            if(objData.status){
                const data = objData.data;
                const det = data.det;
                this.txtConsecutivo = codigo;
                this.arrConsecutivos = objData.consecutivos;
                this.arrContratos = objData.contratos;
                this.arrContratosCopy = objData.contratos;
                this.txtResultadosContrato = objData.contratos.length;
                this.arrMeses = objData.meses;
                this.arrLicencias = objData.licencias;
                this.arrPorcentajes = objData.porcentajes;
                this.selectPorcentaje = this.arrPorcentajes[0].porcentaje;
                this.selectLicencia = this.arrLicencias[0].id;
                this.objSalariosMinimos = objData.salarios_minimos;
                this.objContrato = data.contrato;
                this.objContrato['salario_formato'] = formatNumber(this.objContrato.salario);
                this.txtEstado = data.estado;
                this.txtCodEps = data.cod_inca_n;
                this.txtCodAntEps = data.cod_inca_a;
                this.selectMes = 1;
                this.checkEps = data.paga_ibc;
                this.checkArl = data.paga_arl;
                this.checkPara = data.paga_para;
                this.txtFechaInicial = data.fecha_ini;
                this.strVigenciaSalario = anioDe(data.fecha_ini);
                this.txtFechaFinal = data.fecha_fin;
                this.selectLicencia = data.tipo_inca;
                det.forEach(e => {
                    this.arrDetalle.push({
                        "mes":e.mes,
                        "nombre":app.arrMeses.filter(function(m){return e.mes == m.id})[0].nombre,
                        "vigencia":e.vigencia,
                        "porcentaje":e.porcentaje,
                        "dias":e.dias,
                        "valor_dia":e.valor_dia,
                        "valor_total":e.valor_total
                    });
                });
                this.recalDias();
            }else{
                window.location.href=base_url+'/gestion-humana/procesos/nomina/incapacidades/ver/'+objData.consecutivo;
            }
        },

        getSearch:async function(intPagina=1,tipoBusqueda="buscar",inputBusqueda = ""){
            let strBuscar = inputBusqueda != "" ? inputBusqueda : this.strBuscar;
            this.intPagina = intPagina;
            const formData = new FormData();
            formData.append("action","search");
            formData.append("fecha_inicial",this.searchFechaInicial);
            formData.append("fecha_final",this.searchFechaFinal);
            formData.append("codigo",this.searchCodigo);
            formData.append("tercero",this.searchTercero);
            formData.append("paginas",this.selectPorPagina);
            formData.append("pagina",this.intPagina);
            formData.append("buscar",strBuscar);
            this.isLoading = true;
            const response = await fetch(base_url+"/GestionHumana/Procesos/Nomina/Incapacidades/Incapacidades/getSearch",{method:"POST",body:formData});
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

        save:async function(){
            const app = this;
            if(app.objContrato.codigo == "" || app.objContrato.salario == "" || app.objContrato.salario <=0 || this.txtFechaFinal == "" ){
                Swal.fire("Atención!","Los campos con (*) son obligatorios.","warning");
                return false;
            }
            if(app.arrDetalle.length == 0){
                Swal.fire("Atención!","Debe agregar al menos un detalle.","warning");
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
                    formData.append("consecutivo",app.txtConsecutivo);
                    formData.append("contrato",JSON.stringify(app.objContrato));
                    formData.append("fecha",app.txtFecha);
                    formData.append("fecha_inicial",app.txtFechaInicial);
                    formData.append("fecha_final",app.txtFechaFinal);
                    formData.append("cod_eps",app.txtCodEps);
                    formData.append("tipo",app.selectLicencia);
                    formData.append("cod_eps_ant",app.txtCodAntEps);
                    formData.append("check_eps",app.checkEps == true? "S" : "N");
                    formData.append("check_arl",app.checkArl == true ? "S" : "N");
                    formData.append("check_para",app.checkPara == true ? "S" : "N");
                    formData.append("data",JSON.stringify(app.arrDetalle));
                    app.isLoading = true;
                    const response = await fetch(base_url+"/GestionHumana/Procesos/Nomina/Incapacidades/Incapacidades/save",{method:"POST",body:formData});
                    const objData = await response.json();
                    app.isLoading = false;
                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        if(app.txtConsecutivo == 0){
                            setTimeout(function(){
                                window.location.href=base_url+'/gestion-humana/procesos/nomina/incapacidades/ver/'+objData.id;
                            },1500);
                        }
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });
        },

        changeStatus:function(item){
            const app = this;
            Swal.fire({
                title:"¿Estás segur@ de cambiar el estado?",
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
                    formData.append("action","change");
                    formData.append("id",item.num_inca);
                    formData.append("estado",item.estado =='S' ? 'N' : 'S');
                    const response = await fetch(base_url+"/GestionHumana/Procesos/Nomina/Incapacidades/Incapacidades/changeData",{method:"POST",body:formData});
                    const objData = await response.json();
                    if(objData.status){
                        Swal.fire("Estado actualizado","","success");
                        app.getSearch(1,"buscar");
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }else{
                    app.getSearch(1,"buscar");
                }
            });

        },

        nextItem:function(type){
            const app = this;
            let id = this.txtConsecutivo;
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            if(type=="next" && app.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && app.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }
           window.location.href=base_url+'/gestion-humana/procesos/nomina/incapacidades/ver/'+id;
        },

        setValue:function(event){
            const input = event.target.value;
            const numericValue = input.replace(/[^0-9,]/g, "");
            const parts = numericValue.split(",");
            this.objContrato.salario = numericValue;
            if (parts.length > 2) {
                this.objContrato.salario = parts[0] + "," + parts[1];
            } else {
                this.objContrato.salario = numericValue;
            }
        },

        recalDias: function(){
            const app = this;
            this.txtDias = 0;
            this.txtTotal = 0;
            for (let i = 0; i < app.arrDetalle.length; i++) {
                const e = app.arrDetalle[i];
                const intDias = parseInt(e.dias);
                const intValorDia = parseInt(e.valor_dia);
                const intValorTotal = intDias*intValorDia;
                e.dias = intDias;
                e.valor_dia_formato = formatNumber(intValorDia);
                e.valor_total = intValorTotal;
                this.txtDias += intDias;
                this.txtTotal += intValorTotal;
                app.arrDetalle[i] = e;
            }
        },

        calcularDias: async function(){
            const app = this;
            if(app.objContrato.codigo == ""){
                this.txtFechaFinal = "";
                Swal.fire("Atención!","Debe seleccionar el contrato laboral.","warning");
                return false;
            }
            if(this.txtFechaFinal < this.txtFechaInicial){
                this.txtFechaFinal = "";
                Swal.fire("Atención!","La fecha final no puede ser menor a la inicial.","warning");
                return false;
            }
            if(!await usarSalarioDelAnio(this,URL_DATOS)){
                this.txtFechaFinal = "";
                Swal.fire("Atención!","No se pudo consultar el salario de ese año. Inténtelo de nuevo.","warning");
                return false;
            }
            let totalDias = 0;
            let totalValor = 0;
            let licencia = this.arrLicencias.filter(function(e){return e.id == app.selectLicencia})[0].id;

            let valorDia = Math.ceil(app.objContrato.salario/30);
            const arrData = [];
            const [vigenciaInicial,mesInicial,diaInicial] = this.txtFechaInicial.split("-");
            const [vigenciaFinal,mesFinal,diaFinal] = this.txtFechaFinal.split("-");
            const fechaInicial = new Date(vigenciaInicial,mesInicial-1,diaInicial);
            const fechaFinal = new Date(vigenciaFinal,mesFinal-1,diaFinal);
            let porcentaje = 0;
            while (fechaInicial <= fechaFinal) {
                let mesActual = fechaInicial.getMonth()+1;
                let vigencia = fechaInicial.getFullYear();
                let diaCalculado = 0;

                if(licencia== "LR" || licencia=="EP" || licencia=="EG"){
                    if(totalDias <= 1 ){
                        diaCalculado = valorDia*1;
                        porcentaje = 100;
                    }else if(totalDias >= 1 && totalDias <=180){
                        diaCalculado = valorDia*0.6667;
                        porcentaje = 66.67;
                    }else if(totalDias > 180){
                        diaCalculado = valorDia*0.50;
                        porcentaje = 50;
                    }
                    //El mínimo del año de ese día: una incapacidad puede pasar de un año a otro
                    const salarioMinimo = app.objSalariosMinimos[vigencia];
                    if(salarioMinimo === undefined){
                        this.txtFechaFinal = "";
                        this.arrDetalle = [];
                        this.recalDias();
                        Swal.fire("Atención!","No existen las variables generales de "+vigencia+". Créelas en Parametrización > Nómina > Variables generales.","warning");
                        return false;
                    }
                    if(app.objContrato.salario <= salarioMinimo){
                        diaCalculado = valorDia
                    }
                }else if(licencia == "LM" || licencia == "LP" || licencia == "LB"){
                    diaCalculado = valorDia*1;
                    porcentaje = 100;
                }
                
                let objMes = arrData.find(function(e){return e.mes ==mesActual && e.vigencia == vigencia && e.porcentaje == porcentaje});
                if(!objMes){
                    objMes = {
                        "mes":mesActual,
                        "nombre":app.arrMeses.filter(function(e){return e.id == mesActual})[0].nombre,
                        "vigencia":vigencia,
                        "dias":0,
                        "porcentaje":porcentaje,
                        "valor_dia":0,
                        "valor_dia_formato":"$0",
                        "valor_total":0
                    }
                    arrData.push(objMes);
                }
                objMes.dias+=1;
                objMes.valor_dia = parseInt(diaCalculado);
                objMes.valor_total = parseInt(diaCalculado*objMes.dias);
                fechaInicial.setDate(fechaInicial.getDate()+1);
                totalDias += 1;
            }
            arrData.forEach(e => {totalValor+=e.valor_total});
            this.arrDetalle = arrData;
            this.txtDias = totalDias;
            this.txtTotal = totalValor;
            this.recalDias();
        },

        selectItem:function ({...data}){
            this.objContrato = data;
            this.objContrato['salario_formato'] = formatNumber(this.objContrato.salario);
            this.arrDetalle = [];
            this.isModalContrato = false;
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

        formatInputNumber(data,conFormato, sinFormato) {
            data[conFormato] = formatNumber(cleanFormatNumber(data[conFormato]));
            data[sinFormato] = cleanFormatNumber(data[conFormato]);
            this.recalDias();
        },

        view(id){
            window.location.href=base_url+"/gestion-humana/procesos/nomina/incapacidades/ver/"+id
        }
    },
}

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.config.globalProperties.$cleanFormatNumber = cleanFormatNumber;
App.mount("#myapp");
