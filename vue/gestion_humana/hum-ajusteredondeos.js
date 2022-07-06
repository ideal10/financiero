var app = new Vue({ 
	el: '#myapp',
	data:{
		numnomina:'',
		vcnomina:'',
		error:'',
		infonomina:[],
		infonominaR:[],
		valsaludtotal:[],
		valpensiontotal:[],
		valfondosoli:[],
		valarl:[],
		valccf:[],
		valsena:[],
		valicbf:[],
		valinte:[],
		valesap:[],
	},
	mounted:
	function(){
		this.cargarInformacionFuncionarios();
	},
	methods:{
		cargarInformacionFuncionarios: async function(){
			await axios.post('vue/gestion_humana/hum-ajusteredondeos.php?accion=datosiniciales&numnomina='+this.numnomina)
			.then(
				(response)=>{
					this.infonomina = response.data.datosfuncionarios;
					this.infonominaR = response.data.datosfuncionarios;
					this.ingresardatosiniciales();
				}
			).catch((error) => {
				this.error = true;
				console.log(error)
			});
		},
		ingresardatosiniciales: function(){

			for (let i = 0; i < app.infonomina.length; i++) {				
				this.valsaludtotal[i] = app.infonomina[i][6];
				this.valpensiontotal[i] = app.infonomina[i][9];
				this.valfondosoli[i] = app.infonomina[i][10];
				this.valarl[i] = app.infonomina[i][11];
				this.valccf[i] = app.infonomina[i][12];
				this.valsena[i] = app.infonomina[i][13];
				this.valicbf[i] = app.infonomina[i][14];
				this.valinte[i] = app.infonomina[i][15];
				this.valesap[i] = app.infonomina[i][16];
			}
		},
		validaringreso: async function(tipo,index){
			switch (tipo){
				case '6':{
					if(this.valsaludtotal[index] != ''){
						const saldo = Math.abs(this.valsaludtotal[index]  - app.infonomina[index][6]);
						if(saldo > 200){
							this.valsaludtotal[index] = app.infonomina[index][6];
							this.valsaludtotal = Object.values(this.valsaludtotal);
							Swal.fire(
								'Error!',
								'No se puede ajustar un redondeo mayor a 200',
								'error'
							);
						}
						else{
							const ultdos = this.valsaludtotal[index].substr(-2) ;
							if(ultdos != '00'){
								this.valsaludtotal[index] = app.infonomina[index][6];
								this.valsaludtotal = Object.values(this.valsaludtotal);
								Swal.fire(
									'Error!',
									'El valor debe ser redondeado a centena (debe terminar en 00)',
									'error'
								);
							}
						}
					}
					else{
						this.valsaludtotal[index] = app.infonomina[index][6];
						this.valsaludtotal = Object.values(this.valsaludtotal);
						Swal.fire(
							'Error!',
							'No se puede dejar en blanco el campo, como minimo dejar en 0',
							'error'
						);
					}
				}break;
				case '9':{
					if(this.valpensiontotal[index] != ''){
						const saldo = Math.abs(this.valpensiontotal[index]  - app.infonomina[index][9]);
						if(saldo > 200){
							this.valpensiontotal[index] = app.infonomina[index][9];
							this.valpensiontotal = Object.values(this.valpensiontotal);
							Swal.fire(
								'Error!',
								'No se puede ajustar un redondeo mayor a 200',
								'error'
							);
						}
						else{
							const ultdos = this.valpensiontotal[index].substr(-2) ;
							if(ultdos != '00'){
								this.valpensiontotal[index] = app.infonomina[index][9];
								this.valpensiontotal = Object.values(this.valpensiontotal);
								Swal.fire(
									'Error!',
									'El valor debe ser redondeado a centena (debe terminar en 00)',
									'error'
								);
							}
						}
					}
					else{
						this.valpensiontotal[index] = app.infonomina[index][9];
						this.valpensiontotal = Object.values(this.valpensiontotal);
						Swal.fire(
							'Error!',
							'No se puede dejar en blanco el campo, como minimo dejar en 0',
							'error'
						);
					}
				}break;
				case '10':{
					if(this.valfondosoli[index] != ''){
						const saldo = Math.abs(this.valfondosoli[index]  - app.infonomina[index][10]);
						if(saldo > 200){
							this.valfondosoli[index] = app.infonomina[index][10];
							this.valfondosoli = Object.values(this.valfondosoli);
							Swal.fire(
								'Error!',
								'No se puede ajustar un redondeo mayor a 200',
								'error'
							);
						}
						else{
							const ultdos = this.valfondosoli[index].substr(-2) ;
							if(ultdos != '00'){
								this.valfondosoli[index] = app.infonomina[index][10];
								this.valfondosoli = Object.values(this.valfondosoli);
								Swal.fire(
									'Error!',
									'El valor debe ser redondeado a centena (debe terminar en 00)',
									'error'
								);
							}
						}
					}
					else{
						this.valfondosoli[index] = app.infonomina[index][10];
						this.valfondosoli = Object.values(this.valfondosoli);
						Swal.fire(
							'Error!',
							'No se puede dejar en blanco el campo, como minimo dejar en 0',
							'error'
						);
					}
				}break;
				case '11':{
					if(this.valarl[index] != ''){
						const saldo = Math.abs(this.valarl[index]  - app.infonomina[index][11]);
						if(saldo > 200){
							this.valarl[index] = app.infonomina[index][11];
							this.valarl = Object.values(this.valarl);
							Swal.fire(
								'Error!',
								'No se puede ajustar un redondeo mayor a 200',
								'error'
							);
						}
						else{
							const ultdos = this.valarl[index].substr(-2) ;
							if(ultdos != '00'){
								this.valarl[index] = app.infonomina[index][11];
								this.valarl = Object.values(this.valarl);
								Swal.fire(
									'Error!',
									'El valor debe ser redondeado a centena (debe terminar en 00)',
									'error'
								);
							}
						}
					}
					else{
						this.valarl[index] = app.infonomina[index][11];
						this.valarl = Object.values(this.valarl);
						Swal.fire(
							'Error!',
							'No se puede dejar en blanco el campo, como minimo dejar en 0',
							'error'
						);
					}
				}break;
				case '12':{
					if(this.valccf[index] != ''){
						const saldo = Math.abs(this.valccf[index]  - app.infonomina[index][12]);
						if(saldo > 200){
							this.valccf[index] = app.infonomina[index][12];
							this.valccf = Object.values(this.valccf);
							Swal.fire(
								'Error!',
								'No se puede ajustar un redondeo mayor a 200',
								'error'
							);
						}
						else{
							const ultdos = this.valccf[index].substr(-2) ;
							if(ultdos != '00'){
								this.valccf[index] = app.infonomina[index][12];
								this.valccf = Object.values(this.valccf);
								Swal.fire(
									'Error!',
									'El valor debe ser redondeado a centena (debe terminar en 00)',
									'error'
								);
							}
						}
					}
					else{
						this.valccf[index] = app.infonomina[index][12];
						this.valccf = Object.values(this.valccf);
						Swal.fire(
							'Error!',
							'No se puede dejar en blanco el campo, como minimo dejar en 0',
							'error'
						);
					}
				}break;
				case '13':{
					if(this.valsena[index] != ''){
						const saldo = Math.abs(this.valsena[index]  - app.infonomina[index][13]);
						if(saldo > 200){
							this.valsena[index] = app.infonomina[index][13];
							this.valsena = Object.values(this.valsena);
							Swal.fire(
								'Error!',
								'No se puede ajustar un redondeo mayor a 200',
								'error'
							);
						}
						else{
							const ultdos = this.valsena[index].substr(-2) ;
							if(ultdos != '00'){
								this.valsena[index] = app.infonomina[index][13];
								this.valsena = Object.values(this.valsena);
								Swal.fire(
									'Error!',
									'El valor debe ser redondeado a centena (debe terminar en 00)',
									'error'
								);
							}
						}
					}
					else{
						this.valsena[index] = app.infonomina[index][13];
						this.valsena = Object.values(this.valsena);
						Swal.fire(
							'Error!',
							'No se puede dejar en blanco el campo, como minimo dejar en 0',
							'error'
						);
					}
				}break;
				case '14':{
					if(this.valicbf[index] != ''){
						const saldo = Math.abs(this.valicbf[index]  - app.infonomina[index][14]);
						if(saldo > 200){
							this.valicbf[index] = app.infonomina[index][14];
							this.valicbf = Object.values(this.valicbf);
							Swal.fire(
								'Error!',
								'No se puede ajustar un redondeo mayor a 200',
								'error'
							);
						}
						else{
							const ultdos = this.valicbf[index].substr(-2) ;
							if(ultdos != '00'){
								this.valicbf[index] = app.infonomina[index][14];
								this.valicbf = Object.values(this.valicbf);
								Swal.fire(
									'Error!',
									'El valor debe ser redondeado a centena (debe terminar en 00)',
									'error'
								);
							}
						}
					}
					else{
						this.valicbf[index] = app.infonomina[index][14];
						this.valicbf = Object.values(this.valicbf);
						Swal.fire(
							'Error!',
							'No se puede dejar en blanco el campo, como minimo dejar en 0',
							'error'
						);
					}
				}break;
				case '15':{
					if(this.valinte[index] != ''){
						const saldo = Math.abs(this.valinte[index]  - app.infonomina[index][15]);
						if(saldo > 200){
							this.valinte[index] = app.infonomina[index][15];
							this.valinte = Object.values(this.valinte);
							Swal.fire(
								'Error!',
								'No se puede ajustar un redondeo mayor a 200',
								'error'
							);
						}
						else{
							const ultdos = this.valinte[index].substr(-2) ;
							if(ultdos != '00'){
								this.valinte[index] = app.infonomina[index][15];
								this.valinte = Object.values(this.valinte);
								Swal.fire(
									'Error!',
									'El valor debe ser redondeado a centena (debe terminar en 00)',
									'error'
								);
							}
						}
					}
					else{
						this.valinte[index] = app.infonomina[index][15];
						this.valinte = Object.values(this.valinte);
						Swal.fire(
							'Error!',
							'No se puede dejar en blanco el campo, como minimo dejar en 0',
							'error'
						);
					}
				}break;
				case '16':{
					if(this.valesap[index] != ''){
						const saldo = Math.abs(this.valesap[index]  - app.infonomina[index][16]);
						if(saldo > 200){
							this.valesap[index] = app.infonomina[index][16];
							this.valesap = Object.values(this.valesap);
							Swal.fire(
								'Error!',
								'No se puede ajustar un redondeo mayor a 200',
								'error'
							);
						}
						else{
							const ultdos = this.valesap[index].substr(-2) ;
							if(ultdos != '00'){
								this.valesap[index] = app.infonomina[index][16];
								this.valesap = Object.values(this.valesap);
								Swal.fire(
									'Error!',
									'El valor debe ser redondeado a centena (debe terminar en 00)',
									'error'
								);
							}
						}
					}
					else{
						this.valesap[index] = app.infonomina[index][16];
						this.valesap = Object.values(this.valesap);
						Swal.fire(
							'Error!',
							'No se puede dejar en blanco el campo, como minimo dejar en 0',
							'error'
						);
					}
				}break;
			}

		},
		
		
	},
});