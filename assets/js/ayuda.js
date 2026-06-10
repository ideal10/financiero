import Button from "../js/Components/button.js";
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

            arrBotones:[],
			arrData:[],
			arrModulos:[],
			errores:[],

			selectModulo:"",
			strTitulo:"",
		}
	},

	async mounted() {
		this.getDatosIniciales();
	},

	methods: {
		getDatosIniciales: async function(){
			const response = await fetch(base_url+"/General/Ayuda/getDatosIniciales");
            const objData = await response.json();
            this.arrModulos = objData;
		},

		openModal:function(){
			this.isModalAyudaNuevo = true;
			setTinymce("#strDescripcion",600);
		},

		save:function(){
			tinymce.triggerSave();
			const vueObj = this;
            const strDescription = document.querySelector("#strDescripcion").value;
			const data = {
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