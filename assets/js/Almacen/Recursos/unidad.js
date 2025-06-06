var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            intConsecutivo: 0,
            txtNombre: '',
            txtSigla: '',
            arrConsecutivos: [],
            arrData: [], arrDataCopy: [],
            txtSearch: '',
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 2){
            this.getView();
        }else if(intPageVal == 3){
            this.getSearch(1,"buscar");
        }else{
            this.getInitialData();
        }
    },
    methods: {
        /* Crear */
        async getInitialData() {  
        },  

        async save() {
            if (this.txtNombre == "" || this.txtSigla == "") {
                Swal.fire("Atención!","El nombre y la sigla no pueden estar vacios","warning");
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
                    formData.append("sigla", app.txtSigla);

                    app.isLoading = true;
                    const response = await fetch(base_url+"/Almacen/Recursos/Unidad/saveUnidad",{method:"POST",body:formData});
                    const objData = await response.json();
                    app.isLoading = false;

                    if (objData.status) {
                        Swal.fire(objData.msg,"","success");
                        if(objData.id){
                            setTimeout(function(){
                                window.location.href=base_url+'/Almacen/Recursos/Unidad/ver/'+objData.id;
                            },1500);
                        }
                    }
                    else {
                        Swal.fire(objData.msg,"","warning");
                    }
                }
            });
        },

        /* Vista */
        async getView() {
            const id = this.$refs.intConsecutivo.value;
            let formData = new FormData();
            formData.append("id",id);
            this.isLoading = true;
            const response = await fetch(base_url+"/Almacen/Recursos/Unidad/getView",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            if (objData.status) {
                this.intConsecutivo = objData.arr_data.id;
                this.txtNombre = objData.arr_data.nombre;
                this.txtSigla = objData.arr_data.sigla;
                this.arrConsecutivos = objData.consecutivos;
            } else {
                Swal.fire(objData.msg,"","warning");
            }  
        },

        async update () {
            if (this.txtNombre == "" || this.txtSigla == "") {
                Swal.fire("Atención!","El nombre y la sigla no pueden estar vacios","warning");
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
                    formData.append("id", app.intConsecutivo);
                    formData.append("nombre", app.txtNombre);
                    formData.append("sigla", app.txtSigla);
                    
                    app.isLoading = true;
                    const response = await fetch(base_url+"/Almacen/Recursos/Unidad/updateUnidad",{method:"POST",body:formData});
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

        /* Buscar */
        async getSearch() {
            let formData = new FormData();
            this.isLoading = true;
            const response = await fetch(base_url+"/Almacen/Recursos/Unidad/getSearch",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrData = this.arrDataCopy = objData.data;
            this.isLoading = false;
        },

        async delate(item, index) {
            Swal.fire({
                title:"¿Estás segur@ de eliminar?",
                text:"",
                icon: 'warning',
                showCancelButton:true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText:"Sí, eliminar",
                cancelButtonText:"No, cancelar"
            }).then(async function(result) {
                if(result.isConfirmed) {
                    const formData = new FormData();
                    formData.append("id", item.id);
                    
                    app.isLoading = true;
                    const response = await fetch(base_url+"/Almacen/Recursos/Unidad/delUnidad",{method:"POST",body:formData});
                    const objData = await response.json();
                    app.isLoading = false;

                    if (objData.status) {
                        Swal.fire(objData.msg,"","success");
                        app.getSearch();
                    }
                    else {
                        Swal.fire(objData.msg,"","warning");
                    }
                }
            });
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
            window.location.href=base_url+"/Almacen/Recursos/Unidad/ver/"+id;
        },

        async arrayFilter() {
            search = this.txtSearch.toLowerCase();
            this.arrData = [...this.arrDataCopy.filter(e=>e.nombre.toLowerCase().includes(search) || e.id.toLowerCase().includes(search))];
        },
    },
})
