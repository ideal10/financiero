var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            txtResults:0,
            txtSearch:"",
            txtValor:0,
            txtNombre:"",
            txtConsecutivo:0,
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
        }
    },
    methods: {
        save:function(){
            const vueContext = this;
            if(this.txtValor == "" || this.txtValor <= 0|| this.txtNombre =="" || this.txtCodigo ==""){
                Swal.fire("Error","Todos los campos con (*) son obligatorios","error");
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
                    formData.append("valor",vueContext.txtValor);
                    formData.append("nombre",vueContext.txtNombre);
                    formData.append("codigo",vueContext.txtCodigo);
                    formData.append("consecutivo",vueContext.txtConsecutivo);
                    vueContext.isLoading = true;
                    const response = await fetch(base_url+"/Parametrizacion/Nomina/Periodos/save",{method:"POST",body:formData});
                    const objData = await response.json();
                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        if(objData.id && vueContext.txtConsecutivo == 0){
                            setTimeout(function(){
                                window.location.href=base_url+'/parametrizacion/nomina/periodos/ver/'+objData.id;
                            },1500);
                        }
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                    vueContext.isLoading = false;
                }
            });
        },
        getEdit: async function(){
            const codigo = this.$refs.intConsecutivo.value;
            const formData = new FormData();
            formData.append("codigo",codigo);
            this.isLoading = true;
            const response = await fetch(base_url+"/Parametrizacion/Nomina/Periodos/getEdit",{method:"POST",body:formData});
            const objData = await response.json();
            if(objData.status){
                const data = objData.data;
                this.txtConsecutivo = data.id_periodo;
                this.txtNombre = data.nombre;
                this.txtValor = data.dias;
                this.arrConsecutivos = objData.data.consecutivos;
            }else{
                window.location.href=base_url+'/parametrizacion/nomina/periodos/ver/'+objData.consecutivo;
            }
            this.isLoading = false;
        },
        getSearch: async function(){
            this.isLoading = true;
            const response = await fetch(base_url+"/Parametrizacion/Nomina/Periodos/getSearch");
            const objData = await response.json();
            this.arrData = objData;
            this.arrDataCopy = objData;
            this.txtResults = this.arrData.length;
            this.isLoading = false;
        },
        search:function(){
            let search = this.txtSearch.toLowerCase();
            this.arrDataCopy = [...this.arrData.filter(e=>e.nombre.toLowerCase().includes(search)
            || e.id_periodo.toLowerCase().includes(search))];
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
                    formData.append("id",item.id_periodo);
                    formData.append("estado",item.estado =='S' ? 'N' : 'S');
                    const response = await fetch(base_url+"/Parametrizacion/Nomina/Periodos/changeData",{method:"POST",body:formData});
                    const objData = await response.json();
                    if(objData.status){
                        let index = vueThis.arrData.findIndex(e => e.id_periodo == item.id_periodo);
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
        nextItem:function(type){
            let id = this.txtConsecutivo;
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            if(type=="next" && app.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && app.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }
            window.location.href=base_url+'/parametrizacion/nomina/periodos/ver/'+id;
        },
    },
    computed:{

    }
})
