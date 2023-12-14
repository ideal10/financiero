var app = new Vue({ 
	el: '#myapp',
	data:{
		


        loading: false,
		infogeneral:[],
	},
	mounted:
	function(){
		this.loading = true;
		this.carga_item();
	},
	methods:{
		carga_item: async function(){
			await axios.post('vue/administracion/adm-firmas_new.php?accion=general')
			.then(
				(response)=>{ console.log(response.data);
					this.infogeneral = response.data.datosfirmas;
				}
			)
			this.loading = false;
		},

		editaFirmas: function(codigo){
			let datos;
			datos = "idr=" + codigo;
			location.href="adm-editafirmas_new.php?" + datos;
		},

		
	}
	
});