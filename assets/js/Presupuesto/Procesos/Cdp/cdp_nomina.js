const URL = "presupuesto_ccpet/cdpNomina/controllers/registro_controller.php";
const URLEXCEL = "plan-solicitudCdpExcel.php";
const URLPDF = "solicitudCdpPdf.php";

var app = new Vue({
	el:"#myapp",
	data() {
		return {
			/* general */
			isLoading: false,
			tipoMovimiento: '',
			tiposDeMovimiento: [],
			fecha: this.obtenerFechaActual(),
			vigencia: this.obtenerAnoActual(),
			objSolicitud: {codigo:"", nomina:"", descripcion:""},
			solicitante: '',
			objeto: '',

			arrData:[],
			arrDataCopy:[],
			valorFuentes:[],
			sumaTotal: 0,
			sumaSaldo:0,
			objTemporal: {proyecto:"", programatico:"", cuentaPresu:"", fuente:"", seccionPresu:"", id:""},

			/* modal Solicitud */
            modalSolicitud: false,
            solicitudes: [],

			/* modal fuentes */
			modalFuentes:false,
			dataFuente:[],

			/* modal informacion por funcionarios */
			seccionP_titulo:'',
			proyecto_titulo:'',
			modalFuncionarios:false,
			arrDataFuncionarios:[],
			arrAuxDataFuncionarios:[],
			valorFuentesG:[],
			txtBuscar:'',
			txtResultados:0,

			/* modal dividir funcionario */
			modalDivFuncionario:false,
			arrDataDivFuncionario:[],
			valorFuentesD:[],
			valorPagoD:[],
			valorTotal:0
		}
	},
	mounted() {
		this.intPageVal = this.$refs.pageType.value; 
		switch (this.intPageVal){
			case '1':
				this.get();
				break;
			case '2':
				this.getSearch();
				break;
			case '3':
				this.getVisualizar();
		}
	},
	methods: {
		obtenerFechaActual() {
			const fechaActual = new Date();
			const dia = String(fechaActual.getDate()).padStart(2, '0');
			const mes = String(fechaActual.getMonth() + 1).padStart(2, '0');
			const ano = fechaActual.getFullYear();
			this.vigencia = ano;
			return `${ano}-${mes}-${dia}`;
		},

		obtenerAnoActual() {
			const fechaActual = new Date();
			return fechaActual.getFullYear();
		},

		actualizarVigencia() {
			const fechaActual = new Date(this.fecha);
			this.vigencia = fechaActual.getFullYear();
		},

		async get() {
			const formData = new FormData();
			this.isLoading = true;
			const response = await fetch(base_url+"/Presupuesto/Procesos/Cdp/CdpNomina/CdpNomina/get");
			const objData = await response.json();
			this.solicitudes = objData.solicitudes;
			this.tiposDeMovimiento = objData.tiposDeMovimiento;
			this.tipoMovimiento = this.tiposDeMovimiento[0].id;
			this.isLoading = false;
		},

		async getSearch() {
			const formData = new FormData();
			const response = await fetch(base_url+"/Presupuesto/Procesos/Cdp/CdpNomina/CdpNomina/getSearch");
			const objData = await response.json();
		},

		async getVisualizar() {
			/* this.id = new URLSearchParams(window.location.search).get('id');
			const formData = new FormData();
			formData.append("action","visualizar");
			formData.append("id",this.id);
			const response = await fetch(base_url+"/Presupuesto/Procesos/Cdp/CdpNomina/CdpNomina/getSearch",{method:"POST",body:formData});
			const objData = await response.json(); */
		},

		async getDataSolicitud(nomina) {
			const formData = new FormData();
			formData.append("action","dataSolicitud");
			formData.append("nomina",nomina);
			formData.append("vigencia",this.vigencia);
			this.isLoading = true;
			const response = await fetch(base_url+"/Presupuesto/Procesos/Cdp/CdpNomina/CdpNomina/dataSolicitud",{method:"POST",body:formData});
			const objData = await response.json();
			this.arrData = objData.dataSolicitud;
			this.agruparInformacion();
			this.isLoading = false
		},

		async agruparInformacion() {
			let vid = 0;
			let groupedData = {};
			for (let curr of this.arrData) {
				let key = `${curr.seccionPresu}-${curr.centroCosto}-${curr.cuentaPresu}-${curr.proyecto}-${curr.programatico}-${curr.fuente}-${curr.meta}`;
				if (!groupedData[key]) {
					groupedData[key] = {
						id: vid,
						tipoPago: curr.tipoPago,
						centroCosto: curr.centroCosto,
						seccionPresu: curr.seccionPresu,
						nombreSeccionP: curr.nombreSeccionP,
						cuentaPresu: curr.cuentaPresu,
						NombreCuentaP: curr.NombreCuentaP,
						proyecto: curr.proyecto,
						nombreProyecto: curr.nombreProyecto,
						programatico: curr.programatico,
						nombreProgramatico: curr.nombreProgramatico,
						fuente: curr.fuente,
						tipoGasto: curr.tipoGasto,
						valor: 0,
						saldo: curr.saldo,
						meta:curr.meta,
					};
					this.valorFuentes[vid] = curr.fuente;
					vid++;
				}
				groupedData[key].valor += Number(curr.valor);
			}
			/* for (let key in groupedData) {
				let grupo = groupedData[key];
				grupo.saldo = await this.calcularSaldo(
					grupo.cuentaPresu, 
					grupo.fuente, 
					grupo.seccionPresu, 
					grupo.programatico,
					grupo.proyecto,
				);
			} */
			this.arrDataCopy = Object.values(groupedData);
			this.sumaTotal = this.arrDataCopy.reduce((acc, obj) => acc + Number(obj.valor), 0);
			this.sumaSaldo = this.arrDataCopy.reduce((acc, obj) => acc+Number(obj.saldo), 0);
		},
		
		

		async optenerFuentes(tipoGasto, proyecto, programatico, cuentaPresu, fuente, seccionPresu,meta, id = ''){
			this.objTemporal.proyecto = proyecto;
			this.objTemporal.programatico = programatico;
			this.objTemporal.cuentaPresu = cuentaPresu
			this.objTemporal.fuente = fuente;
			this.objTemporal.seccionPresu = seccionPresu;
			this.objTemporal.id = id;
			const formData = new FormData();
			formData.append("action","optenerFuentes");
			formData.append("tipoGasto",tipoGasto);
			formData.append("proyecto",proyecto);
			formData.append("programatico",programatico);
			formData.append("meta",meta);
			formData.append("cuentaPresu",cuentaPresu);
			this.isLoading = true;
			const response = await fetch(base_url+"/Presupuesto/Procesos/Cdp/CdpNomina/CdpNomina/obtenerFuentes",{method:"POST",body:formData});
			const objData = await response.json();
			this.dataFuente = objData.dataFuentes;
			this.isLoading = false;
			this.modalFuentes = true;
		},
		
		desplegarFuncionarios(vproyecto, vprogramatico, vcuentaPresu, vfuente, vseccionPresu, vcentroCosto, vnombreSeccionP, vnombreProyecto) {
			this.arrAuxDataFuncionarios = this.arrDataFuncionarios = this.arrData.reduce((acc, item) => {
				if (item.seccionPresu === vseccionPresu && item.centroCosto === vcentroCosto && item.proyecto === vproyecto 
					&& item.programatico === vprogramatico && item.cuentaPresu === vcuentaPresu && item.fuente === vfuente){
					this.valorFuentesG[item.id] = item.fuente;
					acc.push(item);
				}
				return acc;
			}, []);
			this.txtResultados = this.arrAuxDataFuncionarios.length;
			this.seccionP_titulo = vnombreSeccionP;
			if(vnombreProyecto == ''){
				this.proyecto_titulo = "Presupuesto por Funcionamiento";
			}else{
				this.proyecto_titulo = vnombreProyecto;
			}
			this.modalFuncionarios = true;
		},

		desplegarDivFuncionario(idfuncionario){
			let total = 0;
			this.arrDataDivFuncionario = this.arrData.reduce((acc, item) => {
				if (item.idAux === idfuncionario ){
					this.valorFuentesG[item.id] = item.fuente;
					total = total + item.valor;
					acc.push(item);
				}
				return acc;
			}, []);
			this.valorTotal = total;
			this.modalDivFuncionario = true;
		},

		search: function() {
			let search = this.txtBuscar.toLowerCase(); 
			this.arrAuxDataFuncionarios = this.arrDataFuncionarios.filter(e => e.nomFuncionario.toLowerCase().includes(search) || e.documento.toLowerCase().includes(search) ); 
			this.txtResultados = this.arrAuxDataFuncionarios.length;
		},

		filter(type="") {
			if(type=="area"){
				if (this.selectArea != 0) {
					this.cdps = [...this.cdpsCopy.filter((e)=>{return e.area==app.selectArea})];
				} else {
					this.cdps = this.cdpsCopy;    
				}
			} else if (type=="modalTerceroTxt") {
				let search = this.txtSearch.toLowerCase();
				this.terceros = [...this.tercerosCopy.filter(e=>e.cedulanit.toLowerCase().includes(search) || e.nombre.toLowerCase().includes(search))];
			} else if (type=="modalBancoTxt") {
				let search = this.txtSearch.toLowerCase();
				this.bancos = [...this.bancosCopy.filter(e=>e.numero_cuenta.toLowerCase().includes(search) || e.tipo_cuenta.toLowerCase().includes(search))];
			}
		},

		selectItem: async function(type = "", item) {
			const vueObject = this;;
			
			if (type == "vSolic") {
				this.objSolicitud.codigo = item.solicitud;
				this.objSolicitud.nomina = item.nomina;
				this.objeto = item.descripcion;
				this.getDataSolicitud(item.nomina);
				this.modalSolicitud = false;
			} else if (type == "vFuente") { 
				const promises = [];
				let itemsActualizados = [];
				this.modalFuentes = false;
				this.isLoading = true;

				const itemsAfectados = [];

				this.arrData = this.arrData.map(function (arrItem) {
					if (
						arrItem.proyecto === vueObject.objTemporal.proyecto &&
						arrItem.programatico === vueObject.objTemporal.programatico &&
						arrItem.cuentaPresu === vueObject.objTemporal.cuentaPresu &&
						arrItem.fuente === vueObject.objTemporal.fuente &&
						arrItem.seccionPresu === vueObject.objTemporal.seccionPresu
					) {
						itemsActualizados.push(arrItem.id || arrItem.codFuncionario);

						if (vueObject.objTemporal.id == '') {
							arrItem.fuente = item.codigo_fuente;
						} else {
							if (vueObject.objTemporal.id == arrItem.id) {
								arrItem.fuente = item.codigo_fuente;
								vueObject.valorFuentesG[arrItem.id] = item.codigo_fuente;
							}
						}

						itemsAfectados.push(arrItem);
					}
					return arrItem;
				});

				const mapaParametros = {};

				itemsAfectados.forEach(function (arrItem) {
					const tipoPresupuesto = arrItem.programatico != "" ? 3 : 1;
					const clave = [
						arrItem.cuentaPresu,
						arrItem.fuente,
						tipoPresupuesto,
						arrItem.seccionPresu,
						arrItem.proyecto,
						arrItem.programatico,
						app.vigencia,
					].join('|');

					if (!mapaParametros[clave]) {
						mapaParametros[clave] = {
							clave: clave,
							parametros: {
								rubro:                arrItem.cuentaPresu,
								fuente:               arrItem.fuente,
								tipo_presupuesto:     tipoPresupuesto,
								seccion_presupuestal: arrItem.seccionPresu,
								indicador:            arrItem.programatico,
								bpin:                 arrItem.proyecto,
								vigenCDP:             app.vigencia,
							},
							ids: [],
						};
					}
					mapaParametros[clave].ids.push(arrItem.id || arrItem.codFuncionario);
				});

				const listaParametros = Object.values(mapaParametros).map(function (p) {
					return { clave: p.clave, parametros: p.parametros };
				});

				if (listaParametros.length > 0) {
					const formData = new FormData();
					formData.append("items", JSON.stringify(listaParametros));

					const promise = fetch(
						base_url + "/Presupuesto/Procesos/Cdp/CdpNomina/CdpNomina/getSaldosLote",
						{ method: "POST", body: formData }
					)
					.then(function (response) { return response.json(); })
					.then(function (data) {
						const saldoPorClave = {};
						(data.data || []).forEach(function (r) {
							saldoPorClave[r.clave] = r.saldo;
						});

						itemsAfectados.forEach(function (arrItem) {
							const tipoPresupuesto = arrItem.programatico != "" ? 3 : 1;
							const clave = [
								arrItem.cuentaPresu,
								arrItem.fuente,
								tipoPresupuesto,
								arrItem.seccionPresu,
								arrItem.proyecto,
								arrItem.programatico,
								app.vigencia,
							].join('|');

							vueObject.$set(arrItem, 'saldo', saldoPorClave[clave] ?? 0);
						});

						return true;
					});

					promises.push(promise);
				}

				await Promise.all(promises);

				this.$nextTick(() => {
					this.agruparInformacion();
					this.ordenarArrDataCopy();
					this.objTemporal = { proyecto: "", programatico: "", cuentaPresu: "", fuente: "", seccionPresu: "", id: "" };
					this.isLoading = false;
				});
			}
		},

		calcularSubTotal() {
			if (this.cantidad == "" || this.valorUnitario == "") {
				return false;
			}

			let total = parseFloat(this.cantidad) * parseFloat(this.valorUnitario);
			total = total.toFixed(2);
			this.subTotal = total;

		},

		ordenarArrDataCopy() {
			this.arrDataCopy.sort((a, b) => {
				if (a.seccionPresu < b.seccionPresu) return -1;
				if (a.seccionPresu > b.seccionPresu) return 1;
		
				if (a.proyecto < b.proyecto) return -1;
				if (a.proyecto > b.proyecto) return 1;
		
				if (a.programatico < b.programatico) return -1;
				if (a.programatico > b.programatico) return 1;
		
				if (a.cuentaPresu < b.cuentaPresu) return -1;
				if (a.cuentaPresu > b.cuentaPresu) return 1;
		
				return 0;
			});
		},

		async save() {
			
			if (this.fecha == "" || this.objeto == "") {
				Swal.fire("Atención", "Todos los campos con (*) son obligatorios","warning");
				return false;
			}

			if (this.arrDataCopy.length == 0) {
				Swal.fire("Atención", "Debes agregar al menos un ITEM para poder guardar la información","warning");
				return false;
			}

			const camposAExcluir = new Set([
				'nombreSeccionP', 'NombreCuentaP', 
				'nombreProyecto', 'nombreProgramatico'
			]);

			const arrData_aux = this.arrData.map(item => {
				return Object.fromEntries(
					Object.entries(item).filter(([key]) => !camposAExcluir.has(key))
				);
			});
			arrData_aux.forEach(e => {
				if(e.valor > e.saldo){
					e.estado = false;
				}else{
					e.estado = true;
				}
			});
			if(arrData_aux.filter(function(e){return e.estado ===false}).length > 0){
				Swal.fire("Atención!","El valor no puede ser mayor al saldo","warning");
				return false;
			}
			const haySaldosInsuficientes = this.arrDataCopy.some(item => item.saldo < item.valor);
			if (haySaldosInsuficientes) {
				Swal.fire("Atención!","No hay saldo en algunas cuentas","warning");
				return false;
			}
			const payload = {
				fecha: this.fecha,
				vigencia: this.vigencia,
				solicitud: this.objSolicitud?.codigo,
				solicitante: this.solicitante,
				objeto: this.objeto,
				valor: this.sumaTotal, 
				itemsR: this.arrDataCopy,
				itemsG: arrData_aux
			};
			Swal.fire({
				title:"¿Estás segur@ de guardar?",
				text:"",
				icon: 'warning',
				showCancelButton:true,
				confirmButtonColor: '#3085d6',
				cancelButtonColor: '#d33',
				confirmButtonText:"Sí, guardar",
				cancelButtonText:"No, cancelar"
			}).then(async function(result) {
				if(result.isConfirmed) { 
					app.isLoading = true;
					const formData = new FormData();
					formData.append("action", "save");
					formData.append("data", JSON.stringify(payload));
					const response = await fetch(base_url+"/Presupuesto/Procesos/Cdp/CdpNomina/CdpNomina/save",{method:"POST",body:formData});
					const objData = await response.json();
					app.isLoading = false;
					if (objData.status) {
						Swal.fire("Guardado",objData.msg,"success");
						if(objData.id){
							setTimeout(function(){
								window.location.href =base_url+"/ccp-cdpVisualizar.php?is="+objData.id+"&vig="+app.vigencia;
							},1500);
						}
					}
					else {
						Swal.fire("Error!",objData.msg,"warning");
					}
				}
			});
		},

		formatInputNumber(conFormato, sinFormato) {
			this[conFormato] = this.formatNumber(this[conFormato]);
			this[sinFormato] = this[conFormato].replace(/[^0-9.]/g, "");
		},

		formatNumber(number) {
			if (!number) return ""; // Si no hay entrada, retorna vacío
	
			// Elimina caracteres no válidos (excepto números y el punto decimal)
			number = number.replace(/[^0-9.]/g, "");
	
			// Divide la parte entera y decimal
			const [integerPart, decimalPart] = number.split(".");
	
			// Formatear la parte entera con separador de miles
			const formattedInteger = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, ",");
	
			// Si hay parte decimal, la une; si no, devuelve solo la parte entera
			return decimalPart !== undefined
				? `${formattedInteger}.${decimalPart.slice(0, 2)}` // Limita a 2 decimales si es necesario
				: formattedInteger;
		},

		viewFormatNumber: function(valor){
			return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);  
		},

		seleccionarFormulario: function(){

		},

		formatonumero: function(valor){
			return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
		},
	},

	watch: {
		fecha(newFecha) {
			this.actualizarVigencia();
		},
	},
	
	computed:{

	}
})
