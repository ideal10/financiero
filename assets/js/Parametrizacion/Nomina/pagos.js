var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            isProvisiona:false,
            isSalud:false,
            isPension:false,
            isArl:false,
            isFiscales:false,
            txtConsecutivo:0,
            txtNombre:"",
            arrFuncionamiento:[],
            arrTempFuncionamiento:[],
            arrInversion:[],
            arrTempInversion:[],
            arrComercio:[],
            arrTempComercio:[],
            arrServicios:[],
            arrVariables:[],
            arrSelVariables:[],
            selectVariable:0,
            selectFuncionamiento:0,
            selectTempFuncionamiento:0,
            selectInversion:0,
            selectTempInversion:0,
            selectComercio:0,
            selectTempComercio:0,
            selectServicios:0,
            txtResults:0,
            txtSearch:"",
            arrData:[],
            arrDataCopy:[],
            arrConsecutivos:[],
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
    methods: {
        getSearch: async function(){
            const urlParams = new URLSearchParams(window.location.search);
            const id = urlParams.get('id');
            const formData = new FormData();
            formData.append("id_gia",id);
            this.isLoading = true;
            const response = await fetch(base_url+"/Parametrizacion/Nomina/Pagos/getSearch",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrData = objData;
            this.arrDataCopy = objData;
            this.txtResults = this.arrData.length;
            this.isLoading = false;
            this.$nextTick(() => {
				const highlightedRow = this.$refs.highlightedRow;
				if (highlightedRow && highlightedRow.length > 0) {
					const row = highlightedRow.find(row => row.classList.contains('bg-warning'));
					if (row) {
						row.scrollIntoView({ behavior: 'auto', block: 'center' });
					}
				}
			});
        },
        search:function(){
            let search = this.txtSearch.toLowerCase();
            this.arrDataCopy = [...this.arrData.filter(e=>e.nombre.toLowerCase().includes(search)
            || e.codigo.toLowerCase().includes(search))];
            this.txtResults = this.arrDataCopy.length;
        },
        getData: async function(){
            const formData = new FormData();
            this.isLoading = true;
            const response = await fetch(base_url+"/Parametrizacion/Nomina/Pagos/getData",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrFuncionamiento = objData.conceptos.funcionamiento;
            this.arrTempFuncionamiento = objData.conceptos.temp_funcionamiento;
            this.arrInversion = objData.conceptos.inversion;
            this.arrTempInversion = objData.conceptos.temp_inversion;
            this.arrComercio = objData.conceptos.comercio;
            this.arrTempComercio = objData.conceptos.temp_comercio;
            this.arrServicios = objData.conceptos.servicios;
            this.arrVariables = objData.variables.filter(function(e){return e.estado=="S"});
            this.isLoading = false;
        },
        getEdit: async function(){
            await this.getData();
            const codigo = this.$refs.intConsecutivo.value;
            const formData = new FormData();
            formData.append("codigo",codigo);
            this.isLoading = true;
            const response = await fetch(base_url+"/Parametrizacion/Nomina/Pagos/getEdit",{method:"POST",body:formData});
            const objData = await response.json();
            if(objData.status){
                const data = objData.data;
                this.arrConsecutivos = objData.consecutivos;
                this.txtConsecutivo = data.codigo;
                this.txtNombre = data.nombre;
                this.isProvisiona = data.provision == "S" ? true : false;
                this.isFiscales = data.pparafiscal == "S" ? true : false;
                this.isPension = data.ppension == "S" ? true : false;
                this.isSalud = data.psalud == "S" ? true : false;
                this.isArl = data.parl == "S" ? true : false;
                this.selectFuncionamiento=data.funcionamiento;
                this.selectTempFuncionamiento=data.funtemporal;
                this.selectInversion=data.inversion;
                this.selectTempInversion=data.invtemporal;
                this.selectComercio=data.gastoscomerc;
                this.selectTempComercio=data.gastoscomerctemporal;
                this.selectServicios=data.servicios;
                this.arrSelVariables = data.variables;
            }else{
                window.location.href=base_url+'/parametrizacion/nomina/pagos/ver/'+objData.consecutivo;
            }
            this.isLoading = false;
        },
        addVariable:function(){
            const vueContext = this;
            if(vueContext.selectVariable == 0){
                Swal.fire("Error","Debe seleccionar una variable","error");
                return false;
            }
            if(vueContext.arrSelVariables.length > 0){
                let flag = false;
                for (let i = 0; i < vueContext.arrSelVariables.length; i++) {
                    const e = vueContext.arrSelVariables[i];
                    if(e.codigo == vueContext.selectVariable){
                        flag = true;
                        break;
                    }
                }
                if(flag){
                    Swal.fire("Error","La variable ya fue agregada, intente con otra.","error");
                    return false;
                }
            }
            this.arrSelVariables.push([...this.arrVariables.filter(function(e){return e.codigo == vueContext.selectVariable})][0]);
        },
        delVariable:function(index){
            this.arrSelVariables.splice(index,1);
        },
        save: function(){
            if(this.txtNombre ==""){
                Swal.fire("Error","Todos los campos con (*) son obligatorios","error");
                return false;
            }
            const vueContext = this;
            const data = {
                nombre:this.txtNombre,
                consecutivo:this.txtConsecutivo,
                is_provisiona: this.isProvisiona ==true ? "S" : "N",
                is_salud:this.isSalud ==true ? "S" : "N",
                is_pension:this.isPension ==true ? "S" : "N",
                is_arl:this.isArl ==true ? "S" : "N",
                is_fiscales:this.isFiscales ==true ? "S" : "N",
                variables:this.arrSelVariables,
                cod_funcionamiento:this.selectFuncionamiento,
                cod_temp_funcionamiento:this.selectTempFuncionamiento,
                cod_inversion:this.selectInversion,
                cod_temp_inversion:this.selectTempInversion,
                cod_comercio:this.selectComercio,
                cod_servicios:this.selectServicios,
                cod_temp_comercio:this.selectTempComercio,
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
                    formData.append("consecutivo",vueContext.txtConsecutivo);
                    formData.append("data",JSON.stringify(data));
                    vueContext.isLoading = true;
                    const response = await fetch(base_url+"/Parametrizacion/Nomina/Pagos/save",{method:"POST",body:formData});
                    const objData = await response.json();
                    if(objData.status ){
                        Swal.fire("Guardado",objData.msg,"success");
                        if(objData.id && vueContext.txtConsecutivo == 0){
                            setTimeout(function(){
                                window.location.href=base_url+'/parametrizacion/nomina/pagos/ver/'+objData.id;
                            },2000);
                        }
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                    vueContext.isLoading = false;
                }
            });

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
        changeStatus:function(item){
            const vueThis = this;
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
                    formData.append("id",item.codigo);
                    formData.append("estado",item.estado =='S' ? 'N' : 'S');
                    const response = await fetch(base_url+"/Parametrizacion/Nomina/Pagos/changeData",{method:"POST",body:formData});
                    const objData = await response.json();
                    if(objData.status){
                        let index = vueThis.arrData.findIndex(e => e.codigo == item.codigo);
                        vueThis.arrData[index].estado = item.estado =='S' ? 'N' : 'S';
                        vueThis.arrData[index].is_status = vueThis.arrData[index].estado =='S' ? 1 : 0;
                        vueThis.getSearch();
                        Swal.fire("Estado actualizado","","success");
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }else{
                    vueThis.getSearch();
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
            window.location.href=base_url+'/parametrizacion/nomina/pagos/ver/'+id;
        },
    },
})
