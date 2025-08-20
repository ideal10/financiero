var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            intPageVal: "",
            txtConsecutivo:0,
            txtNombre:"",
            arrSearch:[],
            arrSearchCopy:[],
            txtSearch:"",
            txtResultados:0,
            arrConsecutivos:[],
            arrFunciones:[],
            selectOrden:1,
            selectFunciones:"",
            txtEstado:"",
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
        getData:async function(){
            const response = await fetch(base_url+"/Parametrizacion/Mipg/CaracterizacionRequisitos/getData");
            const objData = await response.json();
            this.arrFunciones = objData.funciones;
            this.selectFunciones = this.arrFunciones[0].id;
        },
        getEdit:async function(){
            const codigo = this.$refs.intConsecutivo.value;
            let formData = new FormData();
            formData.append("codigo",codigo);
            const response = await fetch(base_url+"/Parametrizacion/Mipg/CaracterizacionRequisitos/getEdit",{method:"POST",body:formData});
            const objData = await response.json();
            if(objData.status){
                this.arrFunciones = objData.funciones;
                this.txtConsecutivo = objData.data.id;
                this.txtNombre = objData.data.nombre;
                this.arrConsecutivos = objData.consecutivos;
                this.selectOrden = objData.data.orden;
                this.selectFunciones = objData.data.tipo_id;
                this.txtEstado = objData.data.estado;
            }else{
                window.location.href=base_url+'/parametrizacion/mipg/caracterizacion/requisitos/ver/'+objData.consecutivo;
            }
        },
        getSearch:async function(){
            const response = await fetch(base_url+"/Parametrizacion/Mipg/CaracterizacionRequisitos/getSearch");
            const objData = await response.json();
            this.arrSearch = objData;
            this.arrSearchCopy = objData;
            this.txtResultados = this.arrSearchCopy.length;
        },
        save:async function(){
            if(this.txtNombre==""){
                Swal.fire("Atención!","El campo no puede estar vacio.","warning");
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
                    formData.append("nombre",app.txtNombre);
                    formData.append("orden",app.selectOrden);
                    formData.append("funcion",app.selectFunciones);
                    formData.append("consecutivo",app.txtConsecutivo);
                    const response = await fetch(base_url+"/Parametrizacion/Mipg/CaracterizacionRequisitos/save",{method:"POST",body:formData});
                    const objData = await response.json();
                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        if(objData.id && app.txtConsecutivo == 0){
                            setTimeout(function(){
                                window.location.href=base_url+'/parametrizacion/mipg/caracterizacion/requisitos/ver/'+objData.id;
                            },1500);
                        }else{
                            app.getEdit();
                        }
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });
        },
        search:function(){
            let search = this.txtSearch.toLowerCase();
            this.arrSearchCopy = [...this.arrSearch.filter(e=>e.id.toLowerCase().includes(search) || e.nombre.toLowerCase().includes(search)
            || e.nombre_funcion.toLowerCase().includes(search) || e.nombre_tipo.toLowerCase().includes(search))];
            this.txtResultados = this.arrSearchCopy.length;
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
                    formData.append("id",item.id);
                    formData.append("estado",item.estado =='S' ? 'N' : 'S');
                    const response = await fetch(base_url+"/Parametrizacion/Mipg/CaracterizacionRequisitos/changeData",{method:"POST",body:formData});
                    const objData = await response.json();
                    if(objData.status){
                        let index = app.arrSearch.findIndex(e => e.id == item.id);
                        app.arrSearch[index].estado = item.estado =='S' ? 'N' : 'S';
                        app.arrSearch[index].is_status = app.arrSearch[index].estado =='S' ? 1 : 0;
                        app.search();
                        Swal.fire("Estado actualizado","","success");
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }else{
                    app.search();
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
            window.location.href=base_url+'/parametrizacion/mipg/caracterizacion/requisitos/ver/'+id;
        },
    },
})
