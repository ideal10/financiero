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
		cambioSelectModulos1:function(){
			this.modulo1Inicio();
		},
		getSelectedIndex: function(){
            return this.arrEntidades.findIndex(e => e.id === this.selectEntidades);
        },
		save:function(){

		},
	}
});