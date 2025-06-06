var app = new Vue({
    el:"#myapp",
    data() {
        return {
            /* General */
            isLoading:false,
            paginaActual: 1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            selectPorPagina:25,
            /* Crear */
            selectGrupo: '',
            intCodArticulo: '',
            txtNombre: '',
            selectUnidad: '',
            intCpc: '',
            txtNombreCpc: '',
            arrGrupo: [],
            arrUnidad: [],
            arrCpc: [],
            txtSearchCpc: '',
            modalCpc: false,
            /* Vista */
            intConsecutivo: 0,
            arrConsecutivos: [],
            /* Buscar */
            arrData: [], arrDataCopy: [],
            intSearchCodigo: '',
            txtSearchNombre: '',
            selectSearchGrupo: '',
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 2){
            this.getView();
        }else if(intPageVal == 3){
            this.getSearch();
        }else{
            this.getInitialData();
        }
    },
    methods: {
        /* Crear */
        async getInitialData() {  
            this.isLoading = true;
            const response = await fetch(base_url+"/Almacen/Recursos/Articulo/getInitialData",{method:"POST"});
            const objData = await response.json();
            this.arrGrupo = objData.arr_grupo;
            this.arrUnidad = objData.arr_unidad;
            await this.getCpc();
            this.isLoading = false;
        },  

        async getCpc(intPagina=1) {
            this.paginaActual = intPagina;
            let formData = new FormData();
            formData.append("txt_search", this.txtSearchCpc);
            formData.append("limite_pagina", this.selectPorPagina);
            formData.append("pagina_actual", this.paginaActual);
            this.isLoading = true;
            const response = await fetch(base_url+"/Almacen/Recursos/Articulo/getCpc",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrCpc = objData.data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.getBotones();
            this.isLoading = false;
        },

        fillDataFromModal(option, items) {
            if (option == "Articulo") {
                this.intCpc = items.grupo;
                this.txtNombreCpc = items.titulo;
                this.txtSearchCpc = "";
                this.modalCpc = false;
            }
        },

        async getCodigo() {
            if(this.selectGrupo == "") {
                this.intCodArticulo = "";
                return false;
            }

            let formData = new FormData();
            formData.append("grupo", this.selectGrupo);
            const response = await fetch(base_url+"/Almacen/Recursos/Articulo/getCodigo",{method:"POST",body:formData});
            const objData = await response.json();
            this.intCodArticulo = objData.codigo_articulo;
        },

        async save() {
            if (this.selectGrupo == "") {
                Swal.fire("Atención!","Debe seleccionar el grupo","warning");
                return false;
            }

            if (this.txtNombre == "" || this.intCodArticulo == "") {
                Swal.fire("Atención!","El código de articulo y nombre no pueden estar vacios","warning");
                return false;
            }

            if (this.selectUnidad == "") {
                Swal.fire("Atención!","Debe seleccionar la unidad de medida","warning");
                return false;
            }

            if (this.txtNombreCpc == "" || this.intCpc == "") {
                Swal.fire("Atención!","El codigo cpc y el nombre de cpc no pueden estar vacios","warning");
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
                    formData.append("grupo", app.selectGrupo);
                    formData.append("nombre", app.txtNombre);
                    formData.append("cod_articulo", app.intCodArticulo);
                    formData.append("unidad", app.selectUnidad);
                    formData.append("cpc", app.intCpc);

                    app.isLoading = true;
                    const response = await fetch(base_url+"/Almacen/Recursos/Articulo/saveArticulo",{method:"POST",body:formData});
                    const objData = await response.json();
                    app.isLoading = false;

                    if (objData.status) {
                        Swal.fire(objData.msg,"","success");
                        if(objData.id){
                            setTimeout(function(){
                                window.location.href=base_url+'/Almacen/Recursos/Articulo/ver/'+objData.id;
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
            // this.isLoading = true;
            const response = await fetch(base_url+"/Almacen/Recursos/Articulo/getView",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            if (objData.status) {
                await this.getInitialData();
                this.intConsecutivo = objData.arr_data.id;
                this.selectGrupo = objData.arr_data.grupo;
                this.intCodArticulo = objData.arr_data.cod_art;
                this.txtNombre = objData.arr_data.nombre;
                this.selectUnidad = objData.arr_data.unidad_id;
                this.intCpc = objData.arr_data.cpc;
                this.txtNombreCpc = objData.arr_data.cpc_nombre;
                this.arrConsecutivos = objData.consecutivos;
            } else {
                Swal.fire(objData.msg,"","warning");
            }  
        },

        async update () {
            if (this.selectGrupo == "") {
                Swal.fire("Atención!","Debe seleccionar el grupo","warning");
                return false;
            }

            if (this.txtNombre == "" || this.intCodArticulo == "") {
                Swal.fire("Atención!","El código de articulo y nombre no pueden estar vacios","warning");
                return false;
            }

            if (this.selectUnidad == "") {
                Swal.fire("Atención!","Debe seleccionar la unidad de medida","warning");
                return false;
            }

            if (this.txtNombreCpc == "" || this.intCpc == "") {
                Swal.fire("Atención!","El codigo cpc y el nombre de cpc no pueden estar vacios","warning");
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
                    formData.append("unidad", app.selectUnidad);
                    formData.append("cpc", app.intCpc);
                    
                    app.isLoading = true;
                    const response = await fetch(base_url+"/Almacen/Recursos/Articulo/updateArticulo",{method:"POST",body:formData});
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
            const response = await fetch(base_url+"/Almacen/Recursos/Articulo/getSearch",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrGrupo = objData.arr_grupos;
            await this.getArticulos();
            this.isLoading = false;
        },

        async getArticulos(intPagina=1) {
            this.paginaActual = intPagina;
            let formData = new FormData();
            formData.append("search_codigo", this.intSearchCodigo);
            formData.append("search_nombre", this.txtSearchNombre);
            formData.append("search_grupo", this.selectSearchGrupo);
            formData.append("limite_pagina", this.selectPorPagina);
            formData.append("pagina_actual", this.paginaActual);
            this.isLoading = true;
            const response = await fetch(base_url+"/Almacen/Recursos/Articulo/getArticulos",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrData = objData.data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.getBotones();
            this.isLoading = false;
        },

        async delate(data) {
            Swal.fire("Se hara hasta que esten listos los articulos","","info");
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
            window.location.href=base_url+"/Almacen/Recursos/Articulo/ver/"+id;
        },

        getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        async arrayFilter() {
            search = this.txtSearch.toLowerCase();
            this.arrData = [...this.arrDataCopy.filter(e=>e.nombre.toLowerCase().includes(search) || e.id.toLowerCase().includes(search))];
        },
    },
})
