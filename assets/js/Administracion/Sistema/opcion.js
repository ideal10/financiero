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
			isModalModulos:false,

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
            strRuta:"",
            strComando:"",
            intConsecutivo:"",
            intOrden:1,
            intEstado:1,
            intModulo:"",
            intMenu:"",
            intSeccion:"",
            errores:[],
            arrConsecutivos:[],
            arrModulos:[],
            arrMenus:[],
            arrSecciones:[],

		};
	},
	mounted(){
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 2){
            this.getEdit();
        }else if(intPageVal == 3){
            this.getInitialSearch();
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
                    formData.append("orden",vueObj.intOrden);
                    formData.append("estado",vueObj.intEstado);
                    formData.append("modulo",vueObj.intModulo);
                    formData.append("menu",vueObj.intMenu);
                    formData.append("seccion",vueObj.intSeccion);
                    formData.append("ruta",vueObj.strRuta);
                    formData.append("comando",vueObj.strComando);
                    formData.append("consecutivo",vueObj.intConsecutivo);
                    vueObj.isLoading = true;
                    const response = await fetch(base_url+"/Administracion/Sistema/Opcion/guardar",{method:"POST",body:formData});
                    const objData = await response.json();
                    vueObj.isLoading = false;
                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        if(objData.id && vueObj.intConsecutivo == 0){
                            setTimeout(function(){
                                window.location.href=base_url+'/administracion/sistema/opcion/ver/'+objData.id;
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
            const response = await fetch(base_url+"/Administracion/Sistema/Opcion/getDatosIniciales");
            const objData = await response.json();
            this.arrModulos = objData.modulos;
            this.arrMenus = objData.menus;
            this.arrSecciones = objData.secciones;
        },
        getInitialSearch: async function() {
            this.isLoading = true;
            const response = await fetch(base_url+"/Administracion/Sistema/Opcion/getDatosInicialesBuscar");
            const objData = await response.json();
            this.arrModulos = objData.modulos;
            this.arrMenus = objData.menus;
            this.isLoading = false;
        },
		getSearch:async function(intPagina=1,tipoBusqueda="buscar",inputBusqueda = ""){
            let strBuscar = inputBusqueda != "" ? inputBusqueda : this.strBuscar;
            this.intPagina = intPagina;
            const formData = new FormData();
            formData.append("codigo",this.strCodigo);
            formData.append("buscar",strBuscar);
            formData.append("modulo",this.intModulo);
            formData.append("menu",this.intMenu);
            formData.append("paginas",this.selectPorPagina);
            formData.append("pagina",this.intPagina);
            this.isLoading = true;
            const response = await fetch(base_url+"/Administracion/Sistema/Opcion/getBuscar",{method:"POST",body:formData});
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
            const response = await fetch(base_url+"/Administracion/Sistema/Opcion/getDatos",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            if(objData.status){
                this.arrConsecutivos = objData.consecutivos;
                this.arrModulos = objData.modulos;
                this.arrMenus = objData.menus;
                this.arrSecciones = objData.secciones;
                this.intConsecutivo = objData.data.id_opcion;
                this.strNombre = objData.data.nom_opcion;
                this.strRuta = objData.data.ruta_opcion;
                this.strComando = objData.data.comando;
                this.intModulo = objData.data.modulo;
                this.intOrden = objData.data.orden;
                this.intMenu = objData.data.niv_opcion;
                this.intSeccion = objData.data.orden_sub_menu;
                this.intEstado = objData.data.estado;
            }else{
                window.location.href=base_url+'/administracion/sistema/opcion/ver/'+objData.consecutivo;
            }
        },
        view:function(id){
            window.location.href=base_url+'/administracion/sistema/opcion/ver/'+id
        },
        nextItem:function(type){
            let id = this.intConsecutivo;
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            if(type=="next" && this.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && this.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }
            window.location.href=base_url+'/administracion/sistema/opcion/ver/'+id;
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
                    const response = await fetch(base_url+"/Administracion/Sistema/Opcion/delDatos",{method:"POST",body:formData});
                    const objData = await response.json();
                    vueObj.isLoading = false;
                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        vueObj.getSearch(vueObj.intPagina,"buscar");
                    }
                }
            });
        }
	},
    computed:{
        filterMenu:function(){
            const id = this.intModulo;
            return this.arrMenus.filter(function(e){return e.id_modulo == id;})
        },
        filterSecciones:function(){
            const id = this.intMenu;
            return this.arrSecciones.filter(function(e){return e.menu_id == id;})
        }
    }
};
Vue.createApp(app).mount("#myapp");