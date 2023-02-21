var app = new Vue({ 
	el: '#myapp',
	data:{
		loading: false,
		codcatastral:'',
		infobasico1:[],
	
	},
	mounted:
	function(){
		this.loading = false;
	},
	methods:{
		buscarinformacion: async function(){
			var formData = new FormData();
			let dirreporte;
			formData.append('vigencia', this.codcatastral);
			dirreporte = 'vue/tesoreria/teso-certificadoexistencia.php?accion=buscar';
			await axios.post(dirreporte, formData)
			.then(
				(response)=>{console.log(response.data.datosproceso1);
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
		genera_excell: function(){
			alert();
		},
		direccionaComprobante: function(idCat,tipo_compro,num_compro){
			window.open("cont-buscacomprobantes.php?idCat="+idCat+"&tipo_compro="+tipo_compro+"&num_compro="+num_compro);
		},
	},
});