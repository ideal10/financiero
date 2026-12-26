import { EstadoFormulario, confirmarDescartar, huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
import { cuentasPaginadas, ventanaCuentas } from "../cuentas_bancarias.js";

Vue.component("estado-formulario", EstadoFormulario);

var app = new Vue({
	el:"#myapp",
	mixins:[ventanaCuentas],
	data() {
		return {
			isLoading:false,
			intPageVal: "",
			isModalTercero:false,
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
			objRetenedor:{cedulanit:"",nombre:""},
			objRetenido:{codigo:"",nombre:""},
			objBanco:{cuenta_banco:"",nombre:""},

			isModalTercero:false,
			txtSearchTercero:"",
			txtResultadosTercero:0,
			arrTercerosCopy:[],
			arrTerceros:[],
			txtValor:"",
			txtValorDet:'',
			txtValorRetencion:0,
			txtValorDetalle:0,
			tipoPeriodo: '',
            periodoSeleccionado: '',
			selectBusqueda:0,
			vigencia: new Date().getFullYear().toString(),
			txtSanciones:'',
			txtInteresesMora:'',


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

			trimestres: [
                { value: '01-03', text: 'Enero - Febrero - Marzo' },
                { value: '04-06', text: 'Abril- Mayo - Junio' },
                { value: '07-09', text: 'Julio - Agosto - Septiembre' },
                { value: '10-12', text: 'Octubre - Noviembre - Diciembre' }
            ],

			semestres: [
				{ value: '01-06', text: 'Enero-Junio' },
				{ value: '07-12', text: 'Julio-Diciembre' }
			],

			txtConcepto:'',
			arrayDetalles: [],
			strGuardado:"",
			intCargado:0,

			searchFechaInicial:new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
			searchFechaFinal:new Date().toISOString().split("T")[0],
			searchDocumento:"",
			searchContrato:"",
			searchDescripcion:"",
		}
	},
	mounted() {
		protegerSalida(() => this.hayCambios);
		const intPageVal = this.$refs.pageType.value;
		this.intPageVal = intPageVal;
		if(intPageVal == 2){
			this.getEdit();
		}else if(intPageVal == 3){
			this.getSearch(1,"buscar");
		}
	},
	computed:{
		/** La elegida, para resaltarla en la ventana. */
		objCuenta:function(){
			return this.arrCuentas.find((cuenta) => cuenta.number == this.objBanco.cuenta_banco) || null;
		},
		/**
		 * Edit: the form differs from what was loaded or last saved. Create: the
		 * user entered something (today's date and the current year do not count).
		 */
		hayCambios:function() {
			if(this.intPageVal == 2){
				return this.strGuardado !== "" && huella(this.valoresEditables()) !== this.strGuardado;
			}
			return this.intPageVal == 1 && (this.objRetenedor.cedulanit !== "" || this.txtValor !== "" || this.txtSanciones !== "" || this.txtInteresesMora !== "" || this.tipoPeriodo !== "" || this.periodoSeleccionado !== "" || this.objBanco.cuenta_banco !== "" || this.txtConcepto.trim() !== "" || this.arrayDetalles.length > 0 || this.objRetenido.cedulanit !== "" || this.txtValorDet !== "");
		},

		valorRetencion:function() {
			return this.formatMoney(this.txtValor)
		},

		valorDetalle:function() {
			return this.formatMoney(this.txtValorDet)
		},

		sanciones: function() {
			return this.formatMoney(this.txtSanciones)
		},

		interesesMora: function() {
			return this.formatMoney(this.txtInteresesMora)
		},

		obtenerTextoPeriodo() {
            return (valor) => {
                if (this.tipoPeriodo === 'mensual') {
                    const mes = this.meses.find(m => m.value === valor);
                    return mes ? mes.text : '';
                } else if (this.tipoPeriodo === 'bimensual') {
                    const bimestre = this.bimestres.find(b => b.value === valor);
                    return bimestre ? bimestre.text : '';
                } else if (this.tipoPeriodo === 'trimensual') {
                    const trimestre = this.trimestres.find(b => b.value === valor);
                    return trimestre ? trimestre.text : '';
				}else if (this.tipoPeriodo === 'semestral') {
					const semestre = this.semestres.find(s => s.value === valor);
					return semestre ? semestre.text : '';
				}
                return '';
            }
        },

		totalDetalle:function(){
			let total = 0;
			this.arrayDetalles.forEach(e => {
				total += parseFloat(e.valor);
			});
			return total;
		}
	},
	methods: {
		abrirCuentas:async function(){
			if(this.arrCuentas.length == 0){
				this.isLoading = true;
				this.arrCuentas = await cuentasPaginadas(base_url+"/Tesoreria/Ica/Retenciones/getSearch");
				this.isLoading = false;
			}
			this.mostrarCuentas();
		},

		elegirCuenta:function(cuenta){
			if(!this.tieneNumero(cuenta)){
				return;
			}
			this.objBanco = {...cuenta.banco};
			this.isModalCuentas = false;
		},

		/** The values the user can change in the form, to compare with the saved ones. */
		valoresEditables:function() {
			return {
				vigencia: this.vigencia,
				sanciones: this.txtSanciones,
				intereses: this.txtInteresesMora,
				valor: this.txtValor,
				fecha: this.txtFecha,
				periodo: this.tipoPeriodo,
				mes: this.periodoSeleccionado,
				cuenta: this.objBanco.cuenta_banco,
				tercero: this.objRetenedor.cedulanit,
				concepto: this.txtConcepto,
				detalles: this.arrayDetalles,
			};
		},

		actualizarVigencia(event) {
			const soloNumeros = event.target.value.replace(/[^0-9]/g, '');
			this.vigencia = soloNumeros.slice(0, 4);
		},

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

			this.isLoading = true;
			const response = await fetch(base_url+"/Tesoreria/Ica/Retenciones/getEdit",{method:"POST",body:formData});
			const objData = await response.json();
			this.isLoading = false;

			if(objData.status){
				this.vigencia = objData.data.vigencia ?? '';
				this.txtSanciones = objData.data.sanciones;
				this.txtInteresesMora = objData.data.intereses;
				this.txtValor = objData.data.valor;
				this.txtFecha = objData.data.fecha;
				this.tipoPeriodo = objData.data.periodo;
				this.periodoSeleccionado = objData.data.mes;
				this.objBanco.cuenta_banco = objData.data.banco;
				this.objBanco.nombre = objData.data.nombreBanco;
				this.objRetenedor.cedulanit = objData.data.tercero;
				this.objRetenedor.nombre = objData.data.nombreTercero;
				this.txtConcepto = objData.data.concepto;
				this.arrayDetalles = objData.data.detalle;
				this.arrConsecutivos = objData.consecutivos;
				this.txtConsecutivo = objData.data.id;
				this.arrConsecutivos = objData.consecutivos;
				this.intCargado = objData.data.id;
				this.strGuardado = huella(this.valoresEditables());
			}else{
				window.location.href=base_url+'/Tesoreria/Ica/Retenciones/ver/'+objData.consecutivo;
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

			if(tipoBusqueda == "terceros" && inputBusqueda != "" && this.selectBusqueda==1){
                this.objRetenedor = this.arrData.length > 0 ? this.arrData[0] : {};
			}

			if(tipoBusqueda == "terceros" && inputBusqueda != "" && this.selectBusqueda==2){
                this.objRetenido = this.arrData.length > 0 ? this.arrData[0] : {};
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
			if(this.objRetenedor.cedulanit == "" || this.objRetenedor.nombre == '' || this.txtValor <=0 || this.txtValor =="" || this.txtConcepto == "" || this.tipoPeriodo == '' || this.periodoSeleccionado == ''){
				Swal.fire("Atención!","Los campos con (*) del Retenedor son obligatorios.","warning");
				return false;
			}
			const sumaTotal = this.arrayDetalles.reduce((acc, item) => acc + parseFloat(item.valor || 0), 0);
			let mensajeguardar = '';
			if(sumaTotal < this.txtValor){
				mensajeguardar = "El valor de detalles no es igual al valor recaudado ¿desea guardar de todos modos?"
			}else{
				mensajeguardar = "¿Estás segur@ de guardar?";
			}
			Swal.fire({
				title: mensajeguardar,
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
					formData.append("codigo",app.objRetenedor.cedulanit);
					formData.append("vigencia",app.vigencia);
					formData.append("valor",app.txtValor);
					formData.append("sanciones",app.txtSanciones);
					formData.append("intereses",app.txtInteresesMora);
					formData.append("fecha",app.txtFecha);
					formData.append("descripcion",app.txtConcepto);
					formData.append("periodo",app.tipoPeriodo);
					formData.append("mes",app.periodoSeleccionado);
					formData.append("cuenta",app.objBanco.cuenta_banco);
					formData.append("detalles", JSON.stringify(app.arrayDetalles));

					app.isLoading = true;
					const response = await fetch(base_url+"/Tesoreria/Ica/Retenciones/save",{method:"POST",body:formData});
					const objData = await response.json();
					app.isLoading = false;

					if(objData.status){
						Swal.fire("Guardado",objData.msg,"success");
						if(objData.id && app.txtConsecutivo == 0){
							setTimeout(function(){
								permitirSalida();
								window.location.href=base_url+'/tesoreria/ica/retenciones/ver/'+objData.id;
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

		nextItem:async function(type){
			if(!(await confirmarDescartar(this.hayCambios))){
				this.txtConsecutivo = this.intCargado;
				return;
			}
			permitirSalida();
			let id = this.txtConsecutivo;
			let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
			if(type=="next" && app.arrConsecutivos[++index]){
				id = this.arrConsecutivos[index++].id;
			}else if(type=="prev" && app.arrConsecutivos[--index]){
				id = this.arrConsecutivos[index--].id;
			}
			window.location.href=base_url+'/tesoreria/ica/retenciones/ver/'+id;
		},

		editar:async function(){
			if(this.objRetenedor.cedulanit == "" || this.objRetenedor.nombre == '' || this.txtValor <=0 || this.txtValor =="" || this.txtConcepto == "" || this.tipoPeriodo == '' || this.periodoSeleccionado == ''){
				Swal.fire("Atención!","Los campos con (*) del Retenedor son obligatorios.","warning");
				return false;
			}
			const sumaTotal = this.arrayDetalles.reduce((acc, item) => acc + parseFloat(item.valor || 0), 0);
			let mensajeguardar = '';
			if(sumaTotal < this.txtValor){
				mensajeguardar = "El valor de detalles no es igual al valor recaudado ¿desea editar de todos modos?"
			}else{
				mensajeguardar = "¿Estás segur@ de editar?";
			}
			Swal.fire({
				title: mensajeguardar,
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
					formData.append("action","editar");
					formData.append("consecutivo",app.txtConsecutivo);
					formData.append("codigo",app.objRetenedor.cedulanit);
					formData.append("vigencia",app.vigencia);
					formData.append("valor",app.txtValor);
					formData.append("sanciones",app.txtSanciones);
					formData.append("intereses",app.txtInteresesMora);
					formData.append("fecha",app.txtFecha);
					formData.append("descripcion",app.txtConcepto);
					formData.append("periodo",app.tipoPeriodo);
					formData.append("mes",app.periodoSeleccionado);
					formData.append("cuenta",app.objBanco.cuenta_banco);
					formData.append("detalles", JSON.stringify(app.arrayDetalles));

					app.isLoading = true;
					const response = await fetch(base_url+"/Tesoreria/Ica/Retenciones/editar",{method:"POST",body:formData});
					const objData = await response.json();
					app.isLoading = false;

					if(objData.status){
						Swal.fire("Guardado",objData.msg,"success");
						if(objData.id && app.txtConsecutivo == 0){
							setTimeout(function(){
								permitirSalida();
								window.location.href=base_url+'/tesoreria/ica/retenciones/ver/'+objData.id;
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

		setValue:function(event,type){
			const input = event.target.value;
			const numericValue = input.replace(/[^0-9,]/g, "");
			const parts = numericValue.split(",");
			const valueToAssign = parts.length > 2 ? parts[0] + "," + parts[1] : numericValue;
			
			const propertyMap = {
				1: 'txtValor',
				2: 'txtSanciones', 
				3: 'txtInteresesMora',
				4: 'txtValorDet'
			};
			
			const prop = propertyMap[type];
			if (prop) this[prop] = valueToAssign;
		},

		selectItem:function ({...data},type=""){
			if(this.selectBusqueda == 1){
				this.objRetenedor = data;
			}else{
				this.objRetenido = data;
			}
			this.isModalTercero = false;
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
				Swal.fire("Atención!", "El valor de los detalles es el mayor al valor total Retenido", "warning");
                return false;
			}
	
			const existe = this.arrayDetalles.some(detalle => 
                detalle.documento === this.objRetenido.cedulanit &&
                detalle.nombre === this.objRetenido.nombre
            );

            if (existe) {
                Swal.fire("Atención!", "Ya ha sido agregado la información de este contribuyente", "warning");
                return false;
            }

            if (this.objRetenido.cedulanit == "" || this.objRetenido.nombre == "") {
				Swal.fire("Atención!","Falta información del contribuyente ","warning");
                return false;
            }

            if(this.txtValorDet == "" || this.txtValorDet == "0" || this.txtValorDet == 0){
                Swal.fire("Atención!","Falta ingresar un valor. ","warning");
                return false;
            }

			let dataTemp = [];

			dataTemp = ({
                documento: this.objRetenido.cedulanit,
                nombre: this.objRetenido.nombre,
                valor: this.txtValorDet.replace(",", ".")
            });
			console.log(dataTemp);
			this.arrayDetalles.push(dataTemp);
			this.objRetenido.cedulanit = '';
			this.objRetenido.nombre = '';
			this.txtValorDet = '';
		},

		delDet(index) {
			this.arrayDetalles.splice(index, 1);
		},
		
		anular:function(item){
            Swal.fire({
                title:"¿Estás segur@ de anular?",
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
                    formData.append("id",item.id);
                    const response = await fetch(base_url+"/Tesoreria/Ica/Retenciones/setAnular",{method:"POST",body:formData});
                    const objData = await response.json();
                    if(objData.status){
                        app.getSearch(app.intPagina,"buscar");
                        Swal.fire("",objData.msg,"success");
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }else{
                    app.getSearch(app.intPagina,"buscar");
                }
            });
        },

		async exportData(type) {
            let urlExport ="";
            const form = document.createElement("form");
            form.method ="post";
            form.target="_blank";
            if(type=="excel"){
                urlExport = base_url+"/Tesoreria/Ica/Retenciones/excelBuscar";
            }else if(type=="pdf"){
                // urlExport = base_url+"/Tesoreria/Ica/Retenciones/excelBuscar"
            }

            form.action=urlExport;
            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }

			let filtros = {
				"fecha_inicial": this.searchFechaInicial,
				"fecha_final": this.searchFechaFinal,
				"documento": this.searchDocumento,
				"contrato": this.searchContrato,
				"descripcion": this.searchDescripcion
			};

            addField("filtros",JSON.stringify(filtros));
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },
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
