var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            intConsecutivo: 0,
            intCodigo: '',
            txtNombre: '',
            arrConceptoEntrada: [],
            txtSelectConceptoEntrada: '',
            arrConceptoSalida: [],
            txtSelectConceptoSalida: '',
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
            const response = await fetch(base_url+"/Parametrizacion/Almacen/Grupo/getInitialData");
            const objData = await response.json();
            this.intCodigo = objData.codigo;
            this.arrConceptoEntrada = objData.conceptos_entrada;
            this.arrConceptoSalida = objData.conceptos_salida;
            this.isLoading = false;
        },

        async getEdit() {
            const id = this.$refs.intConsecutivo.value;
            let formData = new FormData();
            formData.append("id",id);
            this.isLoading = true;
            const response = await fetch(base_url+"/Parametrizacion/Almacen/Grupo/getEdit",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            if (objData.status) {
                await this.getInitialData();
                this.intConsecutivo = objData.data.id;
                this.intCodigo = objData.data.codigo;
                this.txtNombre = objData.data.nombre;
                this.txtSelectConceptoEntrada = objData.data.concepto_entrada;
                this.txtSelectConceptoSalida = objData.data.concepto_salida;
                this.arrConsecutivos = objData.consecutivos;
            } else {
                Swal.fire(objData.msg,"","warning");
            }  
        },

        async getSearch() {
            this.isLoading = false;
            const response = await fetch(base_url+"/Parametrizacion/Almacen/Grupo/getSearch");
            const objData = await response.json();
            this.arrData = this.arrDataCopy = objData.arr_data;
            this.isLoading = false;
        },

        async arrayFilter() {
            search = this.txtSearch.toLowerCase();
            this.arrData = [...this.arrDataCopy.filter(e=>e.nombre.toLowerCase().includes(search) || e.codigo.toLowerCase().includes(search))];
        },

        //Create, update, delate
        async save () {
            if (this.intCodigo == "" || this.txtNombre == "") {
                Swal.fire("Atención!","El codigo y nombre no pueden estar vacios","warning");
                return false;
            }

            if (this.txtSelectConceptoEntrada == "" || this.txtSelectConceptoSalida == "") {
                Swal.fire("Atención!","Debe seleccionar un concepto contable de entrada y salida","warning");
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
                    formData.append("codigo", app.intCodigo);
                    formData.append("nombre", app.txtNombre);
                    formData.append("concepto_entrada", app.txtSelectConceptoEntrada);
                    formData.append("concepto_salida", app.txtSelectConceptoSalida);
                    app.isLoading = true;
                    const response = await fetch(base_url+"/Parametrizacion/Almacen/Grupo/saveGrupo",{method:"POST",body:formData});
                    const objData = await response.json();
                    app.isLoading = false;

                    if (objData.status) {
                        Swal.fire(objData.msg,"","success");
                        if(objData.id){
                            setTimeout(function(){
                                window.location.href=base_url+'/Parametrizacion/Almacen/Grupo/ver/'+objData.id;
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
            if (this.intCodigo == "" || this.txtNombre == "") {
                Swal.fire("Atención!","El codigo y nombre no pueden estar vacios","warning");
                return false;
            }

            if (this.txtSelectConceptoEntrada == "" || this.txtSelectConceptoSalida == "") {
                Swal.fire("Atención!","Debe seleccionar un concepto contable de entrada y salida","warning");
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
                    formData.append("codigo", app.intCodigo);
                    formData.append("nombre", app.txtNombre);
                    formData.append("concepto_entrada", app.txtSelectConceptoEntrada);
                    formData.append("concepto_salida", app.txtSelectConceptoSalida);
                    app.isLoading = true;
                    const response = await fetch(base_url+"/Parametrizacion/Almacen/Grupo/updateGrupo",{method:"POST",body:formData});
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

        delate(item, index) {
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
                    formData.append("codigo", item.codigo);
                    app.isLoading = true;
                    const response = await fetch(base_url+"/Parametrizacion/Almacen/Grupo/deleteGrupo",{method:"POST",body:formData});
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
            window.location.href=base_url+"/Parametrizacion/Almacen/Grupo/ver/"+id;
        },
    },
})
