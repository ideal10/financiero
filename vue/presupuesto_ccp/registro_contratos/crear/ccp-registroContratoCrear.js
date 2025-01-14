const URL ='vue/presupuesto_ccp/registro_contratos/crear/ccp-registroContratoCrear.php';
var app = new Vue({
	el: '#myapp',
	data() {
		return {
			isLoading:false,
			isModal: false,
			isModal2: false,
			txtConsecutivo: '',
			txtContrato: '',
			txtPlazo: '',
			txtGarantias: '',
			txtAnexos: '',
			txtConcepto: '',
			txtBuscar: '',
			txtBuscar2: '',
			
			listaCdps:[],
			listaCdpsCopy:[],
			listaItems: [],
			objDisponibilidad:{codigo:"", PAA:"", modalidad:"", tipoContrato:"", objeto:"", valor:""},
			objTercero:{nombre:"", documento:"", direccion:"", email:"", telefono:"", celular:""},
			objItem:{nombre:"", descripcion:"", unidad:"", cantidad:"", valorUnitario:"", valorTotal:""},
			arrTerceros: [],
			arrTercerosCopy: [],
			arrDisponibilidad: [],
			arrDisponibilidadCopy: [],
			txtResultados: 0,
			txtResultados2: 0,
			
		};
	},
	mounted(){
		this.iniFecha();
		this.iniTercero();
		
		
	},
	methods: {
		iniFecha: function() { 
			const obtenerFechaActual = () => { 
				const hoy = new Date(); 
				const dia = `${hoy.getDate()}`.padStart(2, '0'); 
				const mes = `${hoy.getMonth() + 1}`.padStart(2, '0'); 
				const ano = hoy.getFullYear();
				document.getElementById('vigencia').value = ano;
				return `${dia}/${mes}/${ano}`; 
			};
			document.getElementById('fc_1198971545').value = obtenerFechaActual(); 
		},
		iniCDP: async function() { 
			const fechat = document.getElementById('fc_1198971545').value;
			const fechatAr = fechat.split('/');
			const fechaf = fechatAr[2]+'-'+fechatAr[1]+'-'+fechatAr[0];
			const vig = document.getElementById('vigencia').value;
			//const vig = '2024';
			const formData = new FormData();
			formData.append("action","iniCDP");
			formData.append("fechaf",fechaf);
			formData.append("vigencia",vig);console.log(vig);
			this.isLoading = true;
			const response = await fetch(URL,{method:"POST",body:formData});
			const objData = await response.json();
			this.arrDisponibilidad = objData.cdps;
			this.arrDisponibilidadCopy = objData.cdps;
			this.txtResultados2 = this.arrDisponibilidad.length;
			this.isLoading = false;
			this.isModal2 = true;
			
		},
		iniTercero: async function() {
			const formData = new FormData();
			formData.append("action","iniTerceros");
			this.isLoading = true;
			const response = await fetch(URL,{method:"POST",body:formData});
			const objData = await response.json();
			this.arrTerceros = objData.terceros;
			this.arrTercerosCopy = objData.terceros;
			this.txtResultados = this.arrTerceros.length;
			if(objData.tercero != null){
				this.objTercero = objData.tercero;
			}
			this.isLoading = false;
		},
		buscarCdp: async function(){
			if(this.cdp != ''){
				const fechat = document.getElementById('fc_1198971545').value;
				const fechatAr = fechat.split('/');
				const fechaf = fechatAr[2]+'-'+fechatAr[1]+'-'+fechatAr[0];
				var vig = this.txtVigencia;
				this.loading = true;
				await axios.post('vue/presupuesto_ccp/ccp-rppbasico.php?action=buscarCdp&cdp=' + this.cdp + '&vigencia=' + vig + '&fecha=' + fechaf)
				.then((response) => {
					if(response.data.conSaldo){
						app.buscaInformacionCdp();
					}else{
						Swal.fire(
							'El cdp no tiene saldo.',
							'Este cdp no exites o no tiene saldo.',
							'warning'
							).then((result) => {
								this.cdp = '';
								this.fechaCdp = '';
								this.solicita = '';
								this.objeto = '';
								this.detallesCdp = [];  
							});
					}
					
				}).finally(() => {
					this.loading =  false;
				});
				
			}else{
				
				this.fechaCdp = '';
				this.solicita = '';
				this.objeto = '';
				this.detallesCdp = [];
			}
			this.seleccioncarConsecutivo();
			//this.parametrosCompletos();
		},

		search: function(type = "", objeto = "objTercero") { 
			let obj = null; 
			if (type === "documento") { 
				obj = this.arrTerceros.find(e => e.documento == this[objeto].documento); 
				if (obj) { 
					this[objeto].nombre = obj.nombre || ""; 
					this[objeto].direccion = obj.direccion || "Sin Información"; 
					this[objeto].email = obj.email || "Sin Información"; 
					this[objeto].telefono = obj.telefono || "Sin Información"; 
					this[objeto].celular = obj.celular || "Sin Información"; 
				} else { 
					this[objeto].documento = ""; 
					this[objeto].nombre = ""; 
					this[objeto].direccion = "Sin Información"; 
					this[objeto].email = "Sin Información"; 
					this[objeto].telefono = "Sin Información"; 
					this[objeto].celular = "Sin Información"; 
					Swal.fire('No encontrado', 'No se encuentra almacenado ese tercero.', 'warning'); 
				} 
			} else { 
				let search = this.txtBuscar.toLowerCase(); 
				this.arrTercerosCopy = this.arrTerceros.filter(e => e.nombre.toLowerCase().includes(search) || e.documento.toLowerCase().includes(search)); 
				if (this.arrTercerosCopy.length === 0) { 
					this.objTercero.nombre = ""; 
					this.objTercero.direccion = "Sin Información"; 
					this.objTercero.email = "Sin Información"; 
					this.objTercero.telefono = "Sin Información"; 
					this.objTercero.celular = "Sin Información"; 
				} this.txtResultados = this.arrTercerosCopy.length; 
			} 
		},
		search2: function(type = "", objeto = "objDisponibilidad") {
			let obj = null; 
			if (type === "documento") {
				obj = this.arrFuncionarios.find(e => e.documento == this[objeto].documento); 
				if (obj && !this.listaFuncionarios.some(funcionario => funcionario.funDocumento === obj.documento)) { 
					this[objeto].nombre = obj.nombre;
					this[objeto].nombrecargo = obj.nombrecargo;
					this[objeto].codcargo = obj.codcargo;
					this[objeto].dependencia = obj.dependencia;
					this[objeto].nombrearea = obj.nombrearea;
					this[objeto].usuarioest = obj.usuarioest;
				} else { 
					this[objeto].documento = ""; 
					Swal.fire('No encontrado', 'No se encuentra almacenado ese funcionario o ya está agregado.', 'warning'); 
				}
			} else { 
				this.filterFuncionarios();
			} 
		},
		selectItem: function({ ...item }) { 
			this.objTercero.nombre = item.nombre || "";
			this.objTercero.documento = item.documento || "Sin Información";
			this.objTercero.direccion = item.direccion || "Sin Información";
			this.objTercero.email = item.email || "Sin Información";
			this.objTercero.telefono = item.telefono || "Sin Información";
			this.objTercero.celular = item.celular || "Sin Información";
			this.isModal = false;
		},
		selectItem2: function({...item}){
			this.objDisponibilidad = item;
			this.isModal2 = false;
		},
		save: async function() {
		},
		showTab:function(tab){
			let tabs = this.$refs.rTabs.children;
			let tabsContent = this.$refs.rTabsContent.children;
			for (let i = 0; i < tabs.length; i++) {
				tabs[i].classList.remove("active");
				tabsContent[i].classList.remove("active")
			}
			tabs[tab-1].classList.add("active");
			tabsContent[tab-1].classList.add("active")
		},
		agregarItem: function() {
			if (this.objItem.nombre != "" && this.objItem.descripcion != "" && this.objItem.unidad != "") {
				let datosItems = {
					rNombre: this.objItem.nombre,
					rDescripcion: this.objItem.descripcion,
					rUnidad: this.objItem.unidad,
					rCantidad: this.objItem.cantidad,
					rvUnitario: this.objItem.valorUnitario,
					rvTotal: this.objItem.valorTotal
				}
				this.listaItems.push(datosItems);
				datosItems = [];
				this.objItem = {nombre:"", descripcion:"", unidad:"", cantidad:"", valorUnitario:"", valorTotal:""};
				//this.filterFuncionarios();
			}
			else {
				Swal.fire("Atención!","Todos los campos con (*) son obligatorios","warning");
			}
		},
	}
});