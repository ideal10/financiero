const URL ='gestion_humana/nomina/controllers/IncapacidadController.php';
var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            isModalContrato:false,
            intPageVal: "",
            txtConsecutivo:0,
            arrSearch:[],
            arrSearchCopy:[],
            txtSearch:"",
            txtResultados:0,
            txtSearchContrato:"",
            txtResultadosContrato:0,
            arrConsecutivos:[],
            arrContratos:[],
            arrContratosCopy:[],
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
            txtSalarioMinimo:0,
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
            this.getSearch();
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
        getData:async function(){
            const formData = new FormData();
            formData.append("action","get");
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.arrContratos = objData.contratos;
            this.arrContratosCopy = objData.contratos;
            this.arrLicencias = objData.licencias;
            this.arrPorcentajes = objData.porcentajes;
            this.selectPorcentaje = this.arrPorcentajes[0].porcentaje;
            this.selectLicencia = this.arrLicencias[0].id;
            this.txtSalarioMinimo = parseInt(objData.generales.salario);
            this.txtResultadosContrato = objData.contratos.length;
            this.arrMeses = objData.meses;
        },
        search:function(type=""){
            let search = "";
            if(type == "modal_contrato")search = this.txtSearchContrato.toLowerCase();
            if(type=="cod_contrato")search = this.objContrato.codigo;
            if(type=="modal_contrato"){
                this.arrContratosCopy = [...this.arrContratos.filter(e=>e.codigo.toLowerCase().includes(search) || e.nombre.toLowerCase().includes(search))];
                this.txtResultadosContrato = this.arrContratosCopy.length;
            }else if(type=="cod_contrato"){
                const data = [...this.arrContratos.filter(e=>e.codigo == search)];
                this.objContrato = data.length > 0 ? JSON.parse(JSON.stringify(data[0])) : {codigo:"",nombre:"",salario:""};
                this.arrDetalle = [];
            }
        },
        getEdit:async function(){
            const codigo = new URLSearchParams(window.location.search).get('id');
            let formData = new FormData();
            formData.append("action","edit");
            formData.append("codigo",codigo);
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            if(objData.status){
                const data = objData.data;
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
                this.txtSalarioMinimo = parseInt(objData.generales.salario);
                this.objContrato = data.contrato;
                this.txtEstado = data.estado;
                this.txtCodEps = data.cod_inca_n;
                this.txtCodAntEps = data.cod_inca_a;
                this.selectMes = 1;
                this.checkEps = data.paga_ibc;
                this.checkArl = data.paga_arl;
                this.checkPara = data.paga_para;
                this.txtFechaInicial = data.fecha_ini;
                this.txtFechaFinal = data.fecha_fin;
                this.arrDetalle = data.det;
                this.getTotal();
            }else{
                window.location.href='hum-nomina-incapacidad-editar?id='+objData.consecutivo;
            }
        },
        getSearch:async function(){
            const formData = new FormData();
            formData.append("action","search");
            formData.append("fecha_inicial",this.searchFechaInicial);
            formData.append("fecha_final",this.searchFechaFinal);
            formData.append("codigo",this.searchCodigo);
            formData.append("tercero",this.searchTercero);
            this.isLoading = true;
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            this.arrSearch = objData;
            this.arrSearchCopy = objData;
            this.txtResultados = this.arrSearchCopy.length;
        },
        save:async function(){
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
                    formData.append("cod_eps_ant",app.txtCodAntEps);
                    formData.append("check_eps",app.checkEps == true? "S" : "N");
                    formData.append("check_arl",app.checkArl == true ? "S" : "N");
                    formData.append("check_para",app.checkPara == true ? "S" : "N");
                    formData.append("data",JSON.stringify(app.arrDetalle));
                    const response = await fetch(URL,{method:"POST",body:formData});
                    const objData = await response.json();
                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        if(app.txtConsecutivo == 0){
                            setTimeout(function(){
                                window.location.href='hum-nomina-incapacidad-editar?id='+objData.id;
                            },1500);
                        }
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });
        },
        changeStatus:function(item){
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
                    const response = await fetch(URL,{method:"POST",body:formData});
                    const objData = await response.json();
                    if(objData.status){
                        Swal.fire("Estado actualizado","","success");
                        app.getSearch();
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }else{
                    app.getSearch();
                }
            });

        },
        nextItem:function(type){
            let id = this.txtConsecutivo;
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            if(type=="next" && app.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && app.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }
           window.location.href='hum-nomina-incapacidad-editar?id='+id;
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
        formatNum: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
        },
        addItem:function(){
            if(this.objContrato.salario == "" || this.txtDias <= 0 || this.txtDias == ""){
                Swal.fire("Atención!","El salario y los dias no pueden estar vacios.","warning");
                return false;
            }
            let valorDia = Math.ceil(app.objContrato.salario/30);
            let valorDiaMin = Math.ceil(app.txtSalarioMinimo/30);
            let licencia = this.arrLicencias.filter(function(e){return e.id == app.selectLicencia})[0];
            let porcentaje = this.selectPorcentaje;
            let totalDosDias = 0;
            let valorDemasDias = 0;
            let valorTotal = 0;

            if(licencia.id=="LR"){
                if(porcentaje == 100){
                    if(this.txtDias > 2){
                        totalDosDias = valorDia * 2;
                        valorDemasDias = (valorDia * 66.667) / 100;
                        if(valorDemasDias <= valorDiaMin){
                            valorDemasDias = valorDiaMin;
                        }
                        valorDemasDias = Math.ceil(valorDemasDias);
                        let totalDemasDias = valorDemasDias *(this.txtDias-2);
                        this.arrDetalle.push(
                            {
                                mes:app.arrMeses.filter(function(e){return e.id == app.selectMes})[0],
                                licencia:licencia,
                                porcentaje:100,
                                dias:2,
                                valor_dia:valorDia,
                                valor_total:totalDosDias
                            },
                            {
                                mes:app.arrMeses.filter(function(e){return e.id == app.selectMes})[0],
                                licencia:licencia,
                                porcentaje:66.667,
                                dias:this.txtDias-2,
                                valor_dia:valorDemasDias,
                                valor_total:totalDemasDias
                            }
                        );
                    }else{
                        valorDia = (valorDia*porcentaje)/100;
                        if(valorDia <= valorDiaMin){
                            valorDia = valorDiaMin;
                        }
                        valorDia = Math.ceil(valorDia);
                        valorTotal = this.txtDias*valorDia;
                        this.arrDetalle.push(
                            {
                                mes:app.arrMeses.filter(function(e){return e.id == app.selectMes})[0],
                                licencia:licencia,
                                porcentaje:porcentaje,
                                dias:this.txtDias,
                                valor_dia:valorDia,
                                valor_total:valorTotal
                            },
                        );
                    }
                }else{
                    valorDia = (valorDia*porcentaje)/100;
                    if(valorDia <= valorDiaMin){
                        valorDia = valorDiaMin;
                    }
                    valorDia = Math.ceil(valorDia);
                    valorTotal = this.txtDias*valorDia;
                    this.arrDetalle.push(
                        {
                            mes:app.arrMeses.filter(function(e){return e.id == app.selectMes})[0],
                            licencia:licencia,
                            porcentaje:porcentaje,
                            dias:this.txtDias,
                            valor_dia:valorDia,
                            valor_total:valorTotal
                        },
                    );
                }
            }else if(licencia.id=="LNR"){
                this.arrDetalle.push(
                    {
                        mes:app.arrMeses.filter(function(e){return e.id == app.selectMes})[0],
                        licencia:licencia,
                        porcentaje:0,
                        dias:app.txtDias,
                        valor_dia:0,
                        valor_total:0
                    }
                );
            }else if(licencia.id=="LP" || licencia.id=="LM"){
                this.arrDetalle.push(
                    {
                        mes:app.arrMeses.filter(function(e){return e.id == app.selectMes})[0],
                        licencia:licencia,
                        porcentaje:100,
                        dias:app.txtDias,
                        valor_dia:valorDia,
                        valor_total:valorDia*app.txtDias
                    }
                );
            }else{
                valorDia = Math.ceil((valorDia*porcentaje)/100);
                valorTotal = valorDia*this.txtDias;
                this.arrDetalle.push(
                    {
                        mes:app.arrMeses.filter(function(e){return e.id == app.selectMes})[0],
                        licencia:licencia,
                        porcentaje:porcentaje,
                        dias:app.txtDias,
                        valor_dia:valorDia,
                        valor_total:valorTotal
                    }
                );
            }
            this.getTotal();
        },
        getTotal:function(){
            this.txtTotal = 0;
            for (let i = 0; i < app.arrDetalle.length; i++) {
                const e = this.arrDetalle[i];
                this.txtTotal += e.valor_total;
            }
        },
        delItem:function(index="del"){
            if(index >= 0){
                this.arrDetalle.splice(index,1);
            }else if(index=="del"){
                this.arrDetalle = [];
            }
            this.getTotal();
        },
        selectItem:function ({...data}){
            this.objContrato = data;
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
    },
})
