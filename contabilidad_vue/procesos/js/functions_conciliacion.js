/**
 * RETIRED: nothing calls this anymore. cont-conciliacionNuevo.php forwards to
 * contabilidad/procesos/conciliacion-bancaria
 * (app/Http/Controllers/Contabilidad/Procesos/ConciliacionBancariaController.php), whose logic
 * lives in Modules\Contabilidad\ConciliacionBancaria. Kept only as a record of the
 * legacy behavior; see docs/es/tesoreria/conciliacion-bancaria.md.
 */
const URL = 'contabilidad_vue/procesos/controllers/ConciliacionController.php';
const URLEXPORT = 'contabilidad_vue/procesos/controllers/ConciliacionExportController.php';
var app = new Vue({
	el: "#myapp",
	data() {
		return {
			isLoading: false,
			isModal: false,
			isModal2: false,
			isModal3: false,
			isCheckAll: false,
			isExport: 0,
			txtSearch: "",
			txtResultados: 0,
			txtFechaInicial: new Date(new Date().setDate(1)).toISOString().split("T")[0],
			txtFechaFinal: new Date(new Date().getFullYear(), new Date().getMonth() + 1, 0).toISOString().split("T")[0],
			objCuenta: { codigo: "", nombre: "" },
			arrCuentas: [],
			arrCuentasCopy: [],
			arrData: [],
			txtSaldoExtracto: 0,
			txtDiferencia: 0,
			txtSaldoInicial: 0,
			txtSaldoFinal: 0,
			txtDebitoConciliado: 0,
			txtDebitoNoConciliado: 0,
			txtCreditoConciliado: 0,
			txtCreditoNoConciliado: 0,
			txtTotalDebito: 0,
			txtTotalCredito: 0,
			txtSaldoExtractoCalculo: 0,
			txtSaldoExtractoArchivo: '',
			txtSaldoExtractoRuta: '',
			objNota: { numCuenta: "", tipoComprobante: "", numComprobante: "", fecha: "", nomComprobante: "", tipoNota: "" },
			notaNueva: { registro: '', valor: 0, fecha: '', tipoMovimiento: '' },
			arrNotas: [],
			pdfExtracto: '',
			arrExtractos: [],
			rutaExtracto:"",
			isCheckAll1: false,
			isCheckAll2: true,
			urlBase: window.location.origin,
		}
	},
	mounted() {
		const codigo = new URLSearchParams(window.location.search).get('id');
		this.getData();
		
	},
	methods: {
		getData: async function () {
			const formData = new FormData();
			formData.append("action", "get");
			const response = await fetch(URL, { method: "POST", body: formData });
			const objData = await response.json();
			this.arrCuentas = objData.cuentas;
			this.arrCuentasCopy = objData.cuentas;
			this.txtResultados = this.arrCuentasCopy.length;
			if (new URLSearchParams(window.location.search).get('cod')) {
				const codigo = new URLSearchParams(window.location.search).get('cod');
				this.txtFechaInicial = new URLSearchParams(window.location.search).get('fec');
				this.txtFechaFinal = new URLSearchParams(window.location.search).get('fec1');
				const data = [...this.arrCuentas.filter(e => e.codigo == codigo)];
				this.objCuenta = JSON.parse(JSON.stringify(data[0]));
				this.generate();
			}
			this.getExtracto();
		},
		search: function (type = "") {
			let search = "";
			if (type == "modal") search = this.txtSearch.toLowerCase();
			if (type == "cod_cuenta") search = this.objCuenta.codigo;

			if (type == "modal") {
				this.arrCuentasCopy = [...this.arrCuentas.filter(e => e.codigo.toLowerCase().includes(search) || e.nombre.toLowerCase().includes(search))];
				this.txtResultados = this.arrCuentasCopy.length;
			} else if (type == "cod_cuenta") {
				const data = [...this.arrCuentas.filter(e => e.codigo == search)];
				this.objCuenta = data.length > 0 ? JSON.parse(JSON.stringify(data[0])) : { codigo: "", nombre: "" };
				if(this.objCuenta.nombre != ''){
					this.cargarPagina();
				}
			}
		},
		save: async function () {
			if (this.objCuenta.codigo == "") {
				Swal.fire("Atención!", "debe seleccionar la cuenta a conciliar.", "warning");
				return false;
			}
			Swal.fire({
				title: "¿Estás segur@ de guardar?",
				text: "",
				icon: 'warning',
				showCancelButton: true,
				confirmButtonColor: '#3085d6',
				cancelButtonColor: '#d33',
				confirmButtonText: "Sí, guardar",
				cancelButtonText: "No, cancelar"
			}).then(async function (result) {
				if (result.isConfirmed) {
					app.isLoading = true;
					try {
						const response = await axios.post(URL, {
							action: "save",
							fecha_inicial: app.txtFechaInicial,
							fecha_final: app.txtFechaFinal,
							extracto_calculado: app.txtSaldoExtractoCalculo,
							extracto_banco: app.txtSaldoExtracto,
							diferencia: parseFloat(app.txtDiferencia).toFixed(2),
							cuenta: app.objCuenta.codigo,
							data: app.arrData
						});
						const objData = response.data;
						app.isLoading = false;
						if (objData.status) {
							let arrFecha = app.txtFechaFinal.split("-");
							const arrData = [...app.arrData];
							arrData.forEach(function (e) {
								if (e.is_checked) {
									e.periodo_format = arrFecha[2] + "/" + arrFecha[1] + "/" + arrFecha[0];
								} else {
									e.periodo_format = "";
								}
							});
							app.arrData = arrData;
							Swal.fire("Guardado", objData.msg, "success");
							await app.getData();
						} else {
							Swal.fire("Error", objData.msg, "error");
						}
					} catch (error) {
						app.isLoading = false;
						Swal.fire("Error", "Error al guardar los datos", "error");
						console.error(error);
					}
				}
			});
		},
		exportData: async function (type = 1) {
			if (this.objCuenta.codigo == "") {
				Swal.fire("Atención!", "debe seleccionar la cuenta a conciliar.", "warning");
				return false;
			}
			let tipoDato = 0;
			if(type == 3){
				tipoDato = 1; 
			}
			
			const payload = {
				action: type == 1 ? "pdf" : "excel",
				fecha_inicial: this.txtFechaInicial,
				fecha_final: this.txtFechaFinal,
				data: this.arrData,
				extracto_calculado: this.txtSaldoExtractoCalculo,
				extracto_banco: this.txtSaldoExtracto,
				diferencia: parseFloat(this.txtDiferencia).toFixed(2),
				cuenta: this.objCuenta.codigo,
				nombre: this.objCuenta.nombre,
				saldo_inicial: this.txtSaldoInicial,
				saldo_final: this.txtSaldoFinal,
				credito_conciliado: this.txtCreditoConciliado,
				credito_noconciliado: this.txtCreditoNoConciliado,
				debito_conciliado: this.txtDebitoConciliado,
				debito_noconciliado: this.txtDebitoNoConciliado,
				type: app.isExport,
				tipo_dato: tipoDato
			};
			this.isLoading = true;
			try {
				const response = await axios.post(URLEXPORT, JSON.stringify(payload), { responseType: 'blob', headers: { 'Content-Type': 'application/json' } });
				const blob = response.data;
				if (blob && blob.type === 'application/json') {
					const text = await blob.text();
					const obj = JSON.parse(text);
					Swal.fire("Error", obj.msg || "Error al exportar", "error");
				} else {
					const fileType = type == 1 ? 'application/pdf' : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
					const blobUrl = window.URL.createObjectURL(new Blob([blob], { type: fileType }));
					if (type == 1) {
						// PDF: prefer opening in a new tab
						const newWin = window.open(blobUrl, '_blank');
						if (!newWin) {
							const a = document.createElement('a');
							a.href = blobUrl;
							a.download = 'conciliacion_bancaria.pdf';
							document.body.appendChild(a);
							a.click();
							document.body.removeChild(a);
						}
					} else {
						// Excel: force download with specific filename to avoid GUID names
						const a = document.createElement('a');
						a.href = blobUrl;
						a.download = 'conciliacion_bancaria.xlsx';
						document.body.appendChild(a);
						a.click();
						document.body.removeChild(a);
					}
					setTimeout(() => window.URL.revokeObjectURL(blobUrl), 10000);
				}
			} catch (error) {
				console.error(error);
				Swal.fire("Error", "Error al exportar los datos", "error");
			} finally {
				this.isLoading = false;
			}
		},
		generate: async function () {
			if (this.objCuenta.codigo == "") {
				Swal.fire("Atención", "Debe seleccionar la cuenta que quiere conciliar.", "warning");
				return false;
			}
			const formData = new FormData();
			formData.append("action", "gen");
			formData.append("fecha_inicial", this.txtFechaInicial);
			formData.append("fecha_final", this.txtFechaFinal);
			formData.append("cuenta", this.objCuenta.codigo);
			this.isLoading = true;
			const response = await fetch(URL, { method: "POST", body: formData });
			const objData = await response.json();
			this.isLoading = false;
			if (objData.status) {
				this.txtDiferencia = parseFloat(objData.data.diferencia).toFixed(2);
				this.txtSaldoExtracto = objData.data.saldo_extracto;
				this.txtSaldoInicial = objData.data.saldo_inicial;
				this.txtSaldoFinal = objData.data.saldo_final;
				this.txtCreditoConciliado = objData.data.credito_conciliado;
				this.txtCreditoNoConciliado = objData.data.credito_noconciliado;
				this.txtDebitoConciliado = objData.data.debito_conciliado;
				this.txtDebitoNoConciliado = objData.data.debito_noconciliado;
				this.txtTotalDebito = objData.data.total_debito;
				this.txtTotalCredito = objData.data.total_credito;
				this.txtSaldoExtractoCalculo = objData.data.saldo_extracto_calculado;
				this.arrData = objData.data.data;
				this.arrData.forEach(function (e) {
					e.concepto = e.concepto != "" ? e.concepto.toLowerCase() : e.concepto;
					e.nombre_comp = e.nombre_comp != "" ? e.nombre_comp.toLowerCase() : e.nombre_comp;
					e.nombre_tercero = e.nombre_tercero != "" ? e.nombre_tercero.toLowerCase() : e.nombre_tercero;
				});
				const flag = this.arrData.every((e) => e.is_checked && e.is_show);
				this.isCheckAll = flag;
			} else {
				Swal.fire("Error", objData.msg, "error");
			}
		},
		redirect: function () {
			if (this.objCuenta.codigo == "") {
				Swal.fire("Atención", "Debe seleccionar la cuenta que quiere conciliar.", "warning");
				return false;
			}
			const arrFechaInicial = this.txtFechaInicial.split("-");
			const arrFechaFinal = this.txtFechaFinal.split("-");
			const fechaInicial = arrFechaInicial[2] + "/" + arrFechaInicial[1] + "/" + arrFechaInicial[0];
			const fechaFinal = arrFechaFinal[2] + "/" + arrFechaFinal[1] + "/" + arrFechaFinal[0];
			window.open("contabilidad/reportes/auxiliar-cuenta?cod=" + this.objCuenta.codigo + "&fec=" + fechaInicial + "&fec1=" + fechaFinal);
		},
		changeStatus: function (index) {
			const data = this.arrData[index];
			data.is_checked = !data.is_checked;
			data.debito = parseFloat(data.debito);
			data.credito = parseFloat(data.credito);
			if (data.is_checked) {
				this.txtCreditoNoConciliado -= data.credito;
				this.txtCreditoConciliado += data.credito;
				this.txtDebitoNoConciliado -= data.debito;
				this.txtDebitoConciliado += data.debito;
				if (data.debito > 0) {
					this.txtDiferencia -= data.debito;
				} else {
					this.txtDiferencia += data.credito;
				}
			} else {
				this.txtCreditoNoConciliado += data.credito;
				this.txtCreditoConciliado -= data.credito;
				this.txtDebitoNoConciliado += data.debito;
				this.txtDebitoConciliado -= data.debito;
				if (data.debito > 0) {
					this.txtDiferencia += data.debito;
				} else {
					this.txtDiferencia -= data.credito;
				}
			}
			this.txtSaldoExtractoCalculo = this.txtSaldoFinal + this.txtCreditoNoConciliado - this.txtDebitoNoConciliado;
			this.arrData[index] = data;
			const flag = this.arrData.every((e) => e.is_checked && e.is_show);
			this.isCheckAll = flag;
			this.changeDiferencia();
		},
		changeAll: function (tab) {
			
			this.txtCreditoNoConciliado = 0;
			this.txtCreditoConciliado = 0;
			this.txtDebitoNoConciliado = 0;
			this.txtDebitoConciliado = 0;
			this.txtDiferencia = 0;

			let checkAllValue = false;
			if (tab === 1) {
				checkAllValue = this.isCheckAll1;
			} else if (tab === 2) {
				checkAllValue = this.isCheckAll2;
			}

			this.arrData.forEach(e => {
				if ((tab === 1 && e.is_checkedAux === 0) || (tab === 2 && e.is_checkedAux === 1)) {
					e.is_checked = checkAllValue;
					e.debito = parseFloat(e.debito);
					e.credito = parseFloat(e.credito);
					
					if (e.is_checked) {
						this.txtCreditoConciliado += e.credito;
						this.txtDebitoConciliado += e.debito;
					} else {
						this.txtCreditoNoConciliado += e.credito;
						this.txtDebitoNoConciliado += e.debito;
					}
				} else {
					e.debito = parseFloat(e.debito);
					e.credito = parseFloat(e.credito);
					if (e.is_checked) {
						this.txtCreditoConciliado += e.credito;
						this.txtDebitoConciliado += e.debito;
					} else {
						this.txtCreditoNoConciliado += e.credito;
						this.txtDebitoNoConciliado += e.debito;
					}
				}
				/* e.is_checked = this.isCheckAll;
				e.debito = parseFloat(e.debito);
				e.credito = parseFloat(e.credito);
				if (e.is_checked) {
					this.txtCreditoConciliado += e.credito;
					this.txtDebitoConciliado += e.debito;
				} else {
					this.txtCreditoNoConciliado += e.credito;
					this.txtDebitoNoConciliado += e.debito;
				} */
			});
			this.txtSaldoExtractoCalculo = this.txtSaldoFinal + this.txtCreditoNoConciliado - this.txtDebitoNoConciliado;
			this.changeDiferencia();
		},
		changeDiferencia: function () {
            //redondear a dos decimales
			this.txtDiferencia = parseFloat((this.txtSaldoExtracto - this.txtSaldoExtractoCalculo).toFixed(2));
		},
		selectItem: function ({ ...item }) {
			this.objCuenta = item;
			this.isModal = false;
			this.cargarPagina();
		},
		formatNum: function (valor) {
			return new Intl.NumberFormat("en-US", { style: "currency", currency: "USD" }).format(valor);
		},
		abrirRegistro: async function (tipoNota, tipoComp = '', fecha = '', nomComp = '', numComp = '') {
			let cuenta = this.objNota.numCuenta = this.objCuenta.codigo;
			this.objNota.tipoComprobante = tipoComp;
			this.objNota.numComprobante = numComp;
			this.objNota.fecha = fecha;
			this.objNota.nomComprobante = nomComp;
			this.objNota.tipoNota = tipoNota;
			if (tipoNota == 'G') {
				this.notaNueva.fecha = fecha;
			} else {
				const [dia, mes, anio] = fecha.split('/');
				this.notaNueva.fecha = `${anio}-${mes}-${dia}`;
			}
			const formData = new FormData();
			formData.append("action", "cargaNota");
			formData.append("numCuenta", cuenta);
			formData.append("tipoComp", tipoComp);
			formData.append("numComp", numComp);
			formData.append("fecha", fecha);
			formData.append("tipoNota", tipoNota);
			this.isLoading = true;
			const response = await fetch(URL, { method: "POST", body: formData });
			const objData = await response.json();
			this.isLoading = false;
			if (objData.status) {
				this.arrNotas = objData.notas;
				this.isModal2 = true;
			} else {
				Swal.fire("Error", objData.msg, "error");
			}
		},
		guardarNotas: async function () {
			Swal.fire({
				title: "¿Estás segur@ de guardar la nota?",
				text: "",
				icon: 'warning',
				showCancelButton: true,
				confirmButtonColor: '#3085d6',
				cancelButtonColor: '#d33',
				confirmButtonText: "Sí, guardar",
				cancelButtonText: "No, cancelar"
			}).then(async function (result) {
				if (result.isConfirmed) {
					const formData = new FormData();
					formData.append("action", "guardarNota");
					formData.append("numCuenta", app.objNota.numCuenta);
					formData.append("tipoComp", app.objNota.tipoComprobante);
					formData.append("numComp", app.objNota.numComprobante);
					formData.append("fecha", app.objNota.fecha);
					formData.append("nomComp", app.objNota.nomComprobante);
					formData.append("tipoNota", app.objNota.tipoNota);

					formData.append("tipomovimiento", app.notaNueva.tipoMovimiento);
					formData.append("registro", app.notaNueva.registro);
					formData.append("valor", app.notaNueva.valor);
					formData.append("fechaaux", app.notaNueva.fecha);

					app.isLoading = true;
					const response = await fetch(URL, { method: "POST", body: formData });
					const objData = await response.json();
					app.isLoading = false;
					if (objData.status) {
						Swal.fire("Guardado", objData.msg, "success");
						app.limpiarNotas();
						app.abrirRegistro(app.objNota.tipoNota, app.objNota.tipoComprobante, app.objNota.fecha, app.objNota.nomComprobante, app.objNota.numComprobante);
					} else {
						Swal.fire("Error", objData.msg, "error");
					}
				}
			});
		},
		eliminarNotas: async function (numID) {
			Swal.fire({
				title: "¿Estás segur@ de eliminar la nota?",
				text: "",
				icon: 'warning',
				showCancelButton: true,
				confirmButtonColor: '#3085d6',
				cancelButtonColor: '#d33',
				confirmButtonText: "Sí, Eliminar",
				cancelButtonText: "No, cancelar"
			}).then(async function (result) {
				if (result.isConfirmed) {
					const formData = new FormData();
					formData.append("action", "eliminarNota");
					formData.append("numID", numID);
					app.isLoading = true;
					const response = await fetch(URL, { method: "POST", body: formData });
					const objData = await response.json();
					app.isLoading = false;
					if (objData.status) {
						Swal.fire("Eliminado", objData.msg, "success");
						app.limpiarNotas();
						app.abrirRegistro(app.objNota.tipoNota, app.objNota.tipoComprobante, app.objNota.fecha, app.objNota.nomComprobante, app.objNota.numComprobante);
					} else {
						Swal.fire("Error", objData.msg, "error");
					}
				}
			});
		},
		cerrarNotas: function () {
			app.objNota.numCuenta = '';
			app.objNota.tipoComprobante = '';
			app.objNota.numComprobante = '';
			app.objNota.fecha = '';
			app.objNota.nomComprobante = '';
			app.objNota.tipoNota = '';
			app.limpiarNotas();
			this.isModal2 = false;
		},
		limpiarNotas: function () {
			app.notaNueva.tipoMovimiento = '';
			app.notaNueva.registro = '';
			app.notaNueva.valor = 0;
			if (app.objNota.tipoNota == 'G') {
				this.notaNueva.fecha = app.objNota.fecha;
			} else {
				const [dia, mes, anio] = app.objNota.fecha.split('/');
				this.notaNueva.fecha = `${anio}-${mes}-${dia}`;
			}
		},
		getExtracto: async function (){
			const formData = new FormData();
			formData.append("action", "getExtracto");
			formData.append("fecha_inicial", this.txtFechaInicial);
			formData.append("fecha_final", this.txtFechaFinal);
			formData.append("cuenta", this.objCuenta.codigo);
			this.isLoading = true;
			const response = await fetch(URL, { method: "POST", body: formData });
			const objData = await response.json();
			this.isLoading = false;
			this.txtSaldoExtractoArchivo = objData.extractos.archivo || '';
			this.txtSaldoExtractoRuta = objData.ruta || ''; 
			this.arrExtractos = objData.arrExtractos;
		},
		descargarExtracto(ruta='') {
			if(ruta == ''){
				if (this.txtSaldoExtractoRuta) {
					window.open(this.txtSaldoExtractoRuta, '_blank');
				} else {
					Swal.fire("Error", "No hay archivo para descargar", "error");
				}
			} else {
				window.open(ruta, '_blank');
			}
		},
		abrirExtracto: async function () {
			this.isModal3 = true;

			
		},
		cerrarExtracto: function () {
			this.pdfExtracto = '';
			this.isModal3 = false;
			if(this.$refs.fileInput) {
				this.$refs.fileInput.value = '';
			}
		},
		uploadFile:function(element,type){
            if(type=="pdfExtracto"){
				this.pdfExtracto = element.event.target.files[0];
			}
        },
		eliminarExtracto: async function (numID) {
			Swal.fire({
				title: "¿Estás segur@ de eliminar el extracto?",
				text: "",
				icon: 'warning',
				showCancelButton: true,
				confirmButtonColor: '#3085d6',
				cancelButtonColor: '#d33',
				confirmButtonText: "Sí, Eliminar",
				cancelButtonText: "No, cancelar"
			}).then(async function (result) {
				if (result.isConfirmed) {
					const formData = new FormData();
					formData.append("action", "eliminarEstracto");
					formData.append("numID", numID);
					app.isLoading = true;
					const response = await fetch(URL, { method: "POST", body: formData });
					const objData = await response.json();
					app.isLoading = false;
					if (objData.status) {
						Swal.fire("Eliminado", objData.msg, "success");
						await app.getExtracto(); 
						
					} else {
						Swal.fire("Error", objData.msg, "error");
					}
				}
			});
		},
		guardarExtracto: function (){
			if(this.pdfExtracto != ''){
				if(this.pdfExtracto != '0'){
					app.saveExtracto();
				}else{
					Swal.fire({
						title: "¿Estás segur@ de guardar con saldo 0?",
						text: "",
						icon: 'warning',
						showCancelButton: true,
						confirmButtonColor: '#3085d6',
						cancelButtonColor: '#d33',
						confirmButtonText: "Sí, guardar",
						cancelButtonText: "No, cancelar"
					}).then(async function (result) {
						if (result.isConfirmed) {
							app.isLoading = true;
							try {
								app.saveExtracto();
								
							} catch (error) {
								app.isLoading = false;
								Swal.fire("Error", "No se guardo el Extracto", "error");
								console.error(error);
							}
						}
					});
				}
			} else {
				Swal.fire("Error", "Error seleccionar un archivo primero", "error");
			}
		},
		saveExtracto: async function (){
			this.isLoading = true;
			let formData = new FormData();
			formData.append("action","saveExtracto");
			formData.append("fecha_inicial", this.txtFechaInicial);
			formData.append("fecha_final", this.txtFechaFinal);
			formData.append("cuenta", this.objCuenta.codigo);
			formData.append("valorSaldo",this.txtSaldoExtracto);
			formData.append("pdf_extracto",this.pdfExtracto);
			formData.append("SaldoCalculado",this.txtSaldoExtractoCalculo);
			formData.append("SaldoDiferencia",this.txtDiferencia);
			const response = await fetch(URL,{method:"POST",body:formData});
			const objData = await response.json();
			if(objData.status){
				Swal.fire("Guardado",objData.msg,"success");
				app.isLoading = false;
				await this.getExtracto(); 
			}else{
				Swal.fire("Error",objData.msg,"error");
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
		cargarPagina:function(){
			if(this.urlBase == "http://localhost"){
				this.urlBase = this.urlBase + "/financiero";
			}
			const strDireccion = this.urlBase + '/contabilidad/procesos/conciliacion-bancaria?cod=' + this.objCuenta.codigo + '&fec=' + this.txtFechaInicial + '&fec1=' + this.txtFechaFinal;
			window.location.href=strDireccion;
		},
	},
	computed: {
		fechaInicialFormateada() {
			if (!this.txtFechaInicial) return '';
			const partes = this.txtFechaInicial.split('-');
			return `${partes[2]}/${partes[1]}/${partes[0]}`;
		},
		fechaFinalFormateada() {
			if (!this.txtFechaFinal) return '';
			const partes = this.txtFechaFinal.split('-');
			return `${partes[2]}/${partes[1]}/${partes[0]}`;
		}
	}
})
