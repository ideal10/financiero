var app = new Vue({ 
	el: '#myapp',
	data:
	{
		idproyecto:'',
		valida_proyecto:'NO',
		valida_presupuesto:'NO',
		valida_fuentes:'NO',
		preguntasn:'',
		valorActoAdmin : 0,
		//INICIO MODALES
		showMensaje: false,
		showMensajeSN: false,
		showModal: false,
		showModal2: false,
		showModal3: false,
		showModal4: false,
		showModal5: false,
		showModal6: false,
		showModal7: false,
		showModal8: false,
		showModal9: false,
		showModal10: false,
		showModal11: false,
		showModal12: false,
		showModal13: false,
		showModal14: false,
        showModal15: false,
		showModalUnidadEj: false,
		showopcion1:false,
		showopcion2:false,
		showopcion2_3:false,
		titulomensaje:'',
		contenidomensaje:'',
		colortitulosmensaje:'',
		//BUSCADORES
		search: {keyword: ''},
		searchProgram: {keywordProgram: ''},
		searchProduct: {keywordProduct: ''},
		searchCuentaPresupuestal: {keywordCuentaPresupuestal: ''},
		searchfuentes:{keyword: ''},
		searchpoliticaspublicas:{keywordpp: ''},
		searchsubproductos:{keywordsubproductos: ''},
		searchsubclase:{keywordsubclase:''},
		//MODULO PROYECTO
		unidadejecutoradobleclick: 'colordobleclik',
		sectordobleclick:'colordobleclik',
		programadobleclick:'colordobleclik',
		indicadordobleclick:'colordobleclik',
		fuentedobleclick:'colordobleclik',
		secciondobleclick:'colordobleclik',
		divisiondobleclick:'colordobleclik',
		grupodobleclick:'colordobleclik',
		clasedobleclick:'colordobleclik',
		subclasedobleclick:'colordobleclik',
		subproductodobleclick:'colordobleclik',
		parpadeomediopago:'',
		parpadeovalorrubro:'',
		codigo:'',
		vigencia: new Date().getFullYear(),
		nombre:'',
		valorproyecto:'0',
		descripcion:'',
		unidadejecutora: '',
		cunidadejecutora: '',
		sector:'',
		csector:'',
		programa:'',
		cprograma:'',
		subprograma:'',
		csubprograma:'',
		producto:'',
		cproducto:'',
		indicadorpro:'',
		cindicadorpro:'',
		sectores: [],
		unidadesejecutoras: [],
		sector_p: '',
		programas:[],
		programa_P:'',
		productos:[],
		programas_subprogramas: [],
		sombra: '',
		selecproductosa:[],
		selecproductosb:[],
		vcproducto:'',
		years:[],
		//MODULO PRESUPUESTO
		mediopago:'',
		codrubro:'',
		nrubro:'',
		nombre_r: '',
		valorrubro:'',
		cuentapre:'',
		cuentaspres:[],
		cpadre_p:'',
		selectcuetasa:[],
		selectcuetasb:[],
		selectcuetasc:[],
		selectcuetasd:[],
		selectcuetase:[],
		selectcuetasf:[],
		selectbuscar:[],
		selectbuscar1:[],
		selectbuscar2:[],
		vccuenta:'',
		secciones:[],
		seccion:'',
		seccion_p:'',
		cseccion:'',
		clasificador:'',
		identproducto:'',
		nomidentproducto:'',
		valoridentproducto:[],
		codigoidentproducto:[],
		nombreidentproducto:[],
		cclasifica:'',
		cclasificados:[],
		clasificadorescuentas: [],
		cdivision:'',
		division:'',
		division_p:'',
		divisiones:[],
		grupo:'',
		cgrupo:'',
		grupo_p:'',
		grupos:[],
		clase:'',
		cclase:'',
		clase_p:'',
		clases:[],
		subclase:'',
		csubclase:'',
		subclase_p:'',
		subClases:[],
		subproducto:'',
		csubproducto:'',
		subproductos:[],
		identidad:'',
		nitentidad:'',
		nomentidad:'',
		validacuin: false,
		validaclaservi: false,
		validaclabienes: false,
		codigocuin:'',
		codigoscuin:[],
		clacuin:'',
		vcodigocuin:'',
		valorcuin:'',
		valorsinclasifi: '',
		deshabilitar_seccion: false,
		//MODULO FUENTES PROYECTO
		cfuentef:'',
		fuentef:'',
		cmetaf:'',
		metaf:'',
		results:[],
		resultspp:[],
		infometas:[],
		vfuente:'',
		opcionmensaje:'',
		tb1:1,
		tb2:2,
		tb3:3,
		tbI1:1,
		tbI2:2,
		tbI3:3,
		tabgroup2:1,
		tapheight1:'79%',
		tapheight2:'79%',
		tapheight3:'79%',
		contador:0,
		nPoliticaPublica: '',
		codigoPoliticaPublica: '',
		vigenciaGasto: '',
		vigenciasdeGastos: [],
        adicionProyecto: '',
        proyectos: [],
        proyecto: '',
        cProyecto: '',
		showTable1: false,
		showTable2: false,
		showProyectos: false,
		codigosProyectosProductos: [],
		nombresProyectosProductos: [],
		selectProductosExistentes: [],
		idProductos: [],
		presupuestoGastos: [],
		selectPresupuestoGastos: [],
		fuenteIngreso: '',
		codigoFuenteIngreso: '',
		rubroIngreso: '',
		codigoRubroIngreso: '',
		showModalIngresos1: false,
		showModalIngresos2: false,
		showModalIngresos3: false,
		showModalIngresos4: false,
		showModalIngresos5: false,
		showModalIngresos5: false,
		showModalIngresos6: false,
		showModalIngresos7: false,
		showModalIngresos8: false,
		showModalIngresos9: false,
		showModalIngresos10: false,
		cuentasIngresos: [],
		clasificadorIngresos: '',
		clasificadosIngresos: [],
		tabheight1:'79%',
		tabheight2:'79%',
		tabheight3:'79%',
		tabgroupIngresos:1,
		tabgroupAdicion:1,
		showopcionIngresos1:false,
		showopcionIngresos2:false,
		showopcionIngresos3:false,
		identidadIngresos: '',
		nitentidadIngresos: '',
		codigocuinIngresos: '',
		nomentidadIngrsos: '',
		valorcuinIngresos: '',
		selectcuetascIngresos:[],
		selectcuetasdIngresos:[],
		selectcuetaseIngresos:[],
		selectcuetasfIngresos:[],
		nPoliticaPublicaIngresos: '',
		codigoPoliticaPublicaIngresos: '',
		vigenciaGastoIngresos: '',
		valorsinclasifiIngresos: '',
		seccionIngresos:'',
		cseccionIngresos:'',
		divisionIngresos: '',
		cdivisionIngresos: '',
		grupoIngresos: '',
		cgrupoIngresos: '',
		claseIngresos: '',
		cclaseIngresos: '',
		subclaseIngresos: '',
		csubclaseIngresos: '',
		subproductoIngresos: '',
		csubproductoIngresos: '',
		valorrubroIngresos: '',
		selectcuetasaIngresos: [],
		selectcuetasbIngresos: [],
		presupuestoTotalIngresos: [],
		presupuestoTotalGastos: [],
		tabGastos:1,
		actosAdministrativos: [],
		actoAdministrativo: '',
		valorActoadministrativo: [],
		valorTotalGastos : 0,
		valorTotalIngresos : 0,

	},
	mounted: 
	function()
	{
		this.fetchMembers();
		this.fetchMembersUnidadEj();
		this.cargayears();
		this.buscarvigencias();
		this.buscaractos();
	},
	computed:
	{
		/*years22()
		{
			const year = new Date().getFullYear() + 50
			return Array.from({length: year - 1980}, (value, index) => 1951 + index)
		}*/
	},
	methods:
	{
		cargayears: async function()
		{
			await axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=years')
			.then(
				(response)=>
				{
					app.years=response.data.anio;
				}
			);
		},
		validaValor: function(valor)
		{
			var regural = '^[0-9]+([,][0-9]+)?$';
			var OK = regural.exec(valor);
			if (!OK) {
			  console.error(phoneInput.value + ' isn\'t a phone number with area code!'); 
			} else {
			  console.log('Gracias, tu número de teléfono es ' + OK[0]);}
		},
		toggleMensajeSN:function(preg,resp)
		{
			this.showMensajeSN = !this.showMensajeSN;
			if(this.showMensajeSN==false)
			{
				switch (preg)
				{
					case '1': 
						if(resp=='S'){this.guardarglobal();}
						break;
				}
			}
		},
		toggleMensaje: function()
		{
			this.showMensaje = !this.showMensaje;
			if(this.opcionmensaje!='' && this.showMensaje== false)
			{
				switch (this.opcionmensaje)
				{
					case '1': 
						this.opcionmensaje='';
						this.$refs.codigo.focus();
						break;
					case'2':
						this.opcionmensaje='';
						this.$refs.nombre.focus();
						break;
					case'3':
						this.opcionmensaje='';
						this.$refs.descripcion.focus();
						break;
					case '4':
						this.opcionmensaje='';
						this.$refs.valorrubro.focus();
						break;
					case '5':
						this.opcionmensaje='';
						this.$refs.fuentef.focus();
						break;
				}
			}
		},
		toggleModalUnidadEje: function()
		{
			if(this.selecproductosa.length == 0 && this.selectProductosExistentes.length == 0)
			{
				this.sectordobleclick='colordobleclik',
				this.showModalUnidadEj = !this.showModalUnidadEj;
			}
		},
        toggleModalProyecto: function()
        {
			this.showModal15 = !this.showModal15;
			if(this.showModal15 == true)
			{
				this.buscarProyectos();
			} 
        },
		toggleModal: function()
		{
			if(this.selecproductosa.length == 0 && this.selectProductosExistentes.length == 0)
			{
				this.sectordobleclick='colordobleclik',
				this.showModal = !this.showModal;
			}
			else 
			{
				this.toggleMensaje();
				this.colortitulosmensaje='crimson';
				this.titulomensaje='Mensaje de Error';
				this.contenidomensaje='Ya se ingresaron productos no se puede cambiar el sector';
			}
		},
		toggleModal2: function()
		{
			if(this.selecproductosa.length == 0 && this.selectProductosExistentes.length == 0)
			{
				this.programadobleclick='colordobleclik';
				if(this.csector!='')
				{
					
					this.showModal2 = !this.showModal2;
					if(this.showModal2== true)
					{this.programasp(this.csector);}
				}
				else
				{
					this.toggleMensaje();
					this.colortitulosmensaje='crimson';
					this.titulomensaje='Mensaje de Error';
					this.contenidomensaje='Se debe ingresar primero un sector';
					this.sectordobleclick='parpadea colordobleclik';
				}
			}
			else
			{
				this.toggleMensaje();
				this.colortitulosmensaje='crimson';
				this.titulomensaje='Mensaje de Error';
				this.contenidomensaje='Ya se ingresaron productos no se puede cambiar el Programa';
			}
		},
		toggleModal3: function()
		{
			if(this.cprograma!='')
			{
				this.showModal3 = !this.showModal3;
				if(this.showModal3== true)
				{this.buscarProductos(this.cprograma);}
			}
			else
				{
					this.toggleMensaje();
					this.colortitulosmensaje='crimson';
					this.titulomensaje='Mensaje de Error';
					this.contenidomensaje='Se debe ingresar primero un programa';
					this.programadobleclick='parpadea colordobleclik';
				}
		},
		toggleModal4: function()
		{
			this.showModal4 = !this.showModal4;
			if(this.showModal4== true)
			{
				this.buscarcuentas('2.3');
				this.showopcion1=false;
				this.showopcion2=false;
				this.showopcion2_3=false;
				this.clasificador='';
			}
		},
		toggleModalCuentasIngresos: function()
		{
			this.showModalIngresos2 = !this.showModalIngresos2;
			if(this.showModalIngresos2== true)
			{
				this.burcarCuentasIngresos();
				this.showopcionIngresos1=false;
				this.showopcionIngresos2=false;
				this.showopcionIngresos3=false;
				this.clasificadorIngresos='';
			}
		},
		toggleModal5: function()
		{
			this.secciondobleclick='colordobleclik';
			if(this.deshabilitar_seccion == false)
			{
				this.showModal5 = !this.showModal5;
				if(this.showModal5== true)
				{this.buscarsectores();}
			}
		},
		toggleModal6: function()
		{
			this.divisiondobleclick='colordobleclik';
			if(this.cseccion!='')
			{
				this.showModal6 = !this.showModal6;
				if(this.showModal6== true)
				{this.buscardivisiones();}
			}
			else
			{
				this.secciondobleclick='parpadea colordobleclik';
				this.toggleMensaje();
				this.colortitulosmensaje='crimson';
				this.titulomensaje='Mensaje de Error';
				this.contenidomensaje='Se debe seleccionar primero una Secci\xf3n';
			}
		},
		toggleModal7: function()
		{
			this.grupodobleclick='colordobleclik';
			if(this.cdivision!='')
			{
				this.showModal7 = !this.showModal7;
				if(this.showModal7== true)
				{this.buscargrupos();}
			}
			else
			{
				this.divisiondobleclick='parpadea colordobleclik';
				this.toggleMensaje();
				this.colortitulosmensaje='crimson';
				this.titulomensaje='Mensaje de Error';
				this.contenidomensaje='Se debe seleccionar primero una Divisi\xf3n';
			}
		},
		toggleModal8: function()
		{
			this.clasedobleclick='colordobleclik';
			if(this.cgrupo!='')
			{
				this.showModal8 = !this.showModal8;
				if(this.showModal8== true)
				{this.buscarclases();}
			}
			else
			{
				this.grupodobleclick='parpadea colordobleclik';
				this.toggleMensaje();
				this.colortitulosmensaje='crimson';
				this.titulomensaje='Mensaje de Error';
				this.contenidomensaje='Se debe seleccionar primero un Grupo';
			}
		},
		toggleModal9: function()
		{
			this.subclasedobleclick='colordobleclik';
			this.showModal9 = !this.showModal9;
			if(this.showModal9== true)
			{this.buscarsubclases();}
		},
		toggleModal10: function()
		{
			this.fuentedobleclick='colordobleclik';
			this.showModal10 = !this.showModal10;
			if(this.showModal10== true)
			{this.buscarfuentes()}
		},
		toggleModal11: function()
		{
			this.showModal11 = !this.showModal11;
			if(this.showModal11== true)
			{this.buscarcodigocuin()}
		},
		toggleModal12: function()
		{
			this.showModal12 = !this.showModal12;
			if(this.showModal12== true)
			{this.buscarsubproductos()}
		},
		toggleModal13: function()
		{
			this.showModal13 = !this.showModal13;
			if(this.showModal13== true)
			{this.buscarmetas()}
		},
		toggleModal14: function()
		{
			this.showModal14 = !this.showModal14;
			if(this.showModal14 == true)
			{
				this.buscarpoliticaspublicas()
			}
		},
		toggleModalIngresoFuente: function()
		{
			this.fuentedobleclick='colordobleclik';
			this.showModalIngresos1 = !this.showModalIngresos1;
			if(this.showModalIngresos1== true)
			{this.buscarfuentes()}
		},
		toggleModalIngresosCuin: function()
		{
			this.showModalIngresos3 = !this.showModalIngresos3;
			if(this.showModalIngresos3== true)
			{this.buscarcodigocuin()}
		},
		toggleModalPoliticaIngresos: function()
		{
			this.showModalIngresos4 = !this.showModalIngresos4;
			if(this.showModalIngresos4 == true)
			{
				this.buscarpoliticaspublicas()
			}
		},
		toggleModalSecciones: function()
		{
			this.secciondobleclick='colordobleclik';
			
			this.showModalIngresos5 = !this.showModalIngresos5;
			if(this.showModalIngresos5 == true)
			{
				this.buscarsectoresIngresos();
			}	
		},
		toggleModalDivisiones: function()
		{
			this.divisiondobleclick='colordobleclik';
			if(this.cseccionIngresos!='')
			{
				this.showModalIngresos6 = !this.showModalIngresos6;
				if(this.showModalIngresos6== true)
				{this.buscardivisionesIngresos();}
			}
			else
			{
				this.secciondobleclick='parpadea colordobleclik';
				this.toggleMensaje();
				this.colortitulosmensaje='crimson';
				this.titulomensaje='Mensaje de Error';
				this.contenidomensaje='Se debe seleccionar primero una Secci\xf3n';
			}
		},
		toggleModalGrupos: function()
		{
			this.grupodobleclick='colordobleclik';
			if(this.cdivisionIngresos!='')
			{
				this.showModalIngresos7 = !this.showModalIngresos7;
				if(this.showModalIngresos7== true)
				{this.buscargruposIngresos();}
			}
			else
			{
				this.divisiondobleclick='parpadea colordobleclik';
				this.toggleMensaje();
				this.colortitulosmensaje='crimson';
				this.titulomensaje='Mensaje de Error';
				this.contenidomensaje='Se debe seleccionar primero una Divisi\xf3n';
			}
		},
		toggleModalClase: function()
		{
			this.clasedobleclick='colordobleclik';
			if(this.cgrupoIngresos!='')
			{
				this.showModalIngresos8 = !this.showModalIngresos8;
				if(this.showModalIngresos8== true)
				{this.buscarclasesIngresos();}
			}
			else
			{
				this.grupodobleclick='parpadea colordobleclik';
				this.toggleMensaje();
				this.colortitulosmensaje='crimson';
				this.titulomensaje='Mensaje de Error';
				this.contenidomensaje='Se debe seleccionar primero un Grupo';
			}
		},
		toggleModalSubClases: function()
		{
			this.subclasedobleclick='colordobleclik';
			this.showModalIngresos9 = !this.showModalIngresos9;
			if(this.showModalIngresos9== true)
			{this.buscarsubclasesIngresos();}
		},
		toggleModalProducto: function()
		{
			this.showModalIngresos10 = !this.showModalIngresos10;
			if(this.showModalIngresos10== true)
			{this.buscarsubproductosIngresos()}
		},
		fetchMembers: async function()
		{
			await axios.post('vue/ccp-producto.php')
			.then(
				(response)=>
				{
					this.sectores = response.data.codigos;
				}
			);
		},
		fetchMembersUnidadEj: async function()
		{
			await axios.post('vue/ccp-producto.php?action=unidadejecutora')
			.then(
				(response)=>
				{
					this.unidadesejecutoras = response.data.unidadesejecutoras;
					this.unidadejecutora = app.unidadesejecutoras[0][0] + " - " + app.unidadesejecutoras[0][1];
					this.cunidadejecutora = app.unidadesejecutoras[0][0];
				}
			);
		},
		programasp: function(sector)
		{
			app.searchProgram = {keywordProgram: ''};
			app.programas_subprogramas = [];
			app.productos = [];
			this.programa_p = '';
			app.mostrarProductos = false;
			this.sector_p = sector;
			axios.post('vue/ccp-producto.php?sector='+this.sector_p)
			.then(function(response)
			{
				app.programas_subprogramas = response.data.programas;
			});
			
		},
		buscarProductos: function(programa)
		{
			app.searchProduct = {keywordProduct: ''};
			app.productos = [];
			this.programa_p = programa;
			axios.post('vue/ccp-producto.php?programa='+this.programa_p)
			.then(function(response)
			{
				app.productos = response.data.productos;
			});
		},
		buscarcuentas: function(cpadre)
		{
			app.cuentaspres = [];
			this.cpadre_p = cpadre;
			axios.post('vue/presupuesto_ccp/cuentasccpet.php?padre='+this.cpadre_p)
			.then(function(response)
			{
				app.cuentaspres = response.data.cuentaspresu;
			});
		},
		burcarCuentasIngresos: function()
		{
			axios.post('vue/presupuesto_ccp/ccp-adicionInversion.php?buscar=cuentasIngresos')
			.then(function(response)
			{
				app.cuentasIngresos = response.data.codigos;
			});
		},
		buscarclasificador: async function()
		{
			await axios.post('vue/presupuesto_ccp/cuentasccpet.php?action=buscaclasificador&cuenta='+this.codrubro)
			.then((response)=>
			{
				this.cclasificados = response.data.cuentaclasifi;
				if(this.cclasificados == '')
				{
					this.tabgroup2=1;
					this.tapheight1='69.5%';
					this.tapheight2='69.5%';
					this.tapheight3='69.5%';
					this.showopcion1=false;
					this.showopcion2=true;
					this.showopcion2_3=false;
				}
				else
				{
					this.deshacer('12');
				}
			});
		},
		// buscarclasificadores: async function()
		// {
		// 	app.validaclabienes = false;
		// 	app.validaclaservi = false;
		// 	await axios.post('vue/presupuesto_ccp/cuentasccpet.php?action=buscaclasificadores')
		// 	.then(function(response){
		// 		app.cuentaspres = response.data.clasificadores;
		// 		for( i = 0; i < app.cuentaspres.length; i++ ){

		// 			if(app.cuentaspres[i] == '1')
		// 			{
		// 				app.validacuin = true;
		// 			}

		// 			if((app.selectcuetasa.length > 0 && app.cuentaspres[i] == '2') || (app.selectcuetasa.length > 0 && app.cuentaspres[i] == '3'))
		// 			{	
		// 				for( x = 0; x < app.selectcuetasa.length; x++ )
		// 				{	
		// 					console.log("Entro en seundo for" + app.selectcuetasa[x][0])
		// 					if(app.selectcuetasa[x][0] == '2')
		// 					{
		// 						console.log("Si hay datos de clasificador 2 - Clasificador bienes transportables Sec. 0 - 4");
		// 						app.validaclabienes = true;
		// 						continue;
		// 					}
		// 					if(app.selectcuetasa[x][0] == '3')
		// 					{
		// 						console.log("Si hay datos de clasificador 3 - Clasificador servicios Sec. 5 - 9");
		// 						app.validaclaservi = true;
		// 						continue;
		// 					}
		// 				}
		// 			}
		// 			else
		// 			{
		// 				console.log("selectcuetasa no tiene datos o no hay clasificador 2 ni 3 en las cuentas de inversión");
		// 			}

		// 		}
		// 	});
		// },
		buscarcodigocuin:function()
		{
			axios.post('vue/ccp-cuin.php')
			.then(function(response)
			{
				app.codigoscuin = response.data.codigos;
			});
		},
		buscarsectores: function()
		{
			switch (this.clasificador)
			{
				case '': 
					this.codrubro='Rubro Sin Clasificar';
					break;
				case '2':
					axios.post('vue/ccp-bienestransportables.php')
					.then(function(response)
					{
						app.secciones = response.data.secciones;
					});
					break;
				case '3':
					axios.post('vue/ccp-servicios.php')
					.then(function(response){
						app.secciones = response.data.secciones;
					});
					break;
				default:
					this.codrubro='Rubro con clasificacion fuera de rango';
					break;
			}
		},
		buscarsectoresIngresos: function()
		{
			switch (this.clasificadorIngresos)
			{
				case '': 
					this.codrubro='Rubro Sin Clasificar';
					break;
				case '2':
					axios.post('vue/ccp-bienestransportables.php')
					.then(function(response)
					{
						app.secciones = response.data.secciones;
					});
					break;
				case '3':
					axios.post('vue/ccp-servicios.php')
					.then(function(response){
						app.secciones = response.data.secciones;
					});
					break;
				default:
					this.codrubro='Rubro con clasificacion fuera de rango';
					break;
			}
		},
		buscardivisiones: function()
		{
			
			switch (this.clasificador)
			{
				case '': 
					this.codrubro='Rubro Sin Clasificar';
					break;
				case '2':
					this.seccion_p = this.cseccion;
					axios.post('vue/ccp-bienestransportables.php?seccion='+this.seccion_p)
					.then(function(response)
					{
						app.divisiones = response.data.divisiones;
					});
					break;
				case '3':
					this.seccion_p = this.cseccion;
					axios.post('vue/ccp-servicios.php?seccion='+this.seccion_p)
					.then(function(response)
					{
						app.divisiones = response.data.divisiones;
					});
					break;
				default:
					this.codrubro='Rubro con clasificacion fuera de rango';
					break;
			}
		},
		buscardivisionesIngresos: function()
		{
			
			switch (this.clasificadorIngresos)
			{
				case '': 
					this.codrubro='Rubro Sin Clasificar';
					break;
				case '2':
					this.seccion_p = this.cseccionIngresos;
					axios.post('vue/ccp-bienestransportables.php?seccion='+this.seccion_p)
					.then(function(response)
					{
						app.divisiones = response.data.divisiones;
					});
					break;
				case '3':
					this.seccion_p = this.cseccionIngresos;
					axios.post('vue/ccp-servicios.php?seccion='+this.seccion_p)
					.then(function(response)
					{
						app.divisiones = response.data.divisiones;
					});
					break;
				default:
					this.codrubro='Rubro con clasificacion fuera de rango';
					break;
			}
		},
		buscargruposIngresos: function()
		{
			switch (this.clasificadorIngresos)
			{
				case '': 
					this.codrubro='Rubro Sin Clasificar';
					break;
				case '2':
					this.division_p = this.cdivisionIngresos;
					axios.post('vue/ccp-bienestransportables.php?division='+this.division_p)
					.then(function(response)
					{
						app.grupos = response.data.grupos;
					});
					break;
				case '3':
					this.division_p = this.cdivisionIngresos;
					axios.post('vue/ccp-servicios.php?division='+this.division_p)
					.then(function(response)
					{
						app.grupos = response.data.grupos;
					});
					break;
				default:
					this.codrubro='Rubro con clasificacion fuera de rango';
					break;
			}
		},
		buscarclasesIngresos: function()
		{
			switch (this.clasificadorIngresos)
			{
				case '': 
					this.codrubro='Rubro Sin Clasificar';
					break;
				case '2':
					this.grupo_p = this.cgrupoIngresos;
					axios.post('vue/ccp-bienestransportables.php?grupo='+this.grupo_p)
					.then(function(response)
					{
						app.clases = response.data.clases;
					});
					break;
				case '3':
					this.grupo_p = this.cgrupoIngresos;
					axios.post('vue/ccp-servicios.php?grupo='+this.grupo_p)
					.then(function(response)
					{
						app.clases = response.data.clases;
					});
					break;
				default:
					this.codrubro='Rubro con clasificacion fuera de rango';
					break;
			}
		},
		buscarsubclasesIngresos: function()
		{
			switch (this.clasificadorIngresos)
			{
				case '': 
					this.codrubroIn='Rubro Sin Clasificar';
					break;
				case '2':
				{
					var codbuscador='';
					var nivbuscador='';
					if (this.cclaseIngresos!='')
					{
						codbuscador=this.cclaseIngresos;
						nivbuscador='4';
					}
					else if (this.cgrupoIngresos!='')
					{
						codbuscador=this.cgrupoIngresos;
						nivbuscador='3';
					}
					else if (this.cdivisionIngresos!='')
					{
						codbuscador=this.cdivisionIngresos;
						nivbuscador='2';
					}
					else if (this.cseccionIngresos!='')
					{
						codbuscador=this.cseccionIngresos;
						nivbuscador='1';
					}
					var keywordsubclase = this.toFormData(this.searchsubclase);
					axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=subclaseb&seccion='+codbuscador + '&nivel='+nivbuscador,keywordsubclase)
					.then(function(response)
					{
						app.subClases = response.data.subClases;
					});
				}break;
				case '3':
				{
					var codbuscador='';
					var nivbuscador='';
					if (this.cclaseIngresos!='')
					{
						codbuscador=this.cclaseIngresos;
						nivbuscador='4';
					}
					else if (this.cgrupoIngresos!='')
					{
						codbuscador=this.cgrupoIngresos;
						nivbuscador='3';
					}
					else if (this.cdivisionIngresos!='')
					{
						codbuscador=this.cdivisionIngresos;
						nivbuscador='2';
					}
					else if (this.cseccionIngresos!='')
					{
						codbuscador=this.cseccionIngresos;
						nivbuscador='1';
					}
					var keywordsubclase = this.toFormData(this.searchsubclase);
					axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=subclases&seccion='+codbuscador + '&nivel='+nivbuscador,keywordsubclase)
					.then(function(response)
					{
						app.subClases = response.data.subClases;
					});
				}break;
				default:
					this.codrubro='Rubro con clasificacion fuera de rango';
					break;
			}
		},
		buscarsubproductosIngresos: function()
		{
			var codbuscador='';
			var nivbuscador='';
			if (this.csubclaseIngresos!='')
			{
				codbuscador=this.csubclaseIngresos;
				nivbuscador='5';
			}
			else if (this.cclaseIngresos!='')
			{
				codbuscador=this.cclaseIngresos;
				nivbuscador='4';
			}
			else if (this.cgrupoIngresos!='')
			{
				codbuscador=this.cgrupoIngresos;
				nivbuscador='3';
			}
			else if (this.cdivisionIngresos!='')
			{
				codbuscador=this.cdivisionIngresos;
				nivbuscador='2';
			}
			else if (this.cseccionIngresos!='')
			{
				codbuscador=this.cseccionIngresos;
				nivbuscador='1';
			}
			var keywordsubproductos = this.toFormData(this.searchsubproductos);
			axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=subproducto&seccion='+codbuscador + '&nivel='+nivbuscador,keywordsubproductos)
			.then(
				(response)=>
				{
					app.subproductos = response.data.codigos;
				}
			);
		},
		buscargrupos: function()
		{
			switch (this.clasificador)
			{
				case '': 
					this.codrubro='Rubro Sin Clasificar';
					break;
				case '2':
					this.division_p = this.cdivision;
					axios.post('vue/ccp-bienestransportables.php?division='+this.division_p)
					.then(function(response)
					{
						app.grupos = response.data.grupos;
					});
					break;
				case '3':
					this.division_p = this.cdivision;
					axios.post('vue/ccp-servicios.php?division='+this.division_p)
					.then(function(response)
					{
						app.grupos = response.data.grupos;
					});
					break;
				default:
					this.codrubro='Rubro con clasificacion fuera de rango';
					break;
			}
		},
		buscarclases: function()
		{
			switch (this.clasificador)
			{
				case '': 
					this.codrubro='Rubro Sin Clasificar';
					break;
				case '2':
					this.grupo_p = this.cgrupo;
					axios.post('vue/ccp-bienestransportables.php?grupo='+this.grupo_p)
					.then(function(response)
					{
						app.clases = response.data.clases;
					});
					break;
				case '3':
					this.grupo_p = this.cgrupo;
					axios.post('vue/ccp-servicios.php?grupo='+this.grupo_p)
					.then(function(response)
					{
						app.clases = response.data.clases;
					});
					break;
				default:
					this.codrubro='Rubro con clasificacion fuera de rango';
					break;
			}
		},
		buscarsubclases: function()
		{
			switch (this.clasificador)
			{
				case '': 
					this.codrubro='Rubro Sin Clasificar';
					break;
				case '2':
				{
					var codbuscador='';
					var nivbuscador='';
					if (this.cclase!='')
					{
						codbuscador=this.cclase;
						nivbuscador='4';
					}
					else if (this.cgrupo!='')
					{
						codbuscador=this.cgrupo;
						nivbuscador='3';
					}
					else if (this.cdivision!='')
					{
						codbuscador=this.cdivision;
						nivbuscador='2';
					}
					else if (this.cseccion!='')
					{
						codbuscador=this.cseccion;
						nivbuscador='1';
					}
					var keywordsubclase = this.toFormData(this.searchsubclase);
					axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=subclaseb&seccion='+codbuscador + '&nivel='+nivbuscador,keywordsubclase)
					.then(function(response)
					{
						app.subClases = response.data.subClases;
					});
				}break;
				case '3':
				{
					var codbuscador='';
					var nivbuscador='';
					if (this.cclase!='')
					{
						codbuscador=this.cclase;
						nivbuscador='4';
					}
					else if (this.cgrupo!='')
					{
						codbuscador=this.cgrupo;
						nivbuscador='3';
					}
					else if (this.cdivision!='')
					{
						codbuscador=this.cdivision;
						nivbuscador='2';
					}
					else if (this.cseccion!='')
					{
						codbuscador=this.cseccion;
						nivbuscador='1';
					}
					var keywordsubclase = this.toFormData(this.searchsubclase);
					axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=subclases&seccion='+codbuscador + '&nivel='+nivbuscador,keywordsubclase)
					.then(function(response)
					{
						app.subClases = response.data.subClases;
					});
				}break;
				default:
					this.codrubro='Rubro con clasificacion fuera de rango';
					break;
			}
		},
		buscarfuentes: function()
		{
			axios.post('vue/ccp-fuentes-cuipo.php')
			.then(function(response)
			{
				app.results = response.data.codigos;
			});
		},
		buscarpoliticaspublicas: function()
		{
			axios.post('vue/ccp-politicapublica.php')
			.then(function(response)
			{
				app.resultspp = response.data.codigos;
			});
		},
		buscarvigencias: function()
		{
			axios.post('vue/ccp-vigenciadelgasto.php')
			.then(function(response)
			{
				app.vigenciasdeGastos = response.data.codigos;
			});
		},
		buscaractos: function()
		{
			axios.post('vue/presupuesto_ccp/ccp-adicionInversion.php?buscar=actos')
			.then(function(response)
			{
				app.actosAdministrativos = response.data.codigos;
				app.valorActoadministrativo = response.data.valorAdicion;
				
			});
		},
		buscarmetas: function()
		{
			axios.post('vue/presupuesto_ccp/ccp-adicionInversion.php?tablas=metas')
			.then(function(response)
			{
				app.infometas = response.data.codigos;
			});
		},
		buscarProyectos: function()
		{
			axios.post('vue/presupuesto_ccp/ccp-adicionInversion.php?tablas=proyectosexistentes')
			.then(function(response)
			{
				app.proyectos = response.data.codigos;
			});
		},
		
		buscarsubproductos: function()
		{
			var codbuscador='';
			var nivbuscador='';
			if (this.csubclase!='')
			{
				codbuscador=this.csubclase;
				nivbuscador='5';
			}
			else if (this.cclase!='')
			{
				codbuscador=this.cclase;
				nivbuscador='4';
			}
			else if (this.cgrupo!='')
			{
				codbuscador=this.cgrupo;
				nivbuscador='3';
			}
			else if (this.cdivision!='')
			{
				codbuscador=this.cdivision;
				nivbuscador='2';
			}
			else if (this.cseccion!='')
			{
				codbuscador=this.cseccion;
				nivbuscador='1';
			}
			var keywordsubproductos = this.toFormData(this.searchsubproductos);
			axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=subproducto&seccion='+codbuscador + '&nivel='+nivbuscador,keywordsubproductos)
			.then(
				(response)=>
				{
					app.subproductos = response.data.codigos;
				}
			);
		},
		searchMonitorPrograms: function()
		{
			var keywordProgram = app.toFormData(app.searchProgram);
			axios.post('vue/ccp-producto.php?action=searchProgram&sectorSearch='+this.sector_p, keywordProgram)
			.then(function(response)
			{
				app.programas_subprogramas = response.data.programas;
				if(response.data.codigos == ''){app.noMember = true;}
				else{app.noMember = false;}
			});
		},
		searchMonitor: async function()
		{
			var keyword = this.toFormData(this.search);
			await axios.post('vue/ccp-producto.php?action=searchSector', keyword)
			.then(
				(response)=>
				{
					this.sectores = response.data.codigos;
					if(response.data.codigos == ''){this.noMember = true;}
					else {this.noMember = false;}
				}
			);
		},
		searchMonitorProducts: function()
		{
			var keywordProduct = app.toFormData(app.searchProduct);
			axios.post('vue/ccp-producto.php?action=searchProduct&programSearch='+this.programa_p, keywordProduct)
			.then(function(response)
			{
				app.productos = response.data.productos;
				if(response.data.productos == ''){app.noMember = true;}
				else {app.noMember = false;}
			});
		},
		searchMonitorCuentasPresupuestales: function()// Buscar cuentas presupuestales
		{
			var keywordCuentaPresupuestal = app.toFormData(app.searchCuentaPresupuestal);
			axios.post('vue/ccp-producto.php?action=searchCuentaPresupuestal', keywordCuentaPresupuestal)
			.then(function(response)
			{
				app.cuentaspres = response.data.cuentaspresu;
				if(response.data.cuentaspresu == ''){app.noMember = true;}
				else {app.noMember = false;}
			});
		},
		searchMonitorfuentes: async function()
		{
			var keyword = this.toFormData(this.searchfuentes);
			await axios.post('vue/ccp-fuentes-cuipo.php?action=search', keyword)
			.then(function(response)
			{
				app.results = response.data.codigos;
				if(response.data.codigos == ''){app.noMember = true;}
				else {app.noMember = false;}
			});
		},
		searchMonitorpp: async function()
		{
			var keywordpp = this.toFormData(this.searchpoliticaspublicas);
			await axios.post('vue/ccp-politicapublica.php?action=search', keywordpp)
			.then(function(response)
			{
				app.resultspp = response.data.codigos;
				if(response.data.codigos == ''){app.noMember = true;}
				else {app.noMember = false;}
			});
		},
		toFormData: function(obj)
		{
			var form_data = new FormData();
			for(var key in obj)
			{
				form_data.append(key, obj[key]);
			}
			return form_data;
		},
		cargaunidadejecutora: function(cod,nom)
		{
			this.cunidadejecutora=cod;
			this.unidadejecutora=cod+' - '+nom;
			this.showModalUnidadEj = false;
			this.deshacer('8');
		},
		cargasector: function(cod,nom)
		{
			this.csector=cod;
			this.sector=cod+' - '+nom;
			this.showModal = false;
			this.deshacer('8');
		},
		cargaprograma: function(cod,nom,scod,snom)
		{
			this.cprograma=cod;
			this.programa=cod+" - "+nom;
			this.csubprograma=scod;
			this.subprograma=scod+" - "+snom;
			this.showModal2 = false;
			this.deshacer('9');
		},
		cargaproducto: function(cod,nom,pcod,pnom)
		{
			this.cproducto=cod;
			this.producto=cod+" - "+nom;
			this.cindicadorpro=pcod;
			this.indicadorpro=pcod+" - "+pnom;
			this.showModal3 = false;
		},
		deplegar: function()
		{
			switch (this.clasificador)
			{	case '1':
					this.tapheight1='61%';
					this.tapheight2='61%';
					this.tapheight3='61%';
					this.tabgroup2=2;
					this.showopcion1=true;
					this.showopcion2=false;
					this.showopcion2_3=false;
					break;
				case '2':
				case '3':
					this.tapheight1='52.5%';
					this.tapheight2='52.5%';
					this.tapheight3='52.5%';
					this.tabgroup2=3;
					this.showopcion1=false;
					this.showopcion2=false;
					this.showopcion2_3=true;
					break;
			}
		},
		deplegarIngresos: function()
		{
			switch (this.clasificador)
			{	case '1':
					this.tapheight1='61%';
					this.tapheight2='61%';
					this.tapheight3='61%';
					this.tabgroupIngresos=2;
					this.showopcion1=true;
					this.showopcion2=false;
					this.showopcion2_3=false;
					break;
				case '2':
				case '3':
					this.tapheight1='52.5%';
					this.tapheight2='52.5%';
					this.tapheight3='52.5%';
					this.tabgroupIngresos=3;
					this.showopcion1=false;
					this.showopcion2=false;
					this.showopcion2_3=true;
					break;
			}
		},
		CrearoEditar: function()
		{
			switch(this.adicionProyecto)
			{
				case '1': 
					this.showTable1 = true;
					this.showTable2 = false;
					this.showProyectos = false;
				break;

				case '2':
					this.showTable1 = false;
					this.showTable2 = true;
					this.showProyectos = true;
				break;
			}
		},
		cargacuenta: async function(cod,nom,tip)
		{
			if(tip == 'C')
			{
				if(this.codrubro!=cod)
				{
					this.codrubro=cod;
					this.nrubro=cod+" - "+nom;
					this.nombre_r=nom;
					this.showModal4 = false;
					this.deshabilitar_seccion = false;
					var codrubrorec =  this.codrubro.slice(0,-3);
					
					this.seccion=this.cseccion = '';
					if(codrubrorec == '2.3.2.02.01.' || codrubrorec == '2.3.5.01'){
											
						await axios.post('vue/ccp-bienestransportables.php')
							.then(function(response)
							{
								app.secciones = response.data.secciones;
							});
						for( i = 0; i <= (app.secciones.length-1); i++ ){
							if(app.codrubro.slice(14) ==  app.secciones[i][0]){
								app.cargaseccion(app.secciones[i][0], app.secciones[i][1]);
							}
							else if(app.codrubro.slice(10) ==  app.secciones[i][0])
							{
								app.cargaseccion(app.secciones[i][0], app.secciones[i][1]);
							}
						}
						this.deshabilitar_seccion = true;

					}else if(codrubrorec == '2.3.2.02.02.' || codrubrorec == '2.3.5.02'){

						await axios.post('vue/ccp-servicios.php')
							.then(function(response){
								app.secciones = response.data.secciones;
							});
						for( i = 0; i <= (app.secciones.length-1); i++ ){
							if(app.codrubro.slice(14) ==  app.secciones[i][0]){
								app.cargaseccion(app.secciones[i][0], app.secciones[i][1]);
							}else if(app.codrubro.slice(10) ==  app.secciones[i][0]){
								app.cargaseccion(app.secciones[i][0], app.secciones[i][1]);
							}
						}
						this.deshabilitar_seccion = true;

					}else{
					}
					this.buscarclasificador();
				}
				else{this.showModal4 = false;}
			}
		},
		cargaCuentaIngresos: function(cod,nom,tipo)
		{
			if(tipo == 'C')
			{
				this.rubroIngreso = cod + ' - ' + nom;
				this.codigoRubroIngreso = cod;
				this.showModalIngresos2 = false;
				this.buscarclasificadorIngresos();
			}
		},
		buscarclasificadorIngresos: async function()
		{
			await axios.post('vue/presupuesto_ccp/ccp-adicionInversion.php?buscar=clasificadores&cuenta='+this.codigoRubroIngreso)
			.then((response)=>
			{
				app.clasificadosIngresos = response.data.cuentaclasifi;
				if(this.clasificadosIngresos == '')
				{
					this.tabgroup2=1;
					this.tapheight1='69.5%';
					this.tapheight2='69.5%';
					this.tapheight3='69.5%';
					this.showopcionIngresos1=false;
					this.showopcionIngresos2=true;
					this.showopcionIngresos3=false;
				}
				else
				{
					this.deshacer('12');
				}
			});
		},
		desplegar: function()
		{
			switch (this.clasificadorIngresos)
			{	case '1':
					this.tabheight1='61%';
					this.tabheight2='61%';
					this.tabheight3='61%';
					this.tabgroup2=2;
					this.showopcionIngresos1=true;
					this.showopcionIngresos2=false;
					this.showopcionIngresos3=false;
					break;
				case '2':
				case '3':
					this.tabheight1='32.5%';
					this.tabheight2='32.5%';
					this.tabheight3='32.5%';
					this.tabgroup2=3;
					this.showopcionIngresos1=false;
					this.showopcionIngresos2=false;
					this.showopcionIngresos3=true;
					break;
			}
		},
		cargacodigocuin:function(ident,nitent,noment,codcuin)
		{
			if(this.identidad!=ident)
			{
				this.identidad=ident;
				this.nitentidad=nitent;
				this.codigocuin=codcuin;
				this.nomentidad=noment
				this.showModal11 = false;
			}
		},
		cargacodigocuinIngresos:function(ident,nitent,noment,codcuin)
		{
			if(this.identidadIngresos!=ident)
			{
				this.identidadIngresos=ident;
				this.nitentidadIngresos=nitent;
				this.codigocuinIngresos=codcuin;
				this.nomentidadIngrsos=noment
				this.showModalIngresos3 = false;
			}
		},
		cargaseccion: function(cod,nom)
		{
			if(this.cseccion!=cod)
			{
				this.cseccion=cod;
				this.seccion=cod+" - "+nom;
				this.showModal5 = false;
				this.deshacer('3');
			}
			else{this.showModal5 = false;}
		},
		cargaseccionIngresos: function(cod,nom)
		{
			if(this.cseccionIngresos!=cod)
			{
				this.cseccionIngresos=cod;
				this.seccionIngresos=cod+" - "+nom;
				this.showModalIngresos5 = false;
				this.deshacer('3');
			}
			else{this.showModal5 = false;}
		},
		cargadivision: function(cod,nom)
		{
			if(this.cdivision!=cod)
			{
				this.cdivision=cod;
				this.division=cod+" - "+nom;
				this.showModal6 = false;
				this.deshacer('4');
			}
			else{this.showModal6 = false;}
		},
		cargadivisionIngresos: function(cod,nom)
		{
			if(this.cdivisionIngresos!=cod)
			{
				this.cdivisionIngresos=cod;
				this.divisionIngresos=cod+" - "+nom;
				this.showModalIngresos6 = false;
				this.deshacer('4');
			}
			else{this.showModal6 = false;}
		},
		cargagrupo: function(cod,nom)
		{
			if(this.cgrupo!=cod)
			{
				this.cgrupo=cod;
				this.grupo=cod+" - "+nom;
				this.showModal7 = false;
				this.deshacer('5');
			}
			else{this.showModal7 = false;}
		},
		cargagrupoIngresos: function(cod,nom)
		{
			if(this.cgrupoIngresos!=cod)
			{
				this.cgrupoIngresos=cod;
				this.grupoIngresos=cod+" - "+nom;
				this.showModalIngresos7 = false;
				this.deshacer('5');
			}
			else{this.showModal7 = false;}
		},
		cargaclase: function(cod,nom)
		{
			if(this.cclase!=cod)
			{
				this.cclase=cod;
				this.clase=cod+" - "+nom;
				this.showModal8 = false;
				this.deshacer('6');
			}
			else{this.showModal8 = false;}
		},
		cargaclaseIngresos: function(cod,nom)
		{
			if(this.cclaseIngresos!=cod)
			{
				this.cclaseIngresos=cod;
				this.claseIngresos=cod+" - "+nom;
				this.showModalIngresos8 = false;
				this.deshacer('6');
			}
			else{this.showModalIngresos8 = false;}
		},
		cargasubclase: function(cod,nom)
		{
			if(this.csubclase!=cod)
			{
				this.csubclase=cod;
				this.subclase=cod+" - "+nom;
				if(this.clasificador=='2')
				{
					if(this.cseccion=='')
					{
						this.cseccion=cod.substr(0,1);
						axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=nombregrupo&grupo='+this.cseccion)
						.then((response)=>{this.seccion=this.cseccion+" - "+response.data.codigos[0][0];});
					}
					if(this.cdivision=='')
					{
						this.cdivision=cod.substr(0,2);
						axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=nombregrupo&grupo='+this.cdivision)
						.then((response)=>{this.division=this.cdivision+" - "+response.data.codigos[0][0];});
					}
					if(this.cgrupo=='')
					{
						this.cgrupo=cod.substr(0,3);
						axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=nombregrupo&grupo='+this.cgrupo)
						.then((response)=>{this.grupo=this.cgrupo+" - "+response.data.codigos[0][0];});
					}
					if(this.cclase=='')
					{
						this.cclase=cod.substr(0,4);
						axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=nombregrupo&grupo='+this.cclase)
						.then((response)=>{this.clase=this.cclase+" - "+response.data.codigos[0][0];});
					}
				}
				else
				{
					if(this.cseccion=='')
					{
						this.cseccion=cod.substr(0,1);
						axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=nombregrupos&grupo='+this.cseccion)
						.then((response)=>{this.seccion=this.cseccion+" - "+response.data.codigos[0][0];});
					}
					if(this.cdivision=='')
					{
						this.cdivision=cod.substr(0,2);
						axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=nombregrupos&grupo='+this.cdivision)
						.then((response)=>{this.division=this.cdivision+" - "+response.data.codigos[0][0];});
					}
					if(this.cgrupo=='')
					{
						this.cgrupo=cod.substr(0,3);
						axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=nombregrupos&grupo='+this.cgrupo)
						.then((response)=>{this.grupo=this.cgrupo+" - "+response.data.codigos[0][0];});
					}
					if(this.cclase=='')
					{
						this.cclase=cod.substr(0,4);
						axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=nombregrupos&grupo='+this.cclase)
						.then((response)=>{this.clase=this.cclase+" - "+response.data.codigos[0][0];});
					}
				}
				this.showModal9 = false;
				this.deshacer('7');
			}
			else{this.showModal9 = false;}
		},
		cargasubclaseIngresos: function(cod,nom)
		{
			if(this.csubclaseIngresos!=cod)
			{
				this.csubclaseIngresos=cod;
				this.subclaseIngresos=cod+" - "+nom;
				if(this.clasificadorIngresos=='2')
				{
					if(this.cseccionIngresos=='')
					{
						this.cseccionIngresos=cod.substr(0,1);
						axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=nombregrupo&grupo='+this.cseccion)
						.then((response)=>{this.seccion=this.cseccion+" - "+response.data.codigos[0][0];});
					}
					if(this.cdivisionIngresos=='')
					{
						this.cdivisionIngresos=cod.substr(0,2);
						axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=nombregrupo&grupo='+this.cdivision)
						.then((response)=>{this.division=this.cdivision+" - "+response.data.codigos[0][0];});
					}
					if(this.cgrupoIngresos=='')
					{
						this.cgrupoIngresos=cod.substr(0,3);
						axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=nombregrupo&grupo='+this.cgrupo)
						.then((response)=>{this.grupo=this.cgrupo+" - "+response.data.codigos[0][0];});
					}
					if(this.cclaseIngresos=='')
					{
						this.cclase=cod.substr(0,4);
						axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=nombregrupo&grupo='+this.cclase)
						.then((response)=>{this.clase=this.cclase+" - "+response.data.codigos[0][0];});
					}
				}
				else
				{
					if(this.cseccionIngresos=='')
					{
						this.cseccionIngresos=cod.substr(0,1);
						axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=nombregrupos&grupo='+this.cseccion)
						.then((response)=>{this.seccion=this.cseccion+" - "+response.data.codigos[0][0];});
					}
					if(this.cdivisionIngresos=='')
					{
						this.cdivisionIngresos=cod.substr(0,2);
						axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=nombregrupos&grupo='+this.cdivision)
						.then((response)=>{this.division=this.cdivision+" - "+response.data.codigos[0][0];});
					}
					if(this.cgrupoIngresos=='')
					{
						this.cgrupoIngresos=cod.substr(0,3);
						axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=nombregrupos&grupo='+this.cgrupo)
						.then((response)=>{this.grupo=this.cgrupo+" - "+response.data.codigos[0][0];});
					}
					if(this.cclaseIngresos=='')
					{
						this.cclase=cod.substr(0,4);
						axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=nombregrupos&grupo='+this.cclase)
						.then((response)=>{this.clase=this.cclase+" - "+response.data.codigos[0][0];});
					}
				}
				this.showModalIngresos9 = false;
				this.deshacer('7');
			}
			else{this.showModalIngresos9 = false;}
		},
		cargafuente: function(cod,nom)
		{
			this.cfuentef=cod;
			this.fuentef=cod+" - "+nom;
			this.showModal10 = false;
		},
		cargaFuenteIngresos: function(cod,nom)
		{
			this.codigoFuenteIngreso=cod;
			this.fuenteIngreso=cod+" - "+nom;
			this.showModalIngresos1 = false;
		},
		cargapp: function(cod,nom)
		{
			this.codigoPoliticaPublica = cod;
			this.nPoliticaPublica = cod + " - " + nom;
			this.showModal14 = false;
		},
		cargapoliticaIngresos: function(cod,nom)
		{
			this.codigoPoliticaPublicaIngresos = cod;
			this.nPoliticaPublicaIngresos = cod + " - " + nom;
			this.showModalIngresos4 = false;
		},
		cargaProyectosExistentes: function(id,nom,descripcion,unidadejecutora,codigo)
		{
			this.buscarProyectosProductos(id,unidadejecutora);
			this.proyecto = codigo + " - " + nom;
			this.cProyecto = codigo;
			this.codigo = codigo;
			this.nombre = nom;
			this.descripcion = descripcion;
			this.showModal15 = false;
		},
		buscarProyectosProductos: function(id,unidadejecutora)
		{	
			axios.post('vue/presupuesto_ccp/ccp-adicionInversion.php?buscar=proyectosProductos&id=' + id + '&ejecutora=' + unidadejecutora)
			.then(function(response)
			{
				//console.log(response.data);
				app.codigosProyectosProductos = response.data.codigos;
				app.nombresProyectosProductos = response.data.nombres;
				//console.log(response.data.presupuesto);
				app.presupuestoGastos = response.data.presupuesto;
				//console.log(app.presupuestoGastos);
			});	
			this.sector = this.codigosProyectosProductos[0][0] + " - " + this.nombresProyectosProductos[0][0];
			this.programa = this.codigosProyectosProductos[0][1] + " - " + this.nombresProyectosProductos[0][1];
			this.subprograma = this.codigosProyectosProductos[0][2] + " - " + this.nombresProyectosProductos[0][2];
			this.unidadejecutora = unidadejecutora + " - " + this.nombresProyectosProductos[0][3];

			for (let i = 0; i < this.codigosProyectosProductos.length; i++) 
			{
				this.selectProductosExistentes = [];

				this.csector = this.codigosProyectosProductos[i][0];
				this.cprograma = this.codigosProyectosProductos[i][1];
				this.csubprograma = this.codigosProyectosProductos[i][2];
				this.producto = this.codigosProyectosProductos[i][3] + " - " + this.nombresProyectosProductos[i][4];
				this.cproducto = this.codigosProyectosProductos[i][3];
				this.indicadorpro = this.codigosProyectosProductos[i][4] + " - " + this.nombresProyectosProductos[i][5];
				this.cindicadorpro = this.codigosProyectosProductos[i][4];

				var varauxia=[this.cproducto,this.producto,this.cindicadorpro,this.indicadorpro,this.csector,this.cprograma,this.csubprograma,this.contador];
				this.valoridentproducto[this.contador]=0;
				this.codigoidentproducto[this.contador]=this.cindicadorpro;
				this.nombreidentproducto[this.contador]=this.indicadorpro;
				this.selectProductosExistentes.push(varauxia);
				this.idProductos=this.selectProductosExistentes;
				this.cindicadorpro=this.indicadorpro=this.cproducto=this.producto='';
				this.sectordobleclick='';
				this.programadobleclick= '';
				this.contador++;
			}
			
			for (let j = 0; j < this.presupuestoGastos.length; j++) 
			{
				var fuente = this.presupuestoGastos[j][0];
				var meta = this.presupuestoGastos[j][1];
				var rubro = this.presupuestoGastos[j][2] + " - " + this.presupuestoGastos[j][10];
				var indicador = this.presupuestoGastos[j][3] + " - " + this.presupuestoGastos[j][11];
				var politicas = this.presupuestoGastos[j][4];
				var vigencia = this.presupuestoGastos[j][5];
				var medioPago = this.presupuestoGastos[j][6];
				var clasificacion = this.presupuestoGastos[j][7];
				var valor;
				switch (this.presupuestoGastos[j][7]) 
				{
					case '0':
							clasificacion = "Sin clasificador";
						break;
					case '1':
						clasificacion = "Clasificador CUIN";
					break;
					case '2':
						clasificacion = "Clasificador BIENES TRANSPORTABLES";
					break;					
					case '3':
						clasificacion = "Clasificador SERVICIOS";
					break;					
				}

				if(medioPago == 'CSF')
				{
					valor = this.presupuestoGastos[j][8];
				}
				else
				{
					valor = this.presupuestoGastos[j][9];
				}

				var mostrar = [fuente,meta,medioPago,rubro,indicador,politicas,vigencia,clasificacion,valor];

				this.selectPresupuestoGastos.push(mostrar);

				this.codigoidentproducto[this.contador]=this.cindicadorpro;
				this.nombreidentproducto[this.contador]=this.indicadorpro;
				this.valorproyecto = Number(this.valorproyecto) + Number(valor);
				
			}
			
		},
		cargametas: function(id,cod,nom)
		{
			this.cmetaf=id;
			this.metaf=cod+" - "+nom;
			this.showModal13 = false;
		},
		cargasubproducto: function(cod,nom)
		{
			this.csubproducto=cod;
			this.subproducto=cod+" - "+nom;
			if(this.cseccion=='')
			{
				this.cseccion=cod.substr(0,1);
				axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=nombregrupo&grupo='+this.cseccion)
				.then((response)=>{this.seccion=this.cseccion+" - "+response.data.codigos[0][0];});
			}
			if(this.cdivision=='')
			{
				this.cdivision=cod.substr(0,2);
				axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=nombregrupo&grupo='+this.cdivision)
				.then((response)=>{this.division=this.cdivision+" - "+response.data.codigos[0][0];});
			}
			if(this.cgrupo=='')
			{
				this.cgrupo=cod.substr(0,3);
				axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=nombregrupo&grupo='+this.cgrupo)
				.then((response)=>{this.grupo=this.cgrupo+" - "+response.data.codigos[0][0];});
			}
			if(this.cclase=='')
			{
				this.cclase=cod.substr(0,4);
				axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=nombregrupo&grupo='+this.cclase)
				.then((response)=>{this.clase=this.cclase+" - "+response.data.codigos[0][0];});
			}
			if(this.csubclase=='')
			{
				this.csubclase=cod.substr(0,5);
				axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=nombregrupo&grupo='+this.csubclase)
				.then((response)=>{this.subclase=this.csubclase+" - "+response.data.codigos[0][0];});
			}
			this.showModal12 = false;
		},
		cargasubproductoIngresos: function(cod,nom)
		{
			this.csubproductoIngresos=cod;
			this.subproductoIngresos=cod+" - "+nom;
			if(this.cseccionIngresos=='')
			{
				this.cseccionIngresos=cod.substr(0,1);
				axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=nombregrupo&grupo='+this.cseccion)
				.then((response)=>{this.seccion=this.cseccion+" - "+response.data.codigos[0][0];});
			}
			if(this.cdivisionIngresos=='')
			{
				this.cdivisionIngresos=cod.substr(0,2);
				axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=nombregrupo&grupo='+this.cdivision)
				.then((response)=>{this.division=this.cdivision+" - "+response.data.codigos[0][0];});
			}
			if(this.cgrupoIngresos=='')
			{
				this.cgrupoIngresos=cod.substr(0,3);
				axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=nombregrupo&grupo='+this.cgrupo)
				.then((response)=>{this.grupo=this.cgrupo+" - "+response.data.codigos[0][0];});
			}
			if(this.cclaseIngresos=='')
			{
				this.cclaseIngresos=cod.substr(0,4);
				axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=nombregrupo&grupo='+this.cclase)
				.then((response)=>{this.clase=this.cclase+" - "+response.data.codigos[0][0];});
			}
			if(this.csubclaseIngresos=='')
			{
				this.csubclaseIngresos=cod.substr(0,5);
				axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=nombregrupo&grupo='+this.csubclase)
				.then((response)=>{this.subclase=this.csubclase+" - "+response.data.codigos[0][0];});
			}
			this.showModalIngresos10 = false;
		},
		agregarproducto: function()
		{
			var bandera01=0;
			if(this.selecproductosb.length>0)
			{
				for (const auxarray in this.selecproductosb)
				{
					var auxlong=`${this.selecproductosb[auxarray]}`;
					if(auxlong.includes(this.cindicadorpro)==true)
					{
						bandera01=1;
					}
				}
			}
			if(this.indicadorpro != '')
			{
				if(bandera01==0)
				{
					var varauxia=[this.cproducto,this.producto,this.cindicadorpro,this.indicadorpro,this.csector,this.cprograma,this.csubprograma,this.contador];
					var varauxib=[this.cproducto,this.cindicadorpro,this.csector,this.cprograma,this.csubprograma,this.contador];
					this.valoridentproducto[this.contador]=0;
					this.codigoidentproducto[this.contador]=this.cindicadorpro;
					this.nombreidentproducto[this.contador]=this.indicadorpro;
					this.selecproductosa.push(varauxia);
					this.selecproductosb.push(varauxib);
					this.idProductos=this.selecproductosa.concat(this.selectProductosExistentes);
					console.log(this.idProductos);
					this.cindicadorpro=this.indicadorpro=this.cproducto=this.producto='';
					this.sectordobleclick='';
					this.programadobleclick= '';
					this.contador++;
				}
				else
				{
					this.toggleMensaje();
					this.colortitulosmensaje='crimson';
					this.titulomensaje='Mensaje de Error';
					this.contenidomensaje='Producto duplicado';
				}
			}
			else
			{
				this.toggleMensaje();
				this.colortitulosmensaje='crimson';
				this.titulomensaje='Mensaje de Error';
				this.contenidomensaje='Falta seleccionar un producto para agregar';
			}
		},
		eliminaproducto: function(index)
		{
			this.selecproductosa.splice(index, 1);
			this.selecproductosb.splice(index, 1);
			if(this.selecproductosa.length==0){this.programadobleclick=this.sectordobleclick='colordobleclik';}
		},
		agregarcuenta: function()
		{
			var bandera01=0;
			if(this.selectbuscar.length>0)
			{
				for (const auxarray in this.selectbuscar)
				{
					var auxlong=`${this.selectbuscar[auxarray]}`;
					var auxbusq=this.cfuentef + '<->' + this.clasificador + '<->' + this.codrubro + '<->' + this.csubclase + '<->' +this.identproducto;
					if(auxlong.includes(auxbusq)==true)
					{
						bandera01=1;
					}
				}
			}
			if(this.fuentef!='')
			{
				if(this.mediopago!='')
				{
					if(this.seccion!='')
					{
						if(this.division!='')
						{
							if(this.grupo!='')
							{
								if(this.clase!='')
								{
									if(this.csubclase!='')
									{
										if(this.vigenciaGasto != '')
										{
											if(this.valorrubro > 0 )
											{
												if(!this.valorrubro.includes('.'))
												{
													if(bandera01==0)
													{
														
														var tempidpriducto = this.identproducto;
														var codigoidt=this.codigoidentproducto[tempidpriducto];
														var nombreidt=this.nombreidentproducto[tempidpriducto];
														var unionaux = this.cfuentef + '<->' + this.clasificador + '<->' + this.codrubro + '<->' + this.csubclase + '<->' + tempidpriducto;
														this.tabgroup2=3;
														this.valoridentproducto[tempidpriducto]=Number(this.valoridentproducto[tempidpriducto]) + Number(this.valorrubro);
														this.valorproyecto = Number(this.valorproyecto) + Number(this.valorrubro);
														var varauxia=[this.clasificador,this.nrubro,this.subclase,this.valorrubro,this.fuentef,this.mediopago, this.subproducto,tempidpriducto,nombreidt,this.metaf,this.nPoliticaPublica,this.vigenciaGasto];
														var varauxib=[this.codrubro,this.clasificador,this.cseccion,this.cdivision,this.cgrupo,this.cclase,this.csubclase, this.valorrubro,this.cfuentef,this.mediopago,this.csubproducto,tempidpriducto,codigoidt,this.cmetaf,this.codigoPoliticaPublica,this.vigenciaGasto];
														var buscaraux=[unionaux];
														this.selectcuetasa.push(varauxia);
														this.selectcuetasb.push(varauxib);
														this.selectbuscar.push(unionaux);
														this.csubproducto=this.subproducto=this.cseccion=this.cdivision=this.cgrupo=this.cclase=this.csubclase= this.seccion=this.division=this.grupo=this.clase=this.subclase=this.valorrubro=this.nrubro=this.codrubro=''; this.clasificador=0;
														this.showopcion2_3 = false;
													}
													else
													{
														this.toggleMensaje();
														this.colortitulosmensaje='crimson';
														this.titulomensaje='Mensaje de Error';
														this.contenidomensaje='Rubro duplicado';
													}
												}
												else
												{
													this.parpadeovalorrubro='parpadea';
													this.toggleMensaje();
													this.colortitulosmensaje='crimson';
													this.titulomensaje='Mensaje de Error';
													this.contenidomensaje='No puede ingresar el valor en decimales!';
												}
											}
											else
											{
												this.parpadeovalorrubro='parpadea';
												this.opcionmensaje='4';
												this.toggleMensaje();
												this.colortitulosmensaje='crimson';
												this.titulomensaje='Mensaje de Error';
												this.contenidomensaje='Falta ingresar el valor para poder agregar';
											}
										}
										else
										{
											this.parpadeomediopago='parpadea'
											this.toggleMensaje();
											this.colortitulosmensaje='crimson';
											this.titulomensaje='Mensaje de Error';
											this.contenidomensaje='Falta ingresar la vigencia de gasto';
										}
											
									}
									else
									{
										this.subclasedobleclick='parpadea colordobleclik';
										this.toggleMensaje();
										this.colortitulosmensaje='crimson';
										this.titulomensaje='Mensaje de Error';
										this.contenidomensaje='Falta ingresar la Subclase para poder agregar';
									}
								}
								else
								{
									this.clasedobleclick='parpadea colordobleclik';
									this.toggleMensaje();
									this.colortitulosmensaje='crimson';
									this.titulomensaje='Mensaje de Error';
									this.contenidomensaje='Falta ingresar una Clase para poder agregar';
								}
							}
							else
							{
								this.grupodobleclick='parpadea colordobleclik';
								this.toggleMensaje();
								this.colortitulosmensaje='crimson';
								this.titulomensaje='Mensaje de Error';
								this.contenidomensaje='Falta ingresar un Grupo para poder agregar';
							}
						}
						else
						{
							this.divisiondobleclick='parpadea colordobleclik';
							this.toggleMensaje();
							this.colortitulosmensaje='crimson';
							this.titulomensaje='Mensaje de Error';
							this.contenidomensaje='Falta ingresar Divisi\xf3n para poder agregar';
						}
					}
					else
					{
						this.secciondobleclick='parpadea colordobleclik';
						this.toggleMensaje();
						this.colortitulosmensaje='crimson';
						this.titulomensaje='Mensaje de Error';
						this.contenidomensaje='Falta ingresar Secci\xf3n para poder agregar';
					}
				}
				else
				{
					this.parpadeomediopago='parpadea'
					this.toggleMensaje();
					this.colortitulosmensaje='crimson';
					this.titulomensaje='Mensaje de Error';
					this.contenidomensaje='Falta ingresar el Medio de Pago';
				}
			}
			else
			{
				this.fuentedobleclick='parpadea colordobleclik';
				this.toggleMensaje();
				this.colortitulosmensaje='crimson';
				this.titulomensaje='Mensaje de Error';
				this.contenidomensaje='Falta ingresar la Fuente para poder agregar';
			}
		},
		agregarcuentaIngresos: function()
		{
			var bandera01=0;
			
			if(this.fuenteIngreso!='')
			{
				if(this.seccionIngresos!='')
				{
					if(this.divisionIngresos!='')
					{
						if(this.grupoIngresos!='')
						{
							if(this.claseIngresos!='')
							{
								if(this.csubclaseIngresos!='')
								{
									if(this.valorrubroIngresos > 0 )
									{
										if(!this.valorrubroIngresos.includes('.'))
										{
											if(bandera01==0)
											{
												this.tabgroupIngresos=3;
												this.tabgroupIngresos=3;

												this.valorproyecto = Number(this.valorproyecto) + Number(this.valorrubroIngresos);

												var varauxia=[this.clasificadorIngresos,this.rubroIngreso,this.subclaseIngresos,this.valorrubroIngresos,this.fuenteIngreso,this.subproductoIngresos,this.nPoliticaPublicaIngresos,this.vigenciaGastoIngresos];

												var varauxib=[this.codigoRubroIngreso,this.clasificadorIngresos,this.cseccionIngresos,this.cdivisionIngresos,this.cgrupoIngresos,this.cclaseIngresos,this.csubclaseIngresos, this.valorrubroIngresos,this.codigoFuenteIngreso,this.csubproductoIngresos,this.codigoPoliticaPublicaIngresos,this.vigenciaGastoIngresos];
		
												this.selectcuetasaIngresos.push(varauxia);
												this.selectcuetasbIngresos.push(varauxib);
												
												this.csubproductoIngresos=this.subproductoIngresos=this.cseccionIngresos=this.cdivisionIngresos=this.cgrupoIngresos=this.cclaseIngresos=this.csubclaseIngresos= this.seccionIngresos=this.divisionIngresos=this.grupoIngresos=this.claseIngresos=this.subclaseIngresos=this.valorrubroIngresos=this.rubroIngreso=this.codigoRubroIngreso=''; this.clasificadorIngresos=0;
											}
											else
											{
												this.toggleMensaje();
												this.colortitulosmensaje='crimson';
												this.titulomensaje='Mensaje de Error';
												this.contenidomensaje='Rubro duplicado';
											}
										}
										else
										{
											this.parpadeovalorrubro='parpadea';
											this.toggleMensaje();
											this.colortitulosmensaje='crimson';
											this.titulomensaje='Mensaje de Error';
											this.contenidomensaje='No puede ingresar el valor en decimales!';
										}
									}
									else
									{
										this.parpadeovalorrubro='parpadea';
										this.opcionmensaje='4';
										this.toggleMensaje();
										this.colortitulosmensaje='crimson';
										this.titulomensaje='Mensaje de Error';
										this.contenidomensaje='Falta ingresar el valor para poder agregar';
									}
										
								}
								else
								{
									this.subclasedobleclick='parpadea colordobleclik';
									this.toggleMensaje();
									this.colortitulosmensaje='crimson';
									this.titulomensaje='Mensaje de Error';
									this.contenidomensaje='Falta ingresar la Subclase para poder agregar';
								}
							}
							else
							{
								this.clasedobleclick='parpadea colordobleclik';
								this.toggleMensaje();
								this.colortitulosmensaje='crimson';
								this.titulomensaje='Mensaje de Error';
								this.contenidomensaje='Falta ingresar una Clase para poder agregar';
							}
						}
						else
						{
							this.grupodobleclick='parpadea colordobleclik';
							this.toggleMensaje();
							this.colortitulosmensaje='crimson';
							this.titulomensaje='Mensaje de Error';
							this.contenidomensaje='Falta ingresar un Grupo para poder agregar';
						}
					}
					else
					{
						this.divisiondobleclick='parpadea colordobleclik';
						this.toggleMensaje();
						this.colortitulosmensaje='crimson';
						this.titulomensaje='Mensaje de Error';
						this.contenidomensaje='Falta ingresar Divisi\xf3n para poder agregar';
					}
				}
				else
				{
					this.secciondobleclick='parpadea colordobleclik';
					this.toggleMensaje();
					this.colortitulosmensaje='crimson';
					this.titulomensaje='Mensaje de Error';
					this.contenidomensaje='Falta ingresar Secci\xf3n para poder agregar';
				}
				
			}
			else
			{
				this.fuentedobleclick='parpadea colordobleclik';
				this.toggleMensaje();
				this.colortitulosmensaje='crimson';
				this.titulomensaje='Mensaje de Error';
				this.contenidomensaje='Falta ingresar la Fuente para poder agregar';
			}
		},
		eliminacuentas: function(index,valor,idenproducto)
		{
			this.valoridentproducto[idenproducto]=Number(this.valoridentproducto[idenproducto]) - Number(valor);
			this.valorproyecto = Number(this.valorproyecto) - Number(valor);
			this.valorproyecto = Number(this.valorproyecto)
			this.selectcuetasa.splice(index, 1);
			this.selectcuetasb.splice(index, 1);
		},
		eliminacuentasIngresos: function(index,valor,idenproducto)
		{
			this.valorproyecto = Number(this.valorproyecto) - Number(valor);
			this.valorproyecto = Number(this.valorproyecto)

			this.selectcuetasaIngresos.splice(index, 1);
			this.selectcuetasbIngresos.splice(index, 1);
		},
		agregarcuenta1:function()
		{
			var bandera01=0;
			if(this.selectcuetasc.length>0)
			{
				for (const auxarray in this.selectbuscar1)
				{
					var auxlong=`${this.selectbuscar1[auxarray]}`;
					var auxbusq=this.cfuentef + '<->' + this.codigocuin + '<->' + this.identproducto.slice(0,9);
					if(auxlong.includes(auxbusq)==true)
					{
						bandera01=1;
					}
				}
			}
			if(this.cfuentef!='')
			{
				if(this.mediopago!='')
				{
					if(this.identidad!='')
					{
						if(this.valorcuin>0)
						{
							if(this.vigenciaGasto != '')
							{
								if(!this.valorcuin.includes('.'))
								{
									if(bandera01==0)
									{
										this.tabgroup2=2;
										var tempidpriducto = this.identproducto;
										var codigoidt=this.codigoidentproducto[tempidpriducto];
										var nombreidt=this.nombreidentproducto[tempidpriducto];
										var unionaux = this.cfuentef + '<->' + this.codigocuin + '<->' + tempidpriducto;
										this.valoridentproducto[tempidpriducto]=Number(this.valoridentproducto[tempidpriducto]) + Number(this.valorcuin);
										this.valorproyecto = Number(this.valorproyecto) + Number(this.valorcuin);
										var varauxia=[this.identidad,this.nitentidad,this.nomentidad,this.codigocuin,this.valorcuin,this.fuentef,this.mediopago, this.codrubro,tempidpriducto,nombreidt,this.metaf,this.nPoliticaPublica,this.vigenciaGasto];
										var varauxib=[this.codrubro,this.identidad,this.nitentidad,this.codigocuin,this.valorcuin,this.cfuentef,this.mediopago, tempidpriducto,codigoidt,this.cmetaf,this.codigoPoliticaPublica,this.vigenciaGasto];
										this.selectcuetasc.push(varauxia);
										this.selectcuetasd.push(varauxib);
										this.identidad=this.nitentidad=this.codigocuin=this.nomentidad=this.valorcuin=this.nrubro=this.codrubro='';
										this.clasificador=0;
									}
									else
									{
										this.toggleMensaje();
										this.colortitulosmensaje='crimson';
										this.titulomensaje='Mensaje de Error';
										this.contenidomensaje='Rubro duplicado';
									}
								}
								else
								{
									this.toggleMensaje();
									this.colortitulosmensaje='crimson';
									this.titulomensaje='Mensaje de Error';
									this.contenidomensaje='No puede ingresar el valor en decimales!';
								}
							}
							else
							{
								this.toggleMensaje();
								this.colortitulosmensaje='crimson';
								this.titulomensaje='Mensaje de Error';
								this.contenidomensaje='Falta ingresar la vigencia para poder agregar';
							}
							
						}
						else
						{
							this.opcionmensaje='4';
							this.toggleMensaje();
							this.colortitulosmensaje='crimson';
							this.titulomensaje='Mensaje de Error';
							this.contenidomensaje='Falta ingresar el valor para poder agregar';
						}
					}
					else
					{
						this.toggleMensaje();
						this.colortitulosmensaje='crimson';
						this.titulomensaje='Mensaje de Error';
						this.contenidomensaje='Falta ingresar la Entidad para poder agregar';
					}
				}
				else
				{
					this.toggleMensaje();
					this.colortitulosmensaje='crimson';
					this.titulomensaje='Mensaje de Error';
					this.contenidomensaje='Falta ingresar el Medio de Pago para poder agregar';
				}
			}
			else
			{
				this.toggleMensaje();
				this.colortitulosmensaje='crimson';
				this.titulomensaje='Mensaje de Error';
				this.contenidomensaje='Falta ingresar Fuente para poder agregar';
			}
		},
		agregarcuentaIngresos1:function()
		{
			var bandera01=0;

			if(this.codigoFuenteIngreso!='')
			{
				if(this.identidadIngresos!='')
				{
					if(this.valorcuinIngresos>0)
					{
						
						if(!this.valorcuinIngresos.includes('.'))
						{
							if(bandera01==0)
							{
								this.tabgroupIngresos=2;
								this.tabgroupIngresos=2;
								this.valorproyecto = Number(this.valorproyecto) + Number(this.valorcuin);
								
								var varauxia=[this.identidadIngresos,this.nitentidadIngresos,this.nomentidadIngrsos,this.codigocuinIngresos,this.valorcuinIngresos,this.fuenteIngreso,this.rubroIngreso,this.nPoliticaPublicaIngresos,this.vigenciaGastoIngresos];

								var varauxib=[this.codigoRubroIngreso,this.identidadIngresos,this.nitentidadIngresos,this.codigocuinIngresos,this.valorcuinIngresos,this.codigoFuenteIngreso,this.codigoPoliticaPublicaIngresos,this.vigenciaGastoIngresos];

								this.selectcuetascIngresos.push(varauxia);
								this.selectcuetasdIngresos.push(varauxib);
								
								this.identidadIngresos=this.nitentidadIngresos=this.codigocuinIngresos=this.nomentidadIngrsos=this.valorcuinIngresos=this.rubroIngreso=this.codigoRubroIngreso=this.nPoliticaPublicaIngresos=this.codigoPoliticaPublicaIngresos=this.vigenciaGastoIngresos='';
								this.clasificadorIngresos=0;
							}
							else
							{
								this.toggleMensaje();
								this.colortitulosmensaje='crimson';
								this.titulomensaje='Mensaje de Error';
								this.contenidomensaje='Rubro duplicado';
							}
						}
						else
						{
							this.toggleMensaje();
							this.colortitulosmensaje='crimson';
							this.titulomensaje='Mensaje de Error';
							this.contenidomensaje='No puede ingresar el valor en decimales!';
						}
					}
					else
					{
						this.opcionmensaje='4';
						this.toggleMensaje();
						this.colortitulosmensaje='crimson';
						this.titulomensaje='Mensaje de Error';
						this.contenidomensaje='Falta ingresar el valor para poder agregar';
					}
				}
				else
				{
					this.toggleMensaje();
					this.colortitulosmensaje='crimson';
					this.titulomensaje='Mensaje de Error';
					this.contenidomensaje='Falta ingresar la Entidad para poder agregar';
				}
			}
			else
			{
				this.toggleMensaje();
				this.colortitulosmensaje='crimson';
				this.titulomensaje='Mensaje de Error';
				this.contenidomensaje='Falta ingresar Fuente para poder agregar';
			}
		},
		eliminacuentaIngresos1:function(index,valor)
		{
			this.valorproyecto = Number(this.valorproyecto) - Number(valor);
			this.selectcuetascIngresos.splice(index, 1);
			this.selectcuetasdIngresos.splice(index, 1);
		},
		eliminacuenta1:function(index,valor,idenproducto)
		{
			this.valoridentproducto[idenproducto]=Number(this.valoridentproducto[idenproducto]) - Number(valor);
			this.valorproyecto = Number(this.valorproyecto) - Number(valor);
			this.selectcuetasc.splice(index, 1);
			this.selectcuetasd.splice(index, 1);
		},
		agregarcuenta2:function()
		{
			var bandera01=0;
			if(this.selectcuetasf.length>0)
			{
				for (const auxarray in this.selectbuscar2)
				{
					var auxlong=`${this.selectbuscar2[auxarray]}`;
					var auxbusq=this.cfuentef + '<->' + this.codrubro + '<->' + this.identproducto;
					if(auxlong.includes(auxbusq)==true)
					{
						bandera01=1;
					}
				}
			}

			if(this.nomidentproducto!='-1' && this.nomidentproducto!='')
			{
				if(this.cfuentef!='')
				{
					if(this.mediopago)
					{
						if(this.valorsinclasifi!='')
						{	
							if(this.vigenciaGasto != '')
							{
								if(bandera01==0)
								{
									if(!this.valorsinclasifi.includes('.'))
									{
										this.tabgroup2=1;
										var tempidpriducto=this.identproducto;
										var codigoidt=this.codigoidentproducto[tempidpriducto];
										var nombreidt=this.nombreidentproducto[tempidpriducto];
										var unionaux = this.cfuentef + '<->' + this.codrubro + '<->' + tempidpriducto;
										this.valoridentproducto[tempidpriducto]=Number(this.valoridentproducto[tempidpriducto]) + Number(this.valorsinclasifi);
										this.valorproyecto = Number(this.valorproyecto) + Number(this.valorsinclasifi);
										var varauxia=[this.codrubro,this.nrubro,this.valorsinclasifi,this.cfuentef,this.mediopago,tempidpriducto,nombreidt,this.metaf,this.nPoliticaPublica,this.vigenciaGasto];
										var varauxib=[this.codrubro,this.valorsinclasifi,this.cfuentef,this.mediopago,tempidpriducto,codigoidt,this.cmetaf,this.codigoPoliticaPublica,this.vigenciaGasto];
										this.selectcuetase.push(varauxia);
										this.selectcuetasf.push(varauxib);
										this.selectbuscar2.push(unionaux);
										this.valorsinclasifi=this.nrubro=this.codrubro='';
										this.clasificador=0;
									}
									else
									{
										this.toggleMensaje();
										this.colortitulosmensaje='crimson';
										this.titulomensaje='Mensaje de Error';
										this.contenidomensaje='No puede ingresar el valor en decimales!';
									}
								}
								else
								{
									this.toggleMensaje();
									this.colortitulosmensaje='crimson';
									this.titulomensaje='Mensaje de Error';
									this.contenidomensaje='Rubro duplicado';
								}
							}
							else
							{
								this.toggleMensaje();
								this.colortitulosmensaje='crimson';
								this.titulomensaje='Mensaje de Error';
								this.contenidomensaje='Falta ingresar la vigencia para poder agregar';	
							}	
						}
						else
						{
							this.toggleMensaje();
							this.colortitulosmensaje='crimson';
							this.titulomensaje='Mensaje de Error';
							this.contenidomensaje='Falta ingresar el valor para poder agregar';
						}
					}
					else
					{
						this.toggleMensaje();
						this.colortitulosmensaje='crimson';
						this.titulomensaje='Mensaje de Error';
						this.contenidomensaje='Falta ingresar el medio de pago para poder agregar';
					}
				}
				else
				{
					this.toggleMensaje();
					this.colortitulosmensaje='crimson';
					this.titulomensaje='Mensaje de Error';
					this.contenidomensaje='Falta ingresar la Fuente para poder agregar';
				}
			}
			else
			{
				this.toggleMensaje();
				this.colortitulosmensaje='crimson';
				this.titulomensaje='Mensaje de Error';
				this.contenidomensaje='Falta ingresar el Indicador de Producto';
			}
		},
		agregarcuentaIngresos2:function()
		{
			var bandera01=0;

			if(this.fuenteIngreso!='')
			{
				
				if(this.valorsinclasifiIngresos!='')
				{
					
					if(bandera01==0)
					{
						if(!this.valorsinclasifi.includes('.'))
						{
							this.tabgroupIngresos=1;
							this.tabgroupIngresos=1;
							
							this.valorproyecto = Number(this.valorproyecto) + Number(this.valorsinclasifiIngresos);

							var varauxia=[this.codigoRubroIngreso,this.rubroIngreso,this.valorsinclasifiIngresos,this.fuenteIngreso,this.nPoliticaPublicaIngresos,this.vigenciaGastoIngresos];

							var varauxib=[this.codigoRubroIngreso,this.valorsinclasifiIngresos,this.codigoFuenteIngreso,this.codigoPoliticaPublicaIngresos,this.vigenciaGastoIngresos];

							this.selectcuetaseIngresos.push(varauxia);
							this.selectcuetasfIngresos.push(varauxib);
							
							this.valorsinclasifiIngresos=this.rubroIngreso=this.codigoRubroIngreso=this.fuenteIngreso=this.codigoFuenteIngreso=this.nPoliticaPublicaIngresos=this.codigoPoliticaPublicaIngresos=this.vigenciaGastoIngresos='';
							this.clasificadorIngresos=0;
						}
						else
						{
							this.toggleMensaje();
							this.colortitulosmensaje='crimson';
							this.titulomensaje='Mensaje de Error';
							this.contenidomensaje='No puede ingresar el valor en decimales!';
						}
					}
					else
					{
						this.toggleMensaje();
						this.colortitulosmensaje='crimson';
						this.titulomensaje='Mensaje de Error';
						this.contenidomensaje='Rubro duplicado';
					}
						
				}
				else
				{
					this.toggleMensaje();
					this.colortitulosmensaje='crimson';
					this.titulomensaje='Mensaje de Error';
					this.contenidomensaje='Falta ingresar el valor para poder agregar';
				}
			}
			else
			{
				this.toggleMensaje();
				this.colortitulosmensaje='crimson';
				this.titulomensaje='Mensaje de Error';
				this.contenidomensaje='Falta ingresar la Fuente para poder agregar';
			}
			
		},
		eliminacuenta2:function(index,valor,idenproducto)
		{
			this.valoridentproducto[idenproducto]=Number(this.valoridentproducto[idenproducto]) - Number(valor);
			this.valorproyecto = Number(this.valorproyecto) - Number(valor);
			this.selectcuetase.splice(index, 1);
			this.selectcuetasf.splice(index, 1);
		},
		eliminacuentaIngresos2:function(index,valor)
		{
			this.valorproyecto = Number(this.valorproyecto) - Number(valor);
			this.selectcuetaseIngresos.splice(index, 1);
			this.selectcuetasfIngresos.splice(index, 1);
		},
		MostrarPresupuesto: function()
		{
			//codigo,rubro,fuente,meta,mediopago,vigenciagasto,politicapublica,producto/servicio,valor
			var gastos = [];
			var ingresos = [];

			this.nombre = this.nombre.replace(/,/g, "");
			
			//Gastos
			for (let i = 0; i < this.selectcuetase.length; i++) 
			{
				var rubro = '';
				rubro = this.selectcuetase[i][1].split(' - ');

				var indicadorProducto = '';
				indicadorProducto = this.selectcuetase[i][6].split(' - ');

				this.valorTotalGastos = parseInt(this.valorTotalGastos) + parseInt(this.selectcuetase[i][2]);
				gastos = [this.codigo,this.cunidadejecutora,this.nombre,this.vigencia,rubro[0],this.selectcuetase[i][3],this.selectcuetase[i][9],this.selectcuetase[i][8],this.selectcuetase[i][7],this.selectcuetase[i][4],'',this.selectcuetase[i][2], indicadorProducto[0]];	
				this.presupuestoTotalGastos.push(gastos);
			}			
			
			for (let i = 0; i < this.selectcuetasc.length; i++) 
			{
				var rubro = '';
				rubro = this.selectcuetasc[i][7].split(' - ');

				var indicadorProducto = '';
				indicadorProducto = this.selectcuetasc[i][8].split(' - ');

				this.valorTotalGastos = parseInt(this.valorTotalGastos) + parseInt(this.selectcuetasc[i][4]);
				gastos=[this.codigo,this.cunidadejecutora,this.nombre,this.vigencia,rubro[0],this.selectcuetasc[i][5],this.selectcuetasc[i][12],this.selectcuetasc[i][11],this.selectcuetasc[i][10],this.selectcuetasc[i][6],this.selectcuetasc[i][3],this.selectcuetasc[i][4]];
				this.presupuestoTotalGastos.push(gastos);
			}

			for (let i = 0; i < this.selectcuetasa.length; i++) 
			{
				var rubro = '';
				rubro = this.selectcuetasa[i][1].split(' - ');

				var indicadorProducto = '';
				indicadorProducto = this.selectcuetasa[i][8].split(' - ');

				var productoServicio = '';
				productoServicio = this.selectcuetasa[i][2].split(' - ');
				
				var fuente = '';
				feunte = this.selectcuetasa[i][4].split(' - ');

				this.valorTotalGastos = parseInt(this.valorTotalGastos) + parseInt(this.selectcuetasa[i][3]);
				gastos=[this.codigo,this.cunidadejecutora,this.nombre,this.vigencia,rubro[0],feunte[0],this.selectcuetasa[i][11],this.selectcuetasa[i][10],this.selectcuetasa[i][9],this.selectcuetasa[i][5],productoServicio[0],this.selectcuetasa[i][3],indicadorProducto[0]];
				this.presupuestoTotalGastos.push(gastos);
			}


			//Ingresos
			for (let i = 0; i < this.selectcuetaseIngresos.length; i++) 
			{
				var rubro = '';
				rubro = this.selectcuetaseIngresos[i][1].split(' - ');

				var fuente = '';
				fuente = this.selectcuetaseIngresos[i][3].split(' - ');

				this.valorTotalIngresos = parseInt(this.valorTotalIngresos) + parseInt(this.selectcuetaseIngresos[i][2]);
				ingresos = [this.cunidadejecutora,this.vigencia,rubro[0],fuente[0],this.selectcuetaseIngresos[i][5],'',this.selectcuetaseIngresos[i][2]];	
				this.presupuestoTotalIngresos.push(ingresos);
			}
	
			for (let i = 0; i < this.selectcuetascIngresos.length; i++) 
			{
				var rubro = '';
				rubro = this.selectcuetascIngresos[i][6].split(' - ');

				var fuente = '';
				fuente = this.selectcuetascIngresos[i][5].split(' - ');

				this.valorTotalIngresos = parseInt(this.valorTotalIngresos) + parseInt(this.selectcuetascIngresos[i][4]);

				ingresos=[this.cunidadejecutora,this.vigencia,rubro[0],fuente[0],this.selectcuetascIngresos[i][8],this.selectcuetascIngresos[i][3],this.selectcuetascIngresos[i][4]];	
				this.presupuestoTotalIngresos.push(ingresos);
			}

			for (let i = 0; i < this.selectcuetasaIngresos.length; i++) 
			{

				var rubro = '';
				rubro = this.selectcuetasaIngresos[i][1].split(' - ');

				var fuente = '';
				fuente = this.selectcuetasaIngresos[i][4].split(' - ');

				this.valorTotalIngresos = parseInt(this.valorTotalIngresos) + parseInt(this.selectcuetasaIngresos[i][3]);
				ingresos=[this.cunidadejecutora,this.vigencia,rubro[0],fuente[0],this.selectcuetasaIngresos[i][7],this.selectcuetasaIngresos[i][2],this.selectcuetasaIngresos[i][3]];	
				this.presupuestoTotalIngresos.push(ingresos);
			}


			this.proyecto=this.cProyecto=this.codigo=this.nombre=this.valorproyecto=this.descripcion=this.sector=this.csector=this.programa=this.cprograma=this.subprograma=this.csubprograma=this.indicadorpro=this.cindicadorpro=this.producto=this.cproducto=this.identproducto=this.fuentef=this.cfuentef=this.metaf=this.cmetaf=this.mediopago=this.nrubro=this.codrubro=this.clasificador=this.nPoliticaPublica=this.vigenciaGasto=this.fuenteIngreso=this.rubroIngreso=this.clasificadorIngresos=this.nPoliticaPublicaIngresos=this.vigenciaGastoIngresos='';


			this.selectProductosExistentes=[];
			this.selecproductosa=[];
			this.cclasificados=[];
			this.selectPresupuestoGastos=[];
			this.selectcuetase=[];
			this.selectcuetasc=[];
			this.selectcuetasa=[];
			this.clasificadosIngresos=[];
			this.selectcuetaseIngresos=[];
			this.selectcuetascIngresos=[];
			this.tabgroupIngresos=1;
			this.nomidentproducto='';
		},
		deshacer: function(id)
		{
			switch (id)
			{
				case'0':
					this.codrubro=this.nrubro=this.valorrubro=this.cseccion=this.seccion=this.cdivision=this.division=this.cgrupo=this.grupo='';
					this.clasificador=this.cclase=this.clase=this.csubclase=this.subclase=this.csubproducto=this.subproducto='';
					break;
				case '1':
					this.clasificador=this.valorrubro=this.cseccion=this.seccion=this.cdivision=this.division=this.cgrupo=this.grupo='';
					this.cclase=this.clase=this.csubclase=this.subclase=this.csubproducto=this.subproducto='';
					break;
				case '2':
					this.valorrubro=this.cseccion=this.seccion=this.cdivision=this.division=this.cgrupo=this.grupo='';
					this.cclase=this.clase=this.csubclase=this.subclase=this.csubproducto=this.subproducto='';
					break;
				case '3':
					this.cdivision=this.division=this.cgrupo=this.grupo=this.cclase=this.clase=this.csubclase=this.subclase=this.valorrubro='';
					this.csubproducto=this.subproducto='';
					break;
				case '4':
					this.cgrupo=this.grupo=this.cclase=this.clase=this.csubclase=this.subclase=this.valorrubro=this.csubproducto=this.subproducto='';
					break;
				case '5':
					this.cclase=this.clase=this.csubclase=this.subclase=this.valorrubro=this.csubproducto=this.subproducto='';
					break;
				case '6':
					this.csubclase=this.subclase=this.valorrubro=this.csubproducto=this.subproducto='';
					break;
				case '7':
					this.valorrubro=this.csubproducto=this.subproducto='';
					break; 
				case '8':
					this.cproducto=this.producto=this.cindicadorpro=this.indicadorpro=this.programa=this.cprograma=this.subprograma=this.csubprograma='';
					break;
				case '9':
					this.cproducto=this.producto=this.cindicadorpro=this.indicadorpro='';
					break;
				case '10':
					this.codrubro=this.nrubro=this.clasificador='';
					break;
				case '11':
					this.clasificador=this.valorrubro=this.cdivision=this.division=this.cgrupo=this.grupo='';
					this.cclase=this.clase=this.csubclase=this.subclase='';
					break;
				case '12':
					this.valorrubro=this.cdivision=this.division=this.cgrupo=this.grupo='';
					this.cclase=this.clase=this.csubclase=this.subclase='';
					break;
			}
		},
		preguntaguardar: function()
		{
			this.toggleMensajeSN();
			this.colortitulosmensaje='darkgreen';
			this.titulomensaje='Almacenado en el Sitema';
			this.contenidomensaje='Desea guardar el Proyecto';
		},
		guardarglobal: async function()
		{
			await this.validarguardar();
			this.valida_presupuesto = 'SI';
			if(this.valida_proyecto == 'SI' && this.valida_presupuesto == 'SI')
			{
				//await this.conocerid();
				//var idnum= this.idproyecto;
				var formData = new FormData();

				formData.append("idunidadej", this.cunidadejecutora);
				formData.append("actoAdmin", this.actoAdministrativo);
				
				//guardar productos
				Object.keys(this.presupuestoTotalGastos).forEach(e => {formData.append(`infGastos[${e}]`, this.presupuestoTotalGastos[e])});
				Object.keys(this.presupuestoTotalIngresos).forEach(e => {formData.append(`infIngresos[${e}]`, this.presupuestoTotalIngresos[e])});
				
				//enviar todo

				axios.post('vue/presupuesto_ccp/ccp-adicionInversion.php?guardar=gglobal', formData).then((response)=>
				{
					//console.log(response.data);
				});
				//alert('aqui llega');
				this.toggleMensaje();
				this.colortitulosmensaje='darkgreen';
				this.titulomensaje='Almacenado en el Sitema';
				this.contenidomensaje='La informaci\xf3n de la adicion se almaceno con exito';
				setTimeout(()=>{location.reload()}, 3000)
			}
		},
		guardarglobal2: async function()
		{
			await this.validarguardar();
			this.valida_presupuesto = 'SI';
			if(this.valida_proyecto == 'SI' && this.valida_presupuesto == 'SI')
			{
				await this.conocerid();
				var idnum= this.idproyecto;
				this.guardarcabecera(idnum);
				this.guardarproductos(idnum);
				this.guardarcuin(idnum);
				this.guardarpresupuestob(idnum);
				this.guardarsinclasificador(idnum);
				this.toggleMensaje();
				this.colortitulosmensaje='darkgreen';
				this.titulomensaje='Almacenado en el Sitema';
				this.contenidomensaje='La informaci\xf3n del Proyecto No '+idnum+' se almaceno con exito';
				setTimeout(()=>{location.reload()}, 3000)
			}
		},
		conocerid: async function()
		{
			await axios.post('vue/ccp-adicionInversion.php?numid=si')
			.then((response)=>
			{
				this.idproyecto = response.data.numid;
			});
		},
		guardarcabecera: function(idnum)
		{
			//console.log(app.cunidadejecutora)
			var formData = new FormData();
			formData.append("idnum",idnum);
			formData.append("idunidadej", app.cunidadejecutora);
			formData.append("codigo", app.codigo);
			formData.append("vigencia", app.vigencia);
			formData.append("nombre", app.nombre);
			formData.append("descripcion", app.descripcion);
			formData.append("valortotal", app.valorproyecto);
			axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?guardar=cabecera', formData)
			.then();
		},
		guardarproductos: function(idnum)
		{
			var formData = new FormData();
			formData.append("idnum",idnum);
			Object.keys(this.selecproductosb).forEach(e => {formData.append(`infproyectos[${e}]`, this.selecproductosb[e])});
			Object.keys(this.valoridentproducto).forEach(e => {formData.append(`valproductos[${e}]`, this.valoridentproducto[e])});
			axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?guardar=productos', formData)
			.then();
		},
		guardarpresupuestob: function(idnum)
		{
			var formData = new FormData();
			formData.append("idnum",idnum);
			Object.keys(this.selectcuetasb).forEach(e => {formData.append(`infcuentasb[${e}]`, this.selectcuetasb[e])});
			axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?guardar=cuentasb', formData)
			.then();
		},
		guardarcuin: function(idnum)
		{
			var formData = new FormData();
			formData.append("idnum",idnum);
			Object.keys(this.selectcuetasd).forEach(e => {formData.append(`infcuentascuin[${e}]`, this.selectcuetasd[e])});
			axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?guardar=ccuentascuin', formData)
			.then();
		},
		guardarsinclasificador: function(idnum)
		{
			var formData = new FormData();
			formData.append("idnum",idnum);
			Object.keys(this.selectcuetasf).forEach(e => {formData.append(`infcuentassinclasificador[${e}]`, this.selectcuetasf[e])});
			axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?guardar=ccuentassinclasificador', formData)
			.then();
		},
		validarguardar: async function()
		{
			if(this.actoAdministrativo.trim()!='')
			{
				if(parseInt(this.valorTotalGastos) <= parseInt(this.valorActoAdmin))
				{
					if(parseInt(this.valorTotalIngresos) <= parseInt(this.valorActoAdmin))
					{
						if(this.presupuestoTotalGastos.length > 0 || this.presupuestoTotalIngresos.length > 0)
						{
							this.valida_proyecto = 'SI';
						}
						else
						{
							this.opcionmensaje='3';
							this.toggleMensaje();
							this.colortitulosmensaje='crimson';
							this.titulomensaje='Mensaje de Error';
							this.contenidomensaje='Falta agregar adic\xf3n para poder guardar';
						}
					}
					else
					{
						this.opcionmensaje='2';
						this.toggleMensaje();
						this.colortitulosmensaje='crimson';
						this.titulomensaje='Mensaje de Error';
						this.contenidomensaje='El valor total del ingreso supera el valor del acto administrativo';
					}
				}
				else
				{
					this.opcionmensaje='2';
					this.toggleMensaje();
					this.colortitulosmensaje='crimson';
					this.titulomensaje='Mensaje de Error';
					this.contenidomensaje='El valor total del gasto supera el valor del acto administrativo';
				}
			}
			else
			{
				this.opcionmensaje='1';
				this.toggleMensaje();
				this.colortitulosmensaje='crimson';
				this.titulomensaje='Mensaje de Error';
				this.contenidomensaje='Falta escoger el acto administrativo para poder guardar';
			}
			
			
		},
		validasubproducto: function(codigo)
		{
			if(codigo.length==7)
			{
				var formData = new FormData();
				var codbuscador='';
				var nivbuscador='';
				if (this.csubclase!='')
				{
					codbuscador=this.csubclase;
					nivbuscador='5';
				}
				else if (this.cclase!='')
				{
					codbuscador=this.cclase;
					nivbuscador='4';
				}
				else if (this.cgrupo!='')
				{
					codbuscador=this.cgrupo;
					nivbuscador='3';
				}
				else if (this.cdivision!='')
				{
					codbuscador=this.cdivision;
					nivbuscador='2';
				}
				else if (this.cseccion!='')
				{
					codbuscador=this.cseccion;
					nivbuscador='1';
				}
				formData.append("seccion",codbuscador);
				formData.append("nivel",nivbuscador);
				formData.append("codigo",codigo);
				axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=valsubproducto',formData)
				.then(
					(response)=>
					{
						if(response.data.codigos[0][0]!='')
						{
							this.csubproducto=codigo;
							this.subproducto=codigo+" - "+response.data.codigos[0][0];
							if(this.cseccion=='')
							{
								this.cseccion=codigo.substr(0,1);
								axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=nombregrupo&grupo='+this.cseccion)
								.then((response)=>{this.seccion=this.cseccion+" - "+response.data.codigos[0][0];});
							}
							if(this.cdivision=='')
							{
								this.cdivision=codigo.substr(0,2);
								axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=nombregrupo&grupo='+this.cdivision)
								.then((response)=>{this.division=this.cdivision+" - "+response.data.codigos[0][0];});
							}
							if(this.cgrupo=='')
							{
								this.cgrupo=codigo.substr(0,3);
								axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=nombregrupo&grupo='+this.cgrupo)
								.then((response)=>{this.grupo=this.cgrupo+" - "+response.data.codigos[0][0];});
							}
							if(this.cclase=='')
							{
								this.cclase=codigo.substr(0,4);
								axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=nombregrupo&grupo='+this.cclase)
								.then((response)=>{this.clase=this.cclase+" - "+response.data.codigos[0][0];});
							}
							if(this.csubclase)
							{
								this.csubclase=codigo.substr(0,5);
								axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=nombregrupo&grupo='+this.csubclase)
								.then((response)=>{this.subclase=this.csubclase+" - "+response.data.codigos[0][0];});
							}
						}
					}
				);
			}
		},
		validasubclase: function(codigo)
		{
			if(codigo.length==5)
			{
				var formData = new FormData();
				var codbuscador='';
				var nivbuscador='';
				if (this.cclase!='')
				{
					codbuscador=this.cclase;
					nivbuscador='4';
				}
				else if (this.cgrupo!='')
				{
					codbuscador=this.cgrupo;
					nivbuscador='3';
				}
				else if (this.cdivision!='')
				{
					codbuscador=this.cdivision;
					nivbuscador='2';
				}
				else if (this.cseccion!='')
				{
					codbuscador=this.cseccion;
					nivbuscador='1';
				}
				formData.append("seccion",codbuscador);
				formData.append("nivel",nivbuscador);
				formData.append("codigo",codigo);
				if(this.clasificador=='2')
				{
					axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=valsubclaseb',formData)
					.then(
						(response)=>
						{
							if(response.data.codigos[0][0]!='')
							{
								this.csubclase=codigo;
								this.subclase=codigo+" - "+response.data.codigos[0][0];
								if(this.cseccion=='')
								{
									this.cseccion=codigo.substr(0,1);
									axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=nombregrupo&grupo='+this.cseccion)
									.then((response)=>{this.seccion=this.cseccion+" - "+response.data.codigos[0][0];});
								}
								if(this.cdivision=='')
								{
									this.cdivision=codigo.substr(0,2);
									axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=nombregrupo&grupo='+this.cdivision)
									.then((response)=>{this.division=this.cdivision+" - "+response.data.codigos[0][0];});
								}
								if(this.cgrupo=='')
								{
									this.cgrupo=codigo.substr(0,3);
									axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=nombregrupo&grupo='+this.cgrupo)
									.then((response)=>{this.grupo=this.cgrupo+" - "+response.data.codigos[0][0];});
								}
								if(this.cclase=='')
								{
									this.cclase=codigo.substr(0,4);
									axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=nombregrupo&grupo='+this.cclase)
									.then((response)=>{this.clase=this.cclase+" - "+response.data.codigos[0][0];});
								}
							}
						}
					);
				}
				else
				{
					axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=valsubclases',formData)
					.then(
						(response)=>
						{
							if(response.data.codigos[0][0]!='')
							{
								this.csubclase=codigo;
								this.subclase=codigo+" - "+response.data.codigos[0][0];
								if(this.cseccion=='')
								{
									this.cseccion=codigo.substr(0,1);
									axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=nombregrupos&grupo='+this.cseccion)
									.then((response)=>{this.seccion=this.cseccion+" - "+response.data.codigos[0][0];});
								}
								if(this.cdivision=='')
								{
									this.cdivision=codigo.substr(0,2);
									axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=nombregrupos&grupo='+this.cdivision)
									.then((response)=>{this.division=this.cdivision+" - "+response.data.codigos[0][0];});
								}
								if(this.cgrupo=='')
								{
									this.cgrupo=codigo.substr(0,3);
									axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=nombregrupos&grupo='+this.cgrupo)
									.then((response)=>{this.grupo=this.cgrupo+" - "+response.data.codigos[0][0];});
								}
								if(this.cclase=='')
								{
									this.cclase=codigo.substr(0,4);
									axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=nombregrupos&grupo='+this.cclase)
									.then((response)=>{this.clase=this.cclase+" - "+response.data.codigos[0][0];});
								}
							}
						}
					);
				}
			}
		},
		validaindicadorproducto:function(codigo)
		{
			var bandera1=0;
			if(this.selecproductosa.length!=0)
			{
				if(codigo.length>=4)
				{
					if(codigo.substr(0,4) == this.cprograma)
					{
						bandera1=0;
					}
					else 
					{
						bandera1=1;
						this.toggleMensaje();
						this.colortitulosmensaje='crimson';
						this.titulomensaje='Mensaje de Error';
						this.contenidomensaje='Todos los productos deben ser del mismo Sector y Programa';
					}
				}
			}
			if(codigo.length == 9 && bandera1 == 0)
			{
				
				var formData = new FormData();
				formData.append("codigo",codigo);
				axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=valindicproducto',formData)
				.then(
					(response)=>
					{
						if(response.data.codigos[0][0]!='')
						{
							this.cindicadorpro = codigo;
							this.indicadorpro = codigo +" - " + response.data.codigos[0][0];
							this.cproducto = response.data.codigos[0][1];
							this.producto = response.data.codigos[0][1] + " - " + response.data.codigos[0][2];
							this.cprograma = codigo.substr(0,4);
							this.csector = codigo.substr(0,2);
							if(this.cprograma!='')
							{
								axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=valprograma&programa='+this.cprograma)
								.then(
									(response)=>
									{
										this.programa = this.cprograma + " - "+response.data.programas[0][0];
										this.csubprograma=response.data.programas[0][1];
										this.subprograma=this.csubprograma + " - " + response.data.programas[0][2];
									}
								);
							}
							if(this.csector!='')
							{
								axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=valsector&sector='+this.csector)
								.then(
									(response)=>
									{
										this.sector = this.csector + " - "+response.data.sectores[0][0];
									}
								);
							}
						}
					}
				);
			}
		},
		valorproductoxx:function(valor)
		{
			console.log(this.valoridentproducto);
		},

		buscarValorActoAdmin:function()
		{
			var actoAdmin = this.actoAdministrativo;
			this.valorActoAdmin = this.valorActoadministrativo[actoAdmin];
		},
	},
});