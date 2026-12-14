import Button from "../js/Components/button.js";
import { openWindow } from "./utils/generales.js";

// Ayuda (/principal/ayuda/{slug}): the help articles published in
// ideal-10.com's panel, read through the General/Ayuda controller.
const app = {
	components:{
		"app-button":Button,
	},

	data() {
		return {
			isLoading: false,
			isModalAyudaBuscar:false,
			strBuscar:"",
			strError:"",

			arrData:[],
			arrModulos:[],

			objAyuda:{slug:"", title:"", module:"", html:""},
		}
	},

	async mounted() {
		this.getDatosIniciales();
		const slug = this.$refs.ruta.value;
		if (slug !== "") {
			this.isLoading = true;
			const response = await fetch(base_url+"/General/Ayuda/getDatos/"+encodeURIComponent(slug));
			const objData = await response.json();
			this.isLoading = false;
			if (objData.status) {
				this.objAyuda = objData.data;
			} else {
				this.strError = objData.msg;
			}
		}
	},

	methods: {
		getDatosIniciales: async function(){
			this.isLoading = true;
			const response = await fetch(base_url+"/General/Ayuda/getDatosIniciales");
			const objData = await response.json();
			this.isLoading = false;
			if (objData.status) {
				this.arrModulos = objData.modulos;
			} else {
				this.strError = objData.msg;
			}
		},

		getSearch:async function(){
			if (this.currentController) {
				this.currentController.abort();
			}
			if (this.strBuscar.trim().length < 2) {
				this.arrData = [];
				return;
			}
			this.currentController = new AbortController();
			const { signal } = this.currentController;

			const formData = new FormData();
			formData.append("buscar",this.strBuscar);

			try {
				const response = await fetch(base_url+"/General/Ayuda/getBuscar",{method:"POST",body:formData,signal});
				const objData = await response.json();
				this.arrData = objData.status ? objData.data : [];
				if (!objData.status) {
					Swal.fire("Error",objData.msg,"error");
				}
			} catch (error) {
				if (error.name !== "AbortError") {
					throw error;
				}
			}
		},

		ver: function(data){
			openWindow(base_url+"/principal/ayuda/"+encodeURIComponent(data.slug));
		},
	},
}

const App = Vue.createApp(app);
App.mount("#myapp");
