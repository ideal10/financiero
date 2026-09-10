import Button from "../js/Components/button.js";
import { openWindow,setTinymce } from "./utils/generales.js";
const app = {
	components:{
		"app-button":Button,
	},

	data() {
		return {
			isLoading: false,
			isModalAyudaBuscar:false,
			isModalAyudaNuevo:false,

			paginaActual: 1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            selectPorPagina:25,
			strBuscar:"",

            arrBotones:[],
			arrData:[],
			arrModulos:[],
			errores:[],

			objAyuda:{id:""},
			
			modalTitulo:"",
			selectModulo:"",
			strTitulo:"",
			intId:"",
			
		}
	},

	async mounted() {
		this.getDatosIniciales();
		const id = this.$refs.ruta.value;
		if (id !== "") {
			const objData = await this.getInfo(id);
			if (objData.status) {
				this.objAyuda = objData.data;
				this.$nextTick(() => {
					this.$refs.descripcion.innerHTML = this.objAyuda.descripcion;
					const links = this.$refs.descripcion.querySelectorAll("a");
					
					const urlObj = new URL(base_url);
					const currentDomain = urlObj.hostname; 

					links.forEach(link => {
						try {
							const linkUrl = new URL(link.href);

							// Solo procesamos enlaces que tengan dominio ideal-10.com
							if (linkUrl.hostname.endsWith("ideal-10.com")) {

								// Reemplazar el subdominio
								linkUrl.hostname = currentDomain;

								// Actualizar el enlace
								link.href = linkUrl.toString();
							}
						} catch (e) {
							// Ignorar enlaces inválidos
						}
					});
				});
			}
		}
	},

	methods: {
		getDatosIniciales: async function(){
			this.isLoading = true;
			const response = await fetch(base_url+"/General/Ayuda/getDatosIniciales");
            const objData = await response.json();
			this.isLoading = false;
            this.arrModulos = objData;
		},

		getInfo:async function(id){
			this.isLoading = true;
			const response = await fetch(base_url+"/General/Ayuda/getDatos/"+id);
			const objData = await response.json();
			this.isLoading = false;
			return objData;
		},

		openModal:function(){
			this.modalTitulo = "Crear artículo";
			this.isModalAyudaNuevo = true;
			setTinymce("#strDescripcion",500);
		},

		getSearch:async function(intPagina=1,tipoBusqueda="buscar"){
            if (this.currentController) {
                this.currentController.abort();
            }
            this.currentController = new AbortController();
            const { signal } = this.currentController;


            this.intPagina = intPagina;
            const formData = new FormData();

            formData.append("buscar",this.strBuscar);
            formData.append("paginas",this.selectPorPagina);
            formData.append("pagina",this.intPagina);
            
            this.isLoading = true;
            const response = await fetch(base_url+"/General/Ayuda/getBuscar",{method:"POST",body:formData,signal});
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

		ver: function(data){
			openWindow(base_url+"/principal/ayuda/"+data.ruta);
		},

		edit: async  function(id){
			const objData = await this.getInfo(id);
			if(objData.status){
				const data = objData.data;
				this.arrModulos = objData.modulos;
				this.selectModulo = data.modulo_id;
				this.strTitulo = data.titulo;
				this.modalTitulo = "Editar artículo";
				this.intId = data.id;
				
				setTinymce("#strDescripcion",500);
				document.querySelector("#strDescripcion").value = data.descripcion;

				this.isModalAyudaNuevo = true;
			}else{
				Swal.fire("Error",objData.msg,"error");
			}
		},

		del:function(id){
			const vueObj = this;
            Swal.fire({
                title:"¿Estás segur@ de eliminar?",
                text:"",
                icon: 'warning',
                showCancelButton:true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText:"Sí",
                cancelButtonText:"No, cancelar"
            }).then(async function(result){
                if(result.isConfirmed){

                    const response = await fetch(base_url+"/General/Ayuda/eliminar/"+id);
                    const objData = await response.json();

                    if(objData.status){
                        Swal.fire("Eliminado","","success");
                        vueObj.getDatosIniciales();
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });

        },

		save:function(){
			tinymce.triggerSave();
			const vueObj = this;
            const strDescription = document.querySelector("#strDescripcion").value;
			const data = {
				id:this.intId,
				titulo:this.strTitulo,
				modulo:this.selectModulo,
				descripcion:strDescription,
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

                    //vueObj.isLoading = true;
                    const response = await fetch(base_url+"/General/Ayuda/guardar",{method:"POST",body:JSON.stringify(data)});
                    const objData = await response.json();
                    //vueObj.isLoading = false;

                    if(objData.status){
						vueObj.arrModulos = objData.modulos;

						if(vueObj.objAyuda.id != ""){
							vueObj.objAyuda.descripcion = strDescription;
							vueObj.objAyuda.titulo = vueObj.strTitulo;
							vueObj.$refs.descripcion.innerHTML = vueObj.objAyuda.descripcion;
						}

						vueObj.isModalAyudaNuevo = false;
                        Swal.fire("Guardado",objData.msg,"success");
                    }else{
                        vueObj.errores = objData.errores;
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });
		},
	},
	computed:{
		
	}
}

const App = Vue.createApp(app);
App.mount("#myapp");