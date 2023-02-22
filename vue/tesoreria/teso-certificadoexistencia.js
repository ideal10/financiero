var app = new Vue({ 
	el: '#myapp',
	data:{
		loading: false,
		infobasico1:[],
		searchCodigo: {keywordCodigo: ''},
		searchNombre: {keywordNombre: ''},
		searchDirecc: {keywordDirecc: ''},
	},
	mounted:
	function(){
		this.loading = false;
	},
	methods:{
		buscarinformacion: async function(){
			this.loading = true;
			let keywordCodigo = this.toFormData(this.searchCodigo);
			let dirreporte;
			dirreporte = 'vue/tesoreria/teso-certificadoexistencia.php?accion=buscar';
			await axios.post(dirreporte, keywordCodigo)
			.then(
				(response)=>{
					this.infobasico1 = response.data.datosproceso1;
				}
			).catch((error) => {
				this.error = true;
			});
			this.loading = false;
		},
		buscarinformacion2: async function(){
			this.loading = true;
			let keywordNombre = this.toFormData(this.searchNombre);
			let dirreporte;
			dirreporte = 'vue/tesoreria/teso-certificadoexistencia.php?accion=buscar';
			await axios.post(dirreporte, keywordNombre)
			.then(
				(response)=>{
					this.infobasico1 = response.data.datosproceso1;
				}
			).catch((error) => {
				this.error = true;
			});
			this.loading = false;
		},
		buscarinformacion3: async function(){
			this.loading = true;
			let keywordDirecc = this.toFormData(this.searchDirecc);
			let dirreporte;
			dirreporte = 'vue/tesoreria/teso-certificadoexistencia.php?accion=buscar';
			await axios.post(dirreporte, keywordDirecc)
			.then(
				(response)=>{
					this.infobasico1 = response.data.datosproceso1;
				}
			).catch((error) => {
				this.error = true;
			});
			this.loading = false;
		},
		iniciabuscar: function(){
			this.loading = true;
			this.buscarinformacion();
			
		},
		formatonumero: function(valor){
			return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
		},
		toFormData: function(obj)
		{
			var form_data = new FormData();
			for(var key in obj)
			{
				form_data.append(key, obj[key]);
			}
			return form_data;
		},
	},
});