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
			txtGarantias: 'N',
			txtAnexos: '',
			txtConcepto: '',
			txtBuscar: '',
			txtBuscar2: '',
			listaCdps:[],
			listaCdpsCopy:[],
			listaItems: [],
			objDisponibilidad:{codigo:"", idpaa:"", codpaa:"", modalidad:"", tipoContrato:"", objeto:"", valor:"", nmodalidad:''},
			objTercero:{nombre:"", documento:"", direccion:"", email:"", telefono:"", celular:""},
			objItem:{ descripcion:"", unidad:"", cantidad:"0", valorUnitario:"0", valorTotal:"0"},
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
			this.iniConsecutivo();
		},
		iniConsecutivo: async function() { 
			const vigen = document.getElementById('vigencia').value ; 
			const formData = new FormData();
			formData.append("action", "calConsecutivo");
			formData.append("vigencia", vigen);
			const response = await fetch(URL,{method:"POST",body:formData});
			if (!response.ok) { 
				console.error('Server error:', response.status, response.statusText); 
				return; 
			} 
			const objData = await response.json(); 
			this. txtConsecutivo = objData.codigo;
		},
		iniCDP: async function() { 
			this.iniConsecutivo();
			const fechat = document.getElementById('fc_1198971545').value;
			const fechatAr = fechat.split('/');
			const fechaf = fechatAr[2]+'-'+fechatAr[1]+'-'+fechatAr[0];
			const vig = document.getElementById('vigencia').value;
			const formData = new FormData();
			formData.append("action","iniCDP");
			formData.append("fechaf",fechaf);
			formData.append("vigencia",vig);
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
		calculaTotal: function(){
			this.objItem.valorTotal = Number(this.objItem.cantidad) * Number(this.objItem.valorUnitario);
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
			this.objDisponibilidad.codigo = item.consvigencia;
			this.objDisponibilidad.objeto = item.objeto;
			this.objDisponibilidad.valor = item.valor;
			this.objDisponibilidad.idpaa = item.id_planc;
			this.objDisponibilidad.codpaa = item.cod_planc;
			this.objDisponibilidad.modalidad = item.id_modalidad;
			this.objDisponibilidad.tipoContrato = item.tipo_contrato;
			this.objDisponibilidad.nmodalidad = item.Nom_modalidad;
			this.txtPlazo = item.duracion;
			
			this.isModal2 = false;
		},
		save: async function() {
			if(this.txtContrato != '' && this.txtPlazo != '' && this.txtAnexos != '' && this.txtConcepto != '' && this.objDisponibilidad.codigo != ''){
				Swal.fire({
					title: "¿Estás segur@ de guardar?",
					icon: 'warning',
					showCancelButton: true,
					confirmButtonColor: '#3085d6',
					cancelButtonColor: '#d33',
					confirmButtonText: "Sí, guardar",
					cancelButtonText: "No, cancelar"
				}).then(async function(result) {
					const fecha = document.getElementById('fc_1198971545').value;
					const formData = new FormData();
					formData.append("action", "save");
					formData.append("sConsecutivo", app.txtConsecutivo);
					formData.append("sContrato", app.txtContrato);
					formData.append("sFecha", fecha);
					formData.append("sDiscodigo", app.objDisponibilidad.codigo);
					formData.append("sDisobjeto", app.objDisponibilidad.objeto);
					formData.append("sTerdocumento", app.objTercero.documento);
					formData.append("sDisidpaa", app.objDisponibilidad.idpaa);
					formData.append("sDiscodpaa", app.objDisponibilidad.codpaa);
					formData.append("sDismodalidad", app.objDisponibilidad.modalidad);
					formData.append("sDistipoContrato", app.objDisponibilidad.tipoContrato);
					formData.append("sDisvalor", app.objDisponibilidad.valor);
					formData.append("sGarantias", app.txtGarantias);
					formData.append("sPlazo", app.txtPlazo);
					formData.append("sAnexos", app.txtAnexos);
					formData.append("sConcepto", app.txtConcepto);
					formData.append("clistaItems", JSON.stringify(app.listaItems));
					app.isLoading = true;
					const response = await fetch(URL, { method: "POST", body: formData });
					const objData = await response.json();
					if (objData.status) {
						app.isLoading = false;
						Swal.fire({
							title: "Guardado",
							text: objData.msg,
							icon: "success",
							confirmButtonText: "OK"
						}).then((result) => {
							if (result.isConfirmed) {
								window.location.href = 'ccp-registroContratoCrear.php';
							}
						});
						setTimeout(() => {
							window.location.href = 'ccp-registroContratoCrear.php';
						}, 2000);
					} else {
						Swal.fire("Error", objData.msg, "error");
						console.error("Errores: ", objData.errors);
					}
				});
			}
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
			if ( this.objItem.descripcion != "" && this.objItem.unidad != "") {
				let datosItems = {
					rDescripcion: this.objItem.descripcion,
					rUnidad: this.objItem.unidad,
					rCantidad: this.objItem.cantidad,
					rvUnitario: this.objItem.valorUnitario,
					rvTotal: this.objItem.valorTotal
				}
				this.listaItems.push(datosItems);
				datosItems = [];
				this.objItem = {descripcion:"", unidad:"", cantidad:"0", valorUnitario:"0", valorTotal:"0"};
			}
			else {
				Swal.fire("Atención!","Todos los campos con (*) son obligatorios","warning");
			}
		},
		deleteItem: function(index) {
            this.listaItems.splice(index, 1);
        },
	}
});