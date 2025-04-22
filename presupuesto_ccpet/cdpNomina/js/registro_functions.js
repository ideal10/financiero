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
			formData.append("action","get");
			this.isLoading = true;
			const response = await fetch(URL,{method:"POST",body:formData});
			const objData = await response.json();
			this.solicitudes = objData.solicitudes;
			this.tiposDeMovimiento = objData.tiposDeMovimiento;
			this.tipoMovimiento = this.tiposDeMovimiento[0].id;
			this.isLoading = false;
		},

		async getSearch() {
			const formData = new FormData();
			formData.append("action","getSearch");
			const response = await fetch(URL,{method:"POST",body:formData});
			const objData = await response.json();
		},

		async getVisualizar() {
			this.id = new URLSearchParams(window.location.search).get('id');
			const formData = new FormData();
			formData.append("action","visualizar");
			formData.append("id",this.id);
			const response = await fetch(URL,{method:"POST",body:formData});
			const objData = await response.json();
		},

		async getDataSolicitud(nomina) {
			const formData = new FormData();
			formData.append("action","dataSolicitud");
			formData.append("nomina",nomina);
			formData.append("vigencia",this.vigencia);
			this.isLoading = true;
			const response = await fetch(URL,{method:"POST",body:formData});
			const objData = await response.json();
			this.arrData = objData.dataSolicitud;
			this.agruparInformacion();
			this.sumaTotal = this.arrData.reduce((acc, obj) => acc + Number(obj.valor), 0);
			this.isLoading = false
		},

		async agruparInformacion() {
			let vid = 0;
			let groupedData = {};
			for (let curr of this.arrData) {
				let key = `${curr.seccionPresu}-${curr.centroCosto}-${curr.cuentaPresu}-${curr.proyecto}-${curr.programatico}-${curr.fuente}`;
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
						saldo: 0
					};
					this.valorFuentes[vid] = curr.fuente;
					vid++;
				}
				groupedData[key].valor += Number(curr.valor);
			}
			/*for (let key in groupedData) {
				let grupo = groupedData[key];
				grupo.saldo = await this.calcularSaldo(grupo.cuentaPresu, grupo.fuente, grupo.tipoGasto, grupo.seccionPresu, grupo.tipoPago);
			}*/
			this.arrDataCopy = Object.values(groupedData);
		},
		
		async calcularSaldo(cuenta, fuente, tipoGasto, seccionPresu, medioPago) {
			var formData = new FormData();
			var vig = document.getElementById('vigencia').value;
		
			// Agregamos los datos al FormData
			formData.append("rubro", cuenta);
			formData.append("fuente", fuente);
			formData.append("vigencia", vig);
			formData.append("tipo_gasto", tipoGasto);
			formData.append("seccion_presupuestal", seccionPresu);
			formData.append("medio_pago", medioPago);
			formData.append("vigencia_gasto", this.selectVigenciaGasto);
		
			this.loading = true;
		
			try {
				const response = await axios.post('vue/presupuesto_ccp/ccp-cdpbasico.php?action=saldoPorCuenta', formData);
				return response.data.saldoPorCuenta; // Retornamos el saldo
			} catch (error) {
				console.error("Error al calcular el saldo:", error);
				return 0; // En caso de error, retornamos 0
			} finally {
				this.loading = false;
			}
		},

		async optenerFuentes(tipoGasto, proyecto, programatico, cuentaPresu, fuente, seccionPresu, id = ''){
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
			formData.append("cuentaPresu",cuentaPresu);
			this.isLoading = true;
			const response = await fetch(URL,{method:"POST",body:formData});
			const objData = await response.json();
			this.dataFuente = objData.dataFuentes;
			this.isLoading = false;
			this.modalFuentes = true;
		},
		
		desplegarFuncionarios(vproyecto, vprogramatico, vcuentaPresu, vfuente, vseccionPresu, vcentroCosto, vnombreSeccionP, vnombreProyecto) {
			this.arrAuxDataFuncionarios = this.arrDataFuncionarios = this.arrData.reduce((acc, item) => {
				if (item.seccionPresu === vseccionPresu && item.centroCosto === vcentroCosto && item.proyecto === vproyecto && item.programatico === vprogramatico && item.cuentaPresu === vcuentaPresu && item.fuente === vfuente){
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

		selectItem(type="", item) {
			if (type=="vSolic") {
				this.objSolicitud.codigo = item.solicitud;
				this.objSolicitud.nomina = item.nomina;
				this.getDataSolicitud(item.nomina);
				this.modalSolicitud = false;
			} else if (type=="vFuente") { 
				this.arrData = this.arrData.map(arrItem => {
					if (arrItem.proyecto === this.objTemporal.proyecto && arrItem.programatico === this.objTemporal.programatico && arrItem.cuentaPresu === this.objTemporal.cuentaPresu && arrItem.fuente === this.objTemporal.fuente && arrItem.seccionPresu === this.objTemporal.seccionPresu) {
						if(this.objTemporal.id == ''){
							arrItem.fuente = item.codigo_fuente;
						}else{
							if(this.objTemporal.id == arrItem.id){
								arrItem.fuente = item.codigo_fuente;
								this.valorFuentesG[arrItem.id] = item.codigo_fuente;
							}
						}
					}
					return arrItem; 
				});
				this.agruparInformacion();
				this.ordenarArrDataCopy();
				this.objTemporal = {proyecto: "", programatico: "", cuentaPresu: "", fuente: "", seccionPresu: "", id: ""};
				this.modalFuentes = false;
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
			if (this.tipoDocumento == 1) {
				if (this.numeroContrato == "") {
					Swal.fire("Atención", "El número de contrato no puede quedar vació","warning");
					return false;
				}
			}

			//generales
			if (this.fecha == "" || this.codCdp == "" || this.objeto == "" || this.terceroDoc == "") {
				Swal.fire("Atención", "Todos los campos con (*) son obligatorios","warning");
				return false;
			}

			if (this.codPaa != 0) {
				if (this.duracion == "" && this.garantias == "") {
					Swal.fire("Atención", "La duración y las garantias son obligatorias llenarlas","warning");
					return false;
				}

				if (this.arrayItems.length == 0) {
					Swal.fire("Atención", "Debes agregar al menos un ITEM para poder guardar la información","warning");
					return false;
				}

				if (parseFloat(this.totalItems) != parseFloat(this.valor)) {
					Swal.fire("Atención", "El valor total de los items debe ser igual al valor del CDP","warning");
					return false;
				}
			}

			const formData = new FormData();
			formData.append("action","save");
			formData.append("fecha",this.fecha);
			formData.append("codCdp",this.codCdp);
			formData.append("numContrato",this.numeroContrato);
			formData.append("tercero",this.terceroDoc);
			formData.append("objeto",this.objeto);
			formData.append("plazo",this.duracion);
			formData.append("garantias",this.garantias);
			formData.append("valor",this.valor);
			formData.append("formaPago",this.formaPago);
			formData.append("cuentaBanco",this.numCuentaBanco);
			formData.append("items", JSON.stringify(this.arrayItems));
			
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
					const response = await fetch(URL,{method:"POST",body:formData});
					const objData = await response.json();

					if (objData.status) {
						Swal.fire("Guardado",objData.msg,"success");
						if(objData.id){
							setTimeout(function(){
								window.location.href="ccp-registroContratoEditar"+'?id='+objData.id;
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
