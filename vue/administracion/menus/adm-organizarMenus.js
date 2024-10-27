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
            const objData = await response.json();console.log(objData);
            this.arrOpciones[id_detalle] = objData;
            this.isLoading = false;
        },
		cambioSelectEntidades() {
            this.modulo1Inicio();
        },
		cambioSelectModulos1() {
            this.obtenerDetallesModulo(); 
        },
		getSelectedIndex: function(){
            return this.arrEntidades.findIndex(e => e.id === this.selectEntidades);
        },
		toggleSubmenu(id_detalle) {
            this.obtenerOpciones(this.selectModulos1, id_detalle);
        },
		save:function(){

		},
	}
});