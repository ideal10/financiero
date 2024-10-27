const URL ='vue/administracion/menus/adm-organizarMenus.php';
var app = new Vue({
	el: '#myapp',
	data() {
		return {
			isLoading:false,
			selectEntidades:1,
			arrEntidades:[],
			selectModulos1:'',
			arrModulos1:[],
			arrModulosDetalles: [],
			arrOpciones: [],
			selectedDetalle: null,
	 		showModal: false,
	  		currentOption: {
				id_opcion: null,
				nom_opcion: '',
				ruta_opcion: '',
				comando: '',
				orden: ''
			}
		};
	},
	mounted(){
		this.entidadInicio();
		this.modulo1Inicio();
	},
	methods: {
		entidadInicio: async function(){
			const formData = new FormData();
			formData.append("action","iniEntidad");
			this.isLoading = true;
			const response = await fetch(URL,{method:"POST",body:formData});
			const objData = await response.json();
			this.arrEntidades = objData;
			this.isLoading = false;
		},
		modulo1Inicio: async function(){
			const entiIndex = this.getSelectedIndex();
			const base = this.arrEntidades[entiIndex]?.base || '';
			const usuario = this.arrEntidades[entiIndex]?.usuario || '';
			const formData = new FormData();

			formData.append("action","iniModulo1");
			formData.append("base", base);
			formData.append("usuario", usuario);

			this.isLoading = true;
			const response = await fetch(URL,{method:"POST",body:formData});
			const objData = await response.json();
			this.arrModulos1 = objData;
			this.isLoading = false;
		},
		async obtenerDetallesModulo() {
			const formData = new FormData();
			formData.append("action", "obtenerDetallesModulo");
			formData.append("id_modulo", this.selectModulos1); 
			this.isLoading = true;
			const response = await fetch(URL, { method: "POST", body: formData });
			const objData = await response.json();
			this.arrModulosDetalles = objData;
			this.isLoading = false;
		},
		async obtenerOpciones(id_modulo, id_detalle) {
			const formData = new FormData();
			formData.append("action", "obtenerOpciones");
			formData.append("id_modulo", id_modulo);
			formData.append("id_detalle", id_detalle);
			this.isLoading = true;
			const response = await fetch(URL, { method: "POST", body: formData });
			const objData = await response.json();
			this.$set(this.arrOpciones, id_detalle, objData);
			this.selectedDetalle = id_detalle;
			this.isLoading = false;
		},
		cambioSelectEntidades() {
			this.selectModulos1 = '';
			this.arrModulos1 = []; 
			this.arrModulosDetalles = []; 
			this.arrOpciones = []; 
			this.selectedDetalle = null;
			this.modulo1Inicio();
		},
		cambioSelectModulos1() {
			this.arrModulosDetalles = [];
			this.arrOpciones = [];
			this.selectedDetalle = null;
			this.obtenerDetallesModulo();
		},
		  
		getSelectedIndex: function(){
			return this.arrEntidades.findIndex(e => e.id === this.selectEntidades);
		},
		
		toggleSubmenu(id_detalle) {
			const allItems = document.querySelectorAll('.dropdown-menu li');
			allItems.forEach(item => item.classList.remove('selected'));
		  
			const selectedItem = document.querySelector(`.dropdown-menu li[data-id="${id_detalle}"]`);
			selectedItem.classList.add('selected');
		  
			this.obtenerOpciones(this.selectModulos1, id_detalle);
		  },
		  
		save:function(){
			
		},
		openModal(option) {
			this.currentOption = { ...option };
			this.showModal = true;
		},
		async saveOption() {
			const formData = new FormData();
			formData.append("action", "updateOption");
			formData.append("id_opcion", this.currentOption.id_opcion);
			formData.append("nom_opcion", this.currentOption.nom_opcion);
			formData.append("ruta_opcion", this.currentOption.ruta_opcion);
			formData.append("comando", this.currentOption.comando);
			formData.append("orden", this.currentOption.orden);
	  
			this.isLoading = true;
			await fetch(URL, { method: "POST", body: formData });
			this.isLoading = false;
			this.showModal = false;
			this.obtenerOpciones(this.selectModulos1, this.selectedDetalle); // Actualizar las opciones después de guardar
		},
		  // Método para cancelar la edición
		cancelEdit() {
			this.showModal = false;
		}
	}
});