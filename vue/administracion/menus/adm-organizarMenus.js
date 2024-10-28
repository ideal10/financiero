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
		this.$nextTick(() => {
			this.initSortable();
		});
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
		obtenerDetallesModulo: async function(){
			const formData = new FormData();
			formData.append("action", "obtenerDetallesModulo");
			formData.append("id_modulo", this.selectModulos1); 
			this.isLoading = true;
			const response = await fetch(URL, { method: "POST", body: formData });
			const objData = await response.json();
			this.arrModulosDetalles = objData;
			this.isLoading = false;
		},
		obtenerOpciones: async function(id_modulo, id_detalle) {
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
			
			this.initSortable();
		},
		cambioSelectEntidades: function(){
			this.selectModulos1 = '';
			this.arrModulos1 = []; 
			this.arrModulosDetalles = []; 
			this.arrOpciones = []; 
			this.selectedDetalle = null;
			this.modulo1Inicio();
		},
		cambioSelectModulos1: function(){
			this.arrModulosDetalles = [];
			this.arrOpciones = [];
			this.selectedDetalle = null;
			this.obtenerDetallesModulo();
		},
		  
		getSelectedIndex: function(){
			return this.arrEntidades.findIndex(e => e.id === this.selectEntidades);
		},
		
		toggleSubmenu: async function(id_detalle) {
			const allItems = document.querySelectorAll('.dropdown-menu li');
			allItems.forEach(item => item.classList.remove('selected'));  
			const selectedItem = document.querySelector(`.dropdown-menu li[data-id="${id_detalle}"]`);
			selectedItem.classList.add('selected');
			
			await this.obtenerOpciones(this.selectModulos1, id_detalle);
		},
		save:function(){
			
		},
		openModal: function(option){
			this.currentOption = { ...option };
			this.showModal = true;
		},
		saveOption: async function(){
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
			this.obtenerOpciones(this.selectModulos1, this.selectedDetalle);
		},
		cancelEdit: function() {
			this.showModal = false;
		},

		initSortable: function() {
			this.$nextTick(() => {
				console.log('arrOpciones[selectedDetalle]:', this.arrOpciones[this.selectedDetalle]);
			  	if (this.$refs.sortable) {
					const sortable = new Sortable(this.$refs.sortable, {
				  		animation: 150,
				  		onEnd: (evt) => {
							console.log('Drag ended:', evt);
							this.updateOrder(evt);
				  		},
				  	draggable: '.draggable'
					});
					console.log('Sortable initialized');
			  	} else {
					console.error('No sortable element found');
			 	}
			});
		},
		   updateOrder: async function(evt) {
			console.log('Updating order...');
			const movedItem = this.arrOpciones[this.selectedDetalle].splice(evt.oldIndex, 1)[0];
			this.arrOpciones[this.selectedDetalle].splice(evt.newIndex, 0, movedItem);
			console.log('Order updated:', this.arrOpciones[this.selectedDetalle]);
		
			const formData = new FormData();
			formData.append("action", "updateOrder");
			formData.append("id_opcion", movedItem.id_opcion);
			formData.append("new_order", evt.newIndex);
		
			this.isLoading = true;
			await fetch(URL, { method: "POST", body: formData });
			this.isLoading = false;
		
			for (let i = 0; i < this.arrOpciones[this.selectedDetalle].length; i++) {
			  if (this.arrOpciones[this.selectedDetalle][i].id_opcion !== movedItem.id_opcion) {
				const updateFormData = new FormData();
				updateFormData.append("action", "updateOrder");
				updateFormData.append("id_opcion", this.arrOpciones[this.selectedDetalle][i].id_opcion);
				updateFormData.append("new_order", i);
		
				this.isLoading = true;
				await fetch(URL, { method: "POST", body: updateFormData });
				this.isLoading = false;
			  }
			}
		},
		deleteOption: async function() {
			const formData = new FormData();
			formData.append("action", "deleteOption");
			formData.append("id_opcion", this.currentOption.id_opcion);
		
			this.isLoading = true;
			await fetch(URL, { method: "POST", body: formData });
			this.isLoading = false;
			this.showModal = false;
			this.obtenerOpciones(this.selectModulos1, this.selectedDetalle);
		},
		confirmSave() {
			Swal.fire({
				title: '¿Estás seguro?',
				text: "¡Vas a guardar los cambios!",
				icon: 'warning',
				showCancelButton: true,
				confirmButtonColor: '#3085d6',
				cancelButtonColor: '#d33',
				confirmButtonText: 'Sí, guardar'
			}).then((result) => {
				if (result.isConfirmed) {
					this.saveOption();
					Swal.fire(
						'¡Guardado!',
						'Tus cambios han sido guardados.',
						'success'
					)
				}
			})
		},
		confirmDelete() {
			Swal.fire({
				title: '¿Estás seguro?',
				text: "¡No podrás revertir esta acción!",
				icon: 'warning',
				showCancelButton: true,
				confirmButtonColor: '#3085d6',
				cancelButtonColor: '#d33',
				confirmButtonText: 'Sí, eliminar'
			}).then((result) => {
				if (result.isConfirmed) {
					this.deleteOption();
					Swal.fire(
						'¡Eliminado!',
						'El ítem ha sido eliminado.',
						'success'
					)
				}
			})
		},
	}
});