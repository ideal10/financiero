var app = new Vue({
	el:"#myapp",
	data() {
		return {
			isLoading:false,
			intPageVal: "",
			isModalCuentasBancarias:false,
			txtConsecutivo:0,

			//Paginación
            intPagina:1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            intTotalResultados:0,
            selectPorPagina:25,
            arrData:[],

			//Filtros
			txtFecha:new Date().toISOString().split("T")[0],
			strBuscar:"",
			objRetenedor:{codigo:"",nombre:""},
			objRetenido:{codigo:"",nombre:""},
			objBanco:{cuenta_banco:"",nombre:""},

			isModalTercero:false,
			txtSearchTercero:"",
			txtResultadosTercero:0,
			arrTercerosCopy:[],
			arrTerceros:[],
			txtValor:"",
			txtValorDet:"",
			txtValorRetencion:0,
			txtValorDetalle:0,
			tipoPeriodo: '',
            periodoSeleccionado: '',
			selectBusqueda:0,

			meses: [
                { value: '01', text: 'Enero' },
                { value: '02', text: 'Febrero' },
                { value: '03', text: 'Marzo' },
                { value: '04', text: 'Abril' },
                { value: '05', text: 'Mayo' },
                { value: '06', text: 'Junio' },
                { value: '07', text: 'Julio' },
                { value: '08', text: 'Agosto' },
                { value: '09', text: 'Septiembre' },
                { value: '10', text: 'Octubre' },
                { value: '11', text: 'Noviembre' },
                { value: '12', text: 'Diciembre' }
            ],

			bimestres: [
                { value: '01-02', text: 'Enero - Febrero' },
                { value: '03-04', text: 'Marzo - Abril' },
                { value: '05-06', text: 'Mayo - Junio' },
                { value: '07-08', text: 'Julio - Agosto' },
                { value: '09-10', text: 'Septiembre - Octubre' },
                { value: '11-12', text: 'Noviembre - Diciembre' }
            ],

			txtConcepto:'',
			arrayDetalles: [],

			//isModal:false,

		   /* txtNombre:"",
			arrSearchCopy:[],
			txtSearch:"",
			txtResultados:0,
			
			arrConsecutivos:[],
		   
			
			arrVariablesPago:[],
			arrVariablesRet:[],
			arrVariablesSsf:[],
			arrErrores:[],
			arrCuotas:[],
			txtEstado:"",
			
			txtCuotas:1,
			
			txtDescripcion: "",
			txtNombreRetencion:"",
			searchFechaInicial:new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
			searchFechaFinal:new Date().toISOString().split("T")[0],
			searchDocumento:"",
			searchContrato:"",
			searchDescripcion:"",
			selectModoPago:"CSF",
			selectRetencion:"",
			selectSsf:"",
			inputFile:"", */
		}
	},
	mounted() {
		const intPageVal = this.$refs.pageType.value;
		if(intPageVal == 2){
			this.getEdit();
		}else if(intPageVal == 3){
			this.getSearch(1,"buscar");
		}else{
			this.getData();
		}
	},
	computed:{
		valorRetencion:function() {
			return this.formatMoney(this.txtValor)
		},
		valorDetalle:function() {
			return this.formatMoney(this.txtValorDet)
		},
		obtenerTextoPeriodo() {
            return (valor) => {
                if (this.tipoPeriodo === 'mensual') {
                    const mes = this.meses.find(m => m.value === valor);
                    return mes ? mes.text : '';
                } else if (this.tipoPeriodo === 'bimensual') {
                    const bimestre = this.bimestres.find(b => b.value === valor);
                    return bimestre ? bimestre.text : '';
                }
                return '';
            }
        },
	},
	methods: {
		cambiarTipoPeriodo() {
            this.periodoSeleccionado = '';
        },

		formatMoney:function(valor){
			valor = new String(valor);
			// Separar la parte entera y decimal
			const [integerPart, decimalPart] = valor.split(",");

			// Formatear la parte entera
			const formattedInteger = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, ".");
			return decimalPart !== undefined
			? `$${formattedInteger},${decimalPart}`
			: `$${formattedInteger}`;
		},
		getData:async function(){
			const formData = new FormData();
			formData.append("action","get");
			const response = await fetch(base_url+"/Tesoreria/Ica/Retenciones/getData",{method:"POST",body:formData});
			const objData = await response.json();
			//this.arrVariablesPago = objData.variables_pago;
			//this.arrVariablesRet = objData.variables_ret;
			//this.arrVariablesSsf = objData.variables_ssf;
			this.arrTerceros = objData.terceros;
			this.arrTercerosCopy = objData.terceros;
			this.txtResultadosTercero = this.arrTercerosCopy.length;
		},
		updateRet:function(index){
			const data = this.arrCuotas[index-1];
			const arrRet = data.metodo_pago == "CSF" ? this.arrVariablesRet.filter(e=>data.variable_retencion==e.codigo) : this.arrVariablesSsf.filter(e=>data.variable_retencion==e.codigo);
			if(arrRet.length > 0){
				this.arrCuotas[index-1].nombre_retencion = arrRet[0].nombre;
			}
		},
		search:function(type=""){
			let search = "";
			
			if(type=="cod_terceroR")search = this.objRetenedor.codigo;
			if(type=="cod_terceroP")search = this.objRetenido.codigo;

			if(type=="cod_terceroR"){
				const data = [...this.arrTerceros.filter(e=>e.codigo == search)];
				this.objRetenedor = data.length > 0 ? JSON.parse(JSON.stringify(data[0])) : {codigo:"",nombre:""};
			}else if(type=="cod_terceroP"){
				const data = [...this.arrTerceros.filter(e=>e.codigo == search)];
				this.objRetenido = data.length > 0 ? JSON.parse(JSON.stringify(data[0])) : {codigo:"",nombre:""};
			}
		},
		getEdit:async function(){
			const codigo = this.$refs.intConsecutivo.value;
			let formData = new FormData();
			formData.append("action","edit");
			formData.append("codigo",codigo);
			const response = await fetch(base_url+"/GestionHumana/Procesos/Nomina/Descuentos/Descuentos/getEdit",{method:"POST",body:formData});
			const objData = await response.json();
			if(objData.status){
				this.arrCuotas = [];
				this.arrVariablesPago = objData.variables_pago;
				this.arrVariablesRet = objData.variables_ret;
				this.arrVariablesSsf = objData.variables_ssf;
				this.arrTerceros = objData.contratos;
				this.arrTercerosCopy = objData.contratos;
				this.txtResultadosContrato = this.arrTercerosCopy.length;
				this.txtFecha = objData.data.fecha;
				this.txtCuotas = objData.data.ncuotas;
				this.txtEstado = objData.data.estado;
				this.txtValor = objData.data.deuda;
				this.txtConsecutivo = objData.data.id;
				this.txtDescripcion = objData.data.descripcion;
				this.selectModoPago = objData.data.modo_pago;
				this.arrConsecutivos = objData.consecutivos;
				this.objRetenedor = [...this.arrTerceros.filter(function(e){return e.codigo == objData.data.idfuncionario })][0];
				if(this.selectModoPago == "CSF"){
					this.selectRetencion = objData.data.id_retencion;
				}else{
					this.selectSsf = objData.data.id_retencion;
				}
				const detalle = objData.data.detalle;
				for (let i = 0; i < this.txtCuotas; i++) {
					this.arrCuotas.push(
						{
							cuota:detalle[i].cuota,
							valor:detalle[i].valor,
							valor_formateado:app.formatMoney(detalle[i].valor),
							mes:detalle[i].mes,
							tipo_pago:detalle[i].tipo_pago,
							estado:detalle[i].estado,
							id_descuento:detalle[i].id_descuento,
							id_nomina:detalle[i].id_nomina,
							id_egreso:detalle[i].id_egreso,
							cuenta_ptto:detalle[i].cuenta_ptto,
						}
					);
				}
			}else{
				window.location.href=base_url+'/gestion-humana/procesos/nomina/descuentos/ver/'+objData.consecutivo;
			}
		},
		getSearch:async function(intPagina=1,tipoBusqueda="buscar",inputBusqueda = ""){
			let strBuscar = inputBusqueda != "" ? inputBusqueda : this.strBuscar;
			this.intPagina = intPagina;
			const formData = new FormData();
			formData.append("action","search");
			formData.append("fecha_inicial",this.searchFechaInicial);
			formData.append("fecha_final",this.searchFechaFinal);
			formData.append("documento",this.searchDocumento);
			formData.append("contrato",this.searchContrato);
			formData.append("descripcion",this.searchDescripcion);
			formData.append("paginas",this.selectPorPagina);
			formData.append("pagina",this.intPagina);
			formData.append("buscar",strBuscar);
			formData.append("tipo",tipoBusqueda);
			this.isLoading = true;
			const response = await fetch(base_url+"/Tesoreria/Ica/Retenciones/getSearch",{method:"POST",body:formData});
			const objData = await response.json();
			this.isLoading = false;
			this.arrData = objData.data;
			this.intInicioPagina  = objData.start_page;
			this.intTotalBotones = objData.limit_page;
			this.intTotalPaginas = objData.total_pages;
			if(tipoBusqueda == "bancos" && inputBusqueda != ""){
                this.objBanco = this.arrData.length > 0 ? this.arrData[0] : {cuenta_banco:"",nombre:""};
			}
			this.getBotones();
		},
		getBotones:function(){
			this.arrBotones = [];
			for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
				this.arrBotones.push(i);
			}
		},
		save:async function(){
			if(this.objRetenedor.codigo=="" || this.txtValor <=0 || this.txtCuotas <= 0 || this.txtValor =="" || this.txtCuotas == ""){
				Swal.fire("Atención!","Los campos con (*) son obligatorios.","warning");
				return false;
			}
			if(app.arrCuotas.length == 0){
				Swal.fire("Error","Debe generar las cuotas del acuerdo","error");
				return false;
			}
			if(app.arrCuotas[app.arrCuotas.length-1] <=0){
				Swal.fire("Error","Las cuotas no pueden ser menores o iguales a cero","error");
				return false;
			}
			if(this.selectModoPago == "CSF" && this.selectRetencion =="" || this.selectModoPago == "SSF" && this.selectSsf ==""){
				Swal.fire("Atención!","Debe seleccionar la variable de retención.","warning");
				return false;
			}
			Swal.fire({
				title:"¿Estás segur@ de guardar?",
				text:"",
				icon: 'warning',
				showCancelButton:true,
				confirmButtonColor: '#3085d6',
				cancelButtonColor: '#d33',
				confirmButtonText:"Sí, guardar",
				cancelButtonText:"No, cancelar"
			}).then(async function(result){
				if(result.isConfirmed){
					const formData = new FormData();
					formData.append("action","save");
					formData.append("codigo",app.objRetenedor.codigo);
					formData.append("consecutivo",app.txtConsecutivo);
					formData.append("valor",app.txtValor);
					formData.append("cuotas",app.txtCuotas);
					formData.append("fecha",app.txtFecha);
					formData.append("descripcion",app.txtDescripcion);
					formData.append("tercero",app.objRetenedor.tercero);
					formData.append("data",JSON.stringify(app.arrCuotas));
					formData.append("modo_pago",app.selectModoPago);
					formData.append("variable_retencion",app.selectModoPago =="CSF" ? app.selectRetencion : app.selectSsf);
					const response = await fetch(base_url+"/GestionHumana/Procesos/Nomina/Descuentos/Descuentos/save",{method:"POST",body:formData});
					const objData = await response.json();
					if(objData.status){
						Swal.fire("Guardado",objData.msg,"success");
						if(objData.id && app.txtConsecutivo == 0){
							setTimeout(function(){
								window.location.href=base_url+'/gestion-humana/procesos/nomina/descuentos/ver/'+objData.id;
							},1500);
						}else{
							app.getEdit();
						}
					}else{
						Swal.fire("Error",objData.msg,"error");
					}
				}
			});
		},
		changeStatus:function(item){
			Swal.fire({
				title:"¿Estás segur@ de cambiar el estado?",
				text:"",
				icon: 'warning',
				showCancelButton:true,
				confirmButtonColor: '#3085d6',
				cancelButtonColor: '#d33',
				confirmButtonText:"Sí",
				cancelButtonText:"No, cancelar"
			}).then(async function(result){
				if(result.isConfirmed){
					const formData = new FormData();
					formData.append("action","change");
					formData.append("id",item.id);
					formData.append("contrato",item.idfuncionario);
					formData.append("retencion",item.id_retencion);
					formData.append("estado",item.estado =='S' ? 'N' : 'S');
					const response = await fetch(base_url+"/GestionHumana/Procesos/Nomina/Descuentos/Descuentos/changeData",{method:"POST",body:formData});
					const objData = await response.json();
					if(objData.status){
						Swal.fire("Estado actualizado","","success");
						app.getSearch(app.intPagina);
					}else{
						Swal.fire("Error",objData.msg,"error");
					}
				}else{
					app.getSearch(app.intPagina);
				}
			});

		},
		nextItem:function(type){
			let id = this.txtConsecutivo;
			let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
			if(type=="next" && app.arrConsecutivos[++index]){
				id = this.arrConsecutivos[index++].id;
			}else if(type=="prev" && app.arrConsecutivos[--index]){
				id = this.arrConsecutivos[index--].id;
			}
		   window.location.href=base_url+'/gestion-humana/procesos/nomina/descuentos/ver/'+id;
		},
		setValue:function(event,type){
			const input = event.target.value;
			const numericValue = input.replace(/[^0-9,]/g, "");
			const parts = numericValue.split(",");
			const targetProperty = type == 1 ? 'txtValor' : 'txtValorDet';
			const valueToAssign = parts.length > 2 ? parts[0] + "," + parts[1] : numericValue;
			this[targetProperty] = valueToAssign;
		},
		formatNum: function(valor){
			return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
		},
		selectItem:function ({...data},type=""){
			if(type=="bancos"){
                this.objBanco = data;
                this.isModalCuentasBancarias = false;
            }else{
				if(this.selectBusqueda == 1){
					this.objRetenedor = data;
				}else{
					this.objRetenido = data;
				}
				this.isModalTercero = false;
			}
		},
		getFile:function(element){
			this.inputFile = element.event.target.files;
		},
		upload:async function(){
			let inputFile = this.inputFile;
			if(inputFile.length == 0){
				Swal.fire("Error","Debe subir el archivo.","error");
				return false;
			}
			let file = inputFile[0];
			let arrNombre = file.name.split(".");
			let extension = arrNombre[arrNombre.length-1];
			if(extension != "xlsx"){
				Swal.fire("Error","El tipo de archivo es incorrecto.","error");
				return false;
			}
			let formData = new FormData();
			formData.append("file",file);
			Swal.fire({
				title:"¿Estás segur@ de cargar?",
				text:"",
				icon: 'warning',
				showCancelButton:true,
				confirmButtonColor: '#3085d6',
				cancelButtonColor: '#d33',
				confirmButtonText:"Sí, guardar",
				cancelButtonText:"No, cancelar"
			}).then(async function(result){
				if(result.isConfirmed){
					app.isLoading = true;
					const response = await fetch(base_url+"/GestionHumana/Procesos/Nomina/Descuentos/Descuentos/upload",{method:"POST",body:formData});
					const objData = await response.json();
					app.isLoading = false;
					if(objData.status){
						Swal.fire("Guardado",objData.msg,"success");
						app.isModal = false;
					}else{
						app.arrErrores = objData.errores;
						Swal.fire("Error",objData.msg,"error");
					}
					app.getSearch();
				}
			});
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
		addDet() {
			const sumaTotal = this.arrayDetalles.reduce((acc, item) => acc + parseFloat(item.valor || 0), 0) + parseFloat(this.txtValorDet);
			
			if(sumaTotal > parseFloat(this.txtValor)){
				Swal.fire("Atención!", "El valor de los detalles es el mayor al valor del total de recaudo", "warning");
                return false;
			}
	
			const existe = this.arrayDetalles.some(detalle => 
                detalle.documento === this.objRetenido.codigo &&
                detalle.nombre === this.objRetenido.nombre
            );

            if (existe) {
                Swal.fire("Atención!", "Ya ha sido agregado la información de este contribuyente", "warning");
                return false;
            }

            if (this.objRetenido.codigo == "" || this.objRetenido.nombre == "") {
				Swal.fire("Atención!","Falta información del contribuyente ","warning");
                return false;
            }

            if(this.txtValorDet == "" || this.txtValorDet == "0" || this.txtValorDet == 0){
                Swal.fire("Atención!","Falta ingresar un valor. ","warning");
                return false;
            }

			let dataTemp = [];

			dataTemp = ({
                documento: this.objRetenido.codigo,
                nombre: this.objRetenido.nombre,
                valor: this.txtValorDet
            });

			this.arrayDetalles.push(dataTemp);
			this.objRetenido.codigo = '';
			this.objRetenido.nombre = '';
			this.txtValorDet = '';
		},
		delDet(index) {
			this.arrayDetalles.splice(index, 1);
		}
	},
	watch: {
		periodoSeleccionado(nuevoValor) {
            if (nuevoValor) {
                const datosPeriodo = {
                    tipo: this.tipoPeriodo,
                    valor: nuevoValor,
                    texto: this.obtenerTextoPeriodo(nuevoValor)
                };
            }
        }
    },
})
