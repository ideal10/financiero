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
            txtPorcentaje:"",
            arrFuncionamiento:[],
            arrTempFuncionamiento:[],
            arrInversion:[],
            arrTempInversion:[],
            arrComercio:[],
            arrTempComercio:[],
            arrVariables:[],
            arrSelVariables:[],
            selectVariable:"N/A",
            selectTipo:0,
            selectFuncionamiento:0,
            selectTempFuncionamiento:0,
            selectInversion:0,
            selectTempInversion:0,
            selectComercio:0,
            selectTempComercio:0,
            txtPorcentaje:"",
            txtResults:0,
            txtSearch:"",
            arrData:[],
            arrDataCopy:[]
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
        getData: async function(){
            const formData = new FormData();
            this.isLoading = true;
            const response = await fetch(base_url+"/Parametrizacion/Nomina/Parafiscales/getData",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrFuncionamiento = objData.conceptos.funcionamiento;
            this.arrTempFuncionamiento = objData.conceptos.temp_funcionamiento;
            this.arrInversion = objData.conceptos.inversion;
            this.arrTempInversion = objData.conceptos.temp_inversion;
            this.arrComercio = objData.conceptos.comercio;
            this.arrTempComercio = objData.conceptos.temp_comercio;
            this.arrVariables = objData.variables.filter(function(e){return e.estado=="S"});
            this.isLoading = false;
        },
        getEdit: async function(){
            await this.getData();
            const codigo = this.$refs.intConsecutivo.value;
            const formData = new FormData();
            formData.append("codigo",codigo);
            this.isLoading = true;
            const vueContext = this;
            const response = await fetch(base_url+"/Parametrizacion/Nomina/Parafiscales/getEdit",{method:"POST",body:formData});
            const objData = await response.json();
            if(objData.status){
                const parafiscal = objData.data
                const parafiscalVariables = parafiscal.variables;
                this.arrConsecutivos = objData.consecutivos;
                this.txtConsecutivo = parafiscal.codigo;
                this.txtNombre = parafiscal.nombre;
                this.txtPorcentaje = parafiscal.porcentaje;
                this.selectTipo = parafiscal.tipo;
                parafiscalVariables.forEach(function(v){
                    vueContext.arrSelVariables.push(
                        {
                            funcionamiento:vueContext.arrFuncionamiento.filter(function(e){return e.codigo == v.funcionamiento})[0],
                            temp_funcionamiento:vueContext.arrTempFuncionamiento.filter(function(e){return e.codigo == v.funcionamientotemp})[0],
                            inversion:vueContext.arrInversion.filter(function(e){return e.codigo == v.inversion})[0],
                            temp_inversion:vueContext.arrTempInversion.filter(function(e){return e.codigo == v.inversiontemp})[0],
                            comercio:vueContext.arrComercio.filter(function(e){return e.codigo == v.gastoscomerc})[0],
                            temp_comercio:vueContext.arrTempComercio.filter(function(e){return e.codigo == v.gastoscomerctemp})[0],
                            sector:v.sector
                        }
                    );
                });
            }else{
                window.location.href=base_url+'/parametrizacion/nomina/parafiscales/ver/'+objData.consecutivo;
            }
            this.isLoading = false;
        },
        getSearch: async function(){
            const formData = new FormData();
            this.isLoading = true;
            const response = await fetch(base_url+"/Parametrizacion/Nomina/Parafiscales/getSearch",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrData = objData;
            this.arrDataCopy = objData;
            this.txtResults = this.arrData.length;
            this.isLoading = false;
        },
        search:function(){
            let search = this.txtSearch.toLowerCase();
            this.arrDataCopy = [...this.arrData.filter(e=>e.nombre.toLowerCase().includes(search)
            || e.codigo.toLowerCase().includes(search))];
            this.txtResults = this.arrDataCopy.length;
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
                    const response = await fetch(base_url+"/Parametrizacion/Nomina/Parafiscales/changeData",{method:"POST",body:formData});
                    const objData = await response.json();
                    if(objData.status){
                        let index = vueThis.arrData.findIndex(e => e.codigo == item.codigo);
                        vueThis.arrData[index].estado = item.estado =='S' ? 'N' : 'S';
                        vueThis.arrData[index].is_status = vueThis.arrData[index].estado =='S' ? 1 : 0;
                        vueThis.search();
                        Swal.fire("Estado actualizado","","success");
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }else{
                    vueThis.search();
                }
            });

        },
        addVariable:function(){
            const vueContext = this;
            if(vueContext.selectFuncionamiento == 0 || vueContext.selectTempFuncionamiento == 0
                || vueContext.selectInversion == 0 || vueContext.selectTempInversion == 0
             ){
                Swal.fire("Error","Debe asignar variables de pago","error");
                return false;
            }
            if(vueContext.arrSelVariables.length > 0){
                let flag = false;
                for (let i = 0; i < vueContext.arrSelVariables.length; i++) {
                    const e = vueContext.arrSelVariables[i];
                    if(e.funcionamiento.codigo == vueContext.selectFuncionamiento && e.temp_funcionamiento.codigo ==vueContext.selectTempFuncionamiento
                        && e.inversion.codigo == vueContext.selectInversion && e.temp_inversion.codigo == vueContext.selectTempInversion
                        && e.sector == vueContext.selectVariable
                     ){
                        let flagComercio = e.comercio ? true : false;
                        let flagTempComercio = e.temp_comercio ? true : false;
                        if(flagComercio){
                            if(e.comercio.codigo == vueContext.selectComercio){
                                flag = true;
                                break;
                            }
                        }
                        if(flagTempComercio){
                            if(e.temp_comercio.codigo == vueContext.selectTempComercio){
                                flag = true;
                                break;
                            }
                        }
                        flag = true;
                        break;
                    }
                }
                if(flag){
                    Swal.fire("Error","Esta parametrización ya fue agregada, intente con otra.","error");
                    return false;
                }
            }
            this.arrSelVariables.push(
                {
                    funcionamiento:this.arrFuncionamiento.filter(function(e){return e.codigo == vueContext.selectFuncionamiento})[0],
                    temp_funcionamiento:this.arrTempFuncionamiento.filter(function(e){return e.codigo == vueContext.selectTempFuncionamiento})[0],
                    inversion:this.arrInversion.filter(function(e){return e.codigo == vueContext.selectInversion})[0],
                    temp_inversion:this.arrTempInversion.filter(function(e){return e.codigo == vueContext.selectTempInversion})[0],
                    comercio:this.arrComercio.filter(function(e){return e.codigo == vueContext.selectComercio})[0],
                    temp_comercio:this.arrTempComercio.filter(function(e){return e.codigo == vueContext.selectTempComercio})[0],
                    sector:vueContext.selectVariable
                }
            );
        },
        delVariable:function(index){
            this.arrSelVariables.splice(index,1);
        },
        save: function(){
            const vueContext = this;
            if(this.txtNombre =="" || this.selectTipo == 0 ||  this.txtPorcentaje == ""){
                Swal.fire("Error","Todos los campos con (*) son obligatorios","error");
                return false;
            }
            if(vueContext.arrSelVariables.length == 0){
                Swal.fire("Error","Debe agregar al menos una variable parametrizada","error");
                return false;
            }
            const data = {
                nombre:this.txtNombre,
                consecutivo:this.txtConsecutivo,
                porcentaje:this.txtPorcentaje,
                tipo:this.selectTipo,
                variables:this.arrSelVariables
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
                    const response = await fetch(base_url+"/Parametrizacion/Nomina/Parafiscales/save",{method:"POST",body:formData});
                    const objData = await response.json();
                    
                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        if(objData.id && vueContext.txtConsecutivo == 0){
                            setTimeout(function(){
                                window.location.href=base_url+'/parametrizacion/nomina/parafiscales/ver/'+objData.id;
                            },1500);
                        }
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                    vueContext.isLoading = false;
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
            window.location.href=base_url+'/parametrizacion/nomina/parafiscales/ver/'+id;
        },
    },
})
