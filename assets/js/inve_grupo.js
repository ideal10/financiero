var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            intConsecutivo: 0,
            intCodigo: '',
            txtNombre: '',
            arrConceptosContables: [],
            txtSelectConceptoContable: 0,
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
            const response = await fetch(base_url+"/InveGrupo/getInitialData");
            const objData = await response.json();
            this.intCodigo = objData.codigo;
            this.arrConceptosContables = objData.conceptos_contables;
            this.isLoading = false;
        },

        async getEdit() {
            const id = this.$refs.intConsecutivo.value;
            let formData = new FormData();
            formData.append("id",id);
            this.isLoading = true;
            const response = await fetch(base_url+"/InveGrupo/getEdit",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            if (objData.status) {
                await this.getInitialData();
                this.intConsecutivo = objData.data.id;
                this.intCodigo = objData.data.codigo;
                this.txtNombre = objData.data.nombre;
                this.txtSelectConceptoContable = objData.data.concepto_cont_cod;
                this.arrConsecutivos = objData.consecutivos;
            } else {
                Swal.fire(objData.msg,"","warning");
            }  
        },

        async getSearch() {
            this.isLoading = false;
            const response = await fetch(base_url+"/InveGrupo/getSearch");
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

            if (this.txtSelectConceptoContable == "") {
                Swal.fire("Atención!","Debe seleccionar un concepto contable","warning");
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
                    formData.append("concepto_contable", app.txtSelectConceptoContable);

                    app.isLoading = true;
                    const response = await fetch(base_url+"/InveGrupo/saveGrupo",{method:"POST",body:formData});
                    const objData = await response.json();
                    app.isLoading = false;

                    if (objData.status) {
                        Swal.fire(objData.msg,"","success");
                        if(objData.id){
                            setTimeout(function(){
                                window.location.href=base_url+'/InveGrupo/ver/'+objData.id;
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
                Swal.fire("Atención!","No se encuentra consecutivo","warning");
                return false;
            }
            
            if (this.intCodigo == "" || this.txtNombre == "") {
                Swal.fire("Atención!","El codigo y nombre no pueden estar vacios","warning");
                return false;
            }

            if (this.txtSelectConceptoContable == "") {
                Swal.fire("Atención!","Debe seleccionar un concepto contable","warning");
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
                    formData.append("concepto_contable", app.txtSelectConceptoContable);
                    app.isLoading = true;
                    const response = await fetch(base_url+"/InveGrupo/updateGrupo",{method:"POST",body:formData});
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
            window.location.href=base_url+"/InveGrupo/editar/"+id;
        },
    },
})
