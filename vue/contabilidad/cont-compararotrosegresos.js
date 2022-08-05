var app = new Vue({ 
	el: '#myapp',
	data:{
		loading: false,
		infobasico1:[],
	
	},
	mounted:
	function(){
		this.loading = false;
	},
	methods:{
		buscarinformacion1: async function(fecha1,fecha2){
			var formData = new FormData();
			formData.append('fecha1', fecha1);
			formData.append('fecha2', fecha2);
			await axios.post('vue/contabilidad/cont-compararotrosegresos.php?accion=sel1', formData)
			.then(
				(response)=>{
					this.infobasico1 = response.data.datosproceso1;
				}
			).catch((error) => {
				this.error = true;
			});
			this.loading = false;
		},
		buscarinformacion2: async function(fecha1,fecha2){
			var formData = new FormData();
			formData.append('fecha1', fecha1);
			formData.append('fecha2', fecha2);
			await axios.post('vue/contabilidad/cont-compararotrosegresos.php?accion=sel2', formData)
			.then(
				(response)=>{
					this.infobasico1 = response.data.datosproceso1;
				}
			).catch((error) => {
				this.error = true;
			});
			this.loading = false;
		},
		iniciabuscar: function(tipopago){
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
					switch (tipopago){
						case '':
							Swal.fire(
								'Error!',
								'Debe seleccionar el tipo de pago para poder comparar',
								'error'
							);
							break;
						case 1:
							this.loading = true;
							this.buscarinformacion1(fecha1b,fecha2b);
							break;
						case 2:
							this.loading = true;
							this.buscarinformacion2(fecha1b,fecha2b);
							break;
						
					}
					//
				}
				else{
					Swal.fire(
						'Error!',
						'La Fecha Inicial no puede ser mayor a la Fecha Final',
						'error'
					);
				}
			}
			else{
				Swal.fire(
					'Error!',
					'Se debe ingresar Fecha Inicial y Fecha Final',
					'error'
				);
			}
		},
		formatonumero: function(valor)
		{
			return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
		},

		
		
		
	},
});