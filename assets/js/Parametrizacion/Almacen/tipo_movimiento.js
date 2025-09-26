var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            intConsecutivo: 0,
            selectTipoMovimiento: '',
            intCodigo: '',
            txtNombre: '',
            selectTipoComprobante: '',
            arrTipoComprobantes: [],
            intCodigoRev: '',
            txtNombreRev: '',
            selectTipoComprobanteRev: '',
            arrTipoComprobantesRev: [],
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
        async getInitialData() {
            this.isLoading = true;
            const response = await fetch(base_url+"/Parametrizacion/Almacen/TipoMovimiento/getInitialData");
            const objData = await response.json();
            this.arrTipoComprobantes = objData.tipo_comprobantes;
            this.arrTipoComprobantesRev = objData.tipo_comprobantes_rev;
            this.isLoading = false;
        },  

        async getView() {
            const id = this.$refs.intConsecutivo.value;
            let formData = new FormData();
            formData.append("id",id);
            this.isLoading = true;
            const response = await fetch(base_url+"/Parametrizacion/Almacen/TipoMovimiento/getView",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            if (objData.status) {
                await this.getInitialData();
                this.selectTipoMovimiento = objData.data.tipo_mov;
                this.intCodigo = objData.data.codigo;
                this.txtNombre = objData.data.nombre;
                this.selectTipoComprobante = objData.data.tipo_comp;
                this.intCodigoRev = objData.data_rev.codigo;
                this.txtNombreRev = objData.data_rev.nombre;
                this.selectTipoComprobanteRev = objData.data_rev.tipo_comp;
                
            } else {
                Swal.fire(objData.msg,"","warning");
            }  
        },

        async getSearch() {
            this.isLoading = false;
            const response = await fetch(base_url+"/Parametrizacion/Almacen/TipoMovimiento/getSearch");
            const objData = await response.json();
            this.arrData = this.arrDataCopy = objData.arr_data;
            this.isLoading = false;
        },

        async getCodigo() {
            if (this.selectTipoMovimiento == "") {
                this.intCodigo = this.intCodigoRev = "";
                return false;
            }

            let formData = new FormData();
            formData.append("tipo_movimiento",this.selectTipoMovimiento);
            const response = await fetch(base_url+"/Parametrizacion/Almacen/TipoMovimiento/getCodigo",{method:"POST",body:formData});
            const objData = await response.json();
            this.intCodigo = objData.codigo;
            this.intCodigoRev = objData.codigo_rev;
        },

        getNombreRev() {
            if (this.txtNombre == "") {
                this.txtNombreRev = "";
                return false;
            }

            this.txtNombreRev = "Reversion " + this.txtNombre;
        },

        getTipoComprobanteRev() {
            if (this.selectTipoComprobante == "") {
                this.selectTipoComprobanteRev = "";
                return false;
            }

            this.selectTipoComprobanteRev = parseInt(this.selectTipoComprobante) + 2000;
        },

        async arrayFilter() {
            search = this.txtSearch.toLowerCase();
            this.arrData = [...this.arrDataCopy.filter(e=>e.nombre.toLowerCase().includes(search) || e.codigo.toLowerCase().includes(search))];
        },

        //Create, update, delate
        async save () {
            if (this.selectTipoMovimiento == "") {
                Swal.fire("Atención!","Debe seleccionar un tipo de movimiento","warning");
                return false;
            }

            if (this.intCodigo == "" || this.txtNombre == "" || this.selectTipoComprobante == "") {
                Swal.fire("Atención!","Los datos de código, nombre y tipo de comprobante no pueden estar vacios","warning");
                return false;
            }            

            if (this.intCodigoRev == "" || this.txtNombreRev == "" || this.selectTipoComprobanteRev == "") {
                Swal.fire("Atención!","Los datos de reversión de código, nombre y tipo de comprobante no pueden estar vacios","warning");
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
                    formData.append("tipo_movimiento", parseInt(app.selectTipoMovimiento));
                    formData.append("codigo", app.intCodigo);
                    formData.append("nombre", app.txtNombre);
                    formData.append("tipo_comprobante", app.selectTipoComprobante);
                    formData.append("codigo_rev", app.intCodigoRev);
                    formData.append("nombre_rev", app.txtNombreRev);
                    formData.append("tipo_comprobante_rev", app.selectTipoComprobanteRev);
                    app.isLoading = true;
                    const response = await fetch(base_url+"/Parametrizacion/Almacen/TipoMovimiento/saveMovimiento",{method:"POST",body:formData});
                    const objData = await response.json();
                    app.isLoading = false;

                    if (objData.status) {
                        Swal.fire(objData.msg,"","success");
                        if(objData.id){
                            setTimeout(function(){
                                window.location.href=base_url+'/Parametrizacion/Almacen/TipoMovimiento/ver/'+objData.id;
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
            if (this.selectTipoMovimiento == "") {
                Swal.fire("Atención!","Debe seleccionar un tipo de movimiento","warning");
                return false;
            }

            if (this.intCodigo == "" || this.txtNombre == "" || this.selectTipoComprobante == "") {
                Swal.fire("Atención!","Los datos de código, nombre y tipo de comprobante no pueden estar vacios","warning");
                return false;
            }            

            if (this.intCodigoRev == "" || this.txtNombreRev == "" || this.selectTipoComprobanteRev == "") {
                Swal.fire("Atención!","Los datos de reversión de código, nombre y tipo de comprobante no pueden estar vacios","warning");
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
                    formData.append("codigo", app.intCodigo);
                    formData.append("nombre", app.txtNombre);
                    formData.append("tipo_comprobante", app.selectTipoComprobante);
                    formData.append("codigo_rev", app.intCodigoRev);
                    formData.append("nombre_rev", app.txtNombreRev);
                    formData.append("tipo_comprobante_rev", app.selectTipoComprobanteRev);
                    app.isLoading = true;
                    const response = await fetch(base_url+"/Parametrizacion/Almacen/TipoMovimiento/updateMovimiento",{method:"POST",body:formData});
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
            window.location.href=base_url+"/Parametrizacion/Almacen/TipoMovimiento/ver/"+id;
        },
    },
})
