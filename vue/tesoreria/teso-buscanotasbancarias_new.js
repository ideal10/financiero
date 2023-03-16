var app = new Vue({ 
	el: '#myapp',
	data:{
		loading: false,
		selectNotas:[],
	},
	mounted: 
	function()
	{
		this.loading = false;
	},
	methods:{
		buscaNotasVentana: async function(fecha1,fecha2){
			this.loading = true;
			var formData = new FormData();
			formData.append('fecha1', fecha1);
			formData.append('fecha2', fecha2);
			await axios.post('vue/tesoreria/teso-notasbancarias_new.php?accion=vNotas',formData)
			.then(
				(response)=>{
					this.selectNotas = response.data.datosproceso;
				}
			).catch((error) => {
				this.error = true
			});
			this.loading = false;
		},
		validarBusqueda: function(){
			let fecha1 = document.getElementById('fc_1198971545').value;
			let fecha2 = document.getElementById('fc_1198971546').value;
			if(fecha1 != ''&& fecha2 != ''){
				let divfecha1 = fecha1.split('/');
				let divfecha2 = fecha2.split('/');
				let f1 = new Date(divfecha1[2], divfecha1[1], divfecha1[0]);
				let f2 = new Date(divfecha2[2], divfecha2[1], divfecha2[0]);
				let fecha1b = divfecha1[2]+"-"+divfecha1[1]+"-"+divfecha1[0];
				let fecha2b = divfecha2[2]+"-"+divfecha2[1]+"-"+divfecha2[0];
				if(f1 <= f2){
					this.buscaNotasVentana(fecha1b,fecha2b);
				}
				else{
					Swal.fire(
						'Error!',
						'La Fecha Inicial no puede ser mayor a la Fecha Final',
						'error'
					);
				}
			}else{
				Swal.fire(
					'Error!',
					'Se debe ingresar Fecha Inicial y Fecha Final',
					'error'
				);
			}
		},
		formatonumero: function(valor){
			return new Intl.NumberFormat("es-CO", {style: "currency", currency: "COP"}).format(valor);
		},
	},
});