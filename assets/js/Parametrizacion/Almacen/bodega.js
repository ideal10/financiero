var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            intConsecutivo: 0,
            txtNombre: '',
            txtSelectCc: '',
            arrCentroCostos: [],
            arrConsecutivos: [],
            arrData: [], arrDataCopy: [],
            txtSearch: '',
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 2){
            this.getEdit();
        }else if(intPageVal == 3){
            this.getSearch(1,"buscar");
        }else{
            this.getInitialData();
        }
    },
    methods: {
        async getInitialData() {
            this.isLoading = true;
            const response = await fetch(base_url+"/Parametrizacion/Almacen/Bodega/getInitialData");
            const objData = await response.json();
            this.isLoading = false;
            this.arrCentroCostos = objData.centroCostos;
        },

        async getEdit() {
            const id = this.$refs.intConsecutivo.value;
            let formData = new FormData();
            formData.append("id",id);
            this.isLoading = true;
            const response = await fetch(base_url+"/Parametrizacion/Almacen/Bodega/getEdit",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            if (objData.status) {
                await this.getInitialData();
                this.intConsecutivo = objData.data.id;
                this.txtNombre = objData.data.nombre;
                this.txtSelectCc = objData.data.cc_id;
                this.arrConsecutivos = objData.consecutivos;
            } else {
                Swal.fire(objData.msg,"","warning");
            }  
        },

        async getSearch() {
            // this.isLoading = false;
            const response = await fetch(base_url+"/Parametrizacion/Almacen/Bodega/getSearch");
            const objData = await response.json();
            this.arrData = this.arrDataCopy = objData.arr_data;
            this.isLoading = false;
        },

        async arrayFilter() {
            search = this.txtSearch.toLowerCase();
            this.arrData = [...this.arrDataCopy.filter(e=>e.nombre.toLowerCase().includes(search) || e.id.toLowerCase().includes(search))];
        },

        //Create, update, delate
        async save () {
            if (this.txtNombre == "") {
                Swal.fire("Atención!","El nombre de bodega no puede estar vacio","warning");
                return false;
            }

            if (this.txtSelectCc == "") {
                Swal.fire("Atención!","Debe seleccionar un centro de costos","warning");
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
            }).then(async function(result) {
                if(result.isConfirmed) {
                    const formData = new FormData();
                    formData.append("nombre", app.txtNombre);
                    formData.append("centro_costo", app.txtSelectCc);

                    app.isLoading = true;
                    const response = await fetch(base_url+"/Parametrizacion/Almacen/Bodega/saveBodega",{method:"POST",body:formData});
                    const objData = await response.json();
                    app.isLoading = false;

                    if (objData.status) {
                        Swal.fire(objData.msg,"","success");
                        if(objData.id){
                            setTimeout(function(){
                                window.location.href=base_url+'/Parametrizacion/Almacen/Bodega/ver/'+objData.id;
                            },1500);
                        }
                    }
                    else {
                        Swal.fire(objData.msg,"","warning");
                    }
                }
            });
        },
    
        async update () {
            if (this.intConsecutivo == "") {
                Swal.fire("Atención!","No se encuentra código de bodega","warning");
                return false;
            }
            
            if (this.txtNombre == "") {
                Swal.fire("Atención!","El nombre de bodega no puede estar vacio","warning");
                return false;
            }

            if (this.txtSelectCc == "") {
                Swal.fire("Atención!","Debe seleccionar un centro de costos","warning");
                return false;
            }

            Swal.fire({
                title:"¿Estás segur@ de editar?",
                text:"",
                icon: 'warning',
                showCancelButton:true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText:"Sí, editar",
                cancelButtonText:"No, cancelar"
            }).then(async function(result) {
                if(result.isConfirmed) {
                    const formData = new FormData();
                    formData.append("codigo", app.intConsecutivo);
                    formData.append("nombre", app.txtNombre);
                    formData.append("centro_costo", app.txtSelectCc);
                    app.isLoading = true;
                    const response = await fetch(base_url+"/Parametrizacion/Almacen/Bodega/updateBodega",{method:"POST",body:formData});
                    const objData = await response.json();
                    app.isLoading = false;

                    if (objData.status) {
                        Swal.fire(objData.msg,"","success");
                    }
                    else {
                        Swal.fire(objData.msg,"","warning");
                    }
                }
            });
        },

        delate() {
            Swal.fire("Se hara hasta que esten listos los kardex","","info");
        },

        //formatos
        nextItem:function(type){
            let id = this.intConsecutivo;
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            if(type=="next" && app.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && app.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }
            window.location.href=base_url+"/Parametrizacion/Almacen/Bodega/ver/"+id;
        },
    },
})
