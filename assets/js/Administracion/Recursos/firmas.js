import Button from "../../Components/button.js";
const app = {
	components:{
		"app-button":Button
	},
	data() {
		return {
			//Otros
            isLoading:false,

			//Modales
			isModalUsuarios:false,

			//Paginación
            intPagina:1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            intTotalResultados:0,
            selectPorPagina:25,
			arrBotones:[],
            arrData:[],

            //Filtros
            strBuscar:"",
            strCodigo:"",

			//Variables
            strNombre:"",
            objUsuario:{"nombre":"","codigo":""},
            intConsecutivo:"",
            intOrden:1,
            intEstado:1,
            intModulo:1,
            errores:[],
            arrConsecutivos:[],
            arrDetalle:[],
            arrModulos:[],
		};
	},
	mounted(){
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
        save:async function(){
            const vueObj = this;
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
                    formData.append("nombre",vueObj.strNombre);
                    formData.append("descripcion",vueObj.strDescripcion);
                    formData.append("permisos",JSON.stringify(vueObj.arrPermisos));
                    formData.append("estado",vueObj.intEstado);
                    formData.append("consecutivo",vueObj.intConsecutivo);
                    vueObj.isLoading = true;
                    const response = await fetch(base_url+"/Administracion/Sistema/Perfiles/guardar",{method:"POST",body:formData});
                    const objData = await response.json();
                    vueObj.isLoading = false;
                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        if(objData.id && vueObj.intConsecutivo == 0){
                            setTimeout(function(){
                                window.location.href=base_url+'/administracion/sistema/perfiles/ver/'+objData.id;
                            },1500);
                        }else{
                            vueObj.getEdit();
                        }
                    }else{
                        vueObj.errores = objData.errores;
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });
        },

        getData:async function(){
            const formData = new FormData();
            formData.append("codigo",this.intConsecutivo);
            const response = await fetch(base_url+"/Administracion/Sistema/Firmas/getDatosIniciales",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrModulos = objData.modulos;
        },

		getSearch:async function(intPagina=1,tipoBusqueda="buscar",inputBusqueda = ""){
            let strBuscar = inputBusqueda != "" ? inputBusqueda : this.strBuscar;
            this.intPagina = intPagina;
            const formData = new FormData();
            formData.append("action","search");
            formData.append("codigo",this.strCodigo);
            formData.append("buscar",strBuscar);
            formData.append("paginas",this.selectPorPagina);
            formData.append("pagina",this.intPagina);
            this.isLoading = true;
            const response = await fetch(base_url+"/Administracion/Sistema/Perfiles/getBuscar",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            this.arrData = objData.data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.getBotones();
        },

		getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },
        
        getEdit:async function(){
            const codigo = this.$refs.intConsecutivo.value;
            let formData = new FormData();
            formData.append("codigo",codigo);
            this.isLoading = true;
            const response = await fetch(base_url+"/Administracion/Sistema/Perfiles/getDatos",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            if(objData.status){
                this.arrConsecutivos = objData.consecutivos;
                this.intConsecutivo = objData.data.id;
                this.strNombre = objData.data.nombre;
                this.strDescripcion = objData.data.descripcion;
                this.intEstado = objData.data.estado;
                this.arrPermisos = objData.permisos;
            }else{
                window.location.href=base_url+'/administracion/sistema/perfiles/ver/'+objData.consecutivo;
            }
        },

        selectItem:function ({...data},type=""){
            if(type =="sectores"){
                this.objSector = data;
                this.objPrograma = {codigo:"",nombre:"",codigo_subprograma:"",nombre_subprograma:""},
                this.objProducto = {codigo:"",nombre:""},
                this.isModalSectores = false;
            }else if(type =="programas"){
                this.objPrograma = data;
                this.objProducto = {codigo:"",nombre:""},
                this.isModalProgramas = false;
            }else if(type =="productos"){
                this.objProducto = data;
                this.isModalProductos = false;
            }
        },

        addItem:function(){
            const vue = this;
            if(this.objUsuario.codigo == ""){
                Swal.fire("Atención!","Debe seleccionar un firmante","warning");
                return false;
            }

            let validarDetalle = this.arrDetalle.filter(function(e){
                return e.codigo == vue.objUsuario.codigo;
            });

            if(validarDetalle.length > 0){
                Swal.fire("Atención!","Este producto ya fue agregado, intente con otro.","warning");
                return false;
            }

            this.arrDetalle.push(JSON.parse(JSON.stringify(this.objUsuario)));
        },

        delItem:function(data){
            let index = this.arrDetalle.findIndex(function(e){
                return e.codigo_sector == data.codigo_sector && e.codigo_programa == data.codigo_programa && e.codigo_producto == data.codigo_producto;
            });
            this.arrDetalle.splice(index,1);
        },

        view:function(id){
            window.location.href=base_url+'/administracion/sistema/perfiles/ver/'+id
        },

        nextItem:function(type){
            let id = this.intConsecutivo;
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            if(type=="next" && this.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && this.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }
            window.location.href=base_url+'/administracion/sistema/perfiles/ver/'+id;
        },

        delItem:function(id){
            const vueObj = this;
            Swal.fire({
                title:"¿Estás segur@ de eliminar?",
                text:"",
                icon: 'warning',
                showCancelButton:true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText:"Sí, eliminar",
                cancelButtonText:"No, cancelar"
            }).then(async function(result){
                if(result.isConfirmed){
                    const formData = new FormData();
                    formData.append("codigo",id);
                    vueObj.isLoading = true;
                    const response = await fetch(base_url+"/Administracion/Sistema/Perfiles/delDatos",{method:"POST",body:formData});
                    const objData = await response.json();
                    vueObj.isLoading = false;
                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        vueObj.getSearch(vueObj.intPagina,"buscar");
                    }
                }
            });
        },

	}
};
Vue.createApp(app).mount("#myapp");