<?php
	const MODULO_ADMINISTRACION = [
		"id"=>0,
		"orden"=>11,
		"nombre"=>"Adminstración",
		"img" => "modulo_administracion.png",
		"descripcion" => "Centralice la gestión general de la entidad, con acceso a la creación de usuarios y gestión de permisos.",
		"estado"=>1,
		"menu"=>[
			[
				"nombre"=>"Sistema",
				"orden"=>1,
				"estado"=>1,
				"opciones"=>[
					[
						"nombre"=>"Perfiles",
						"comando"=>"AD01",
						"orden"=>1,
						"estado"=>1,
						"ruta"=>"administracion/sistema/perfiles/buscar",
					],
					[
						"nombre"=>"Usuarios",
						"comando"=>"AD02",
						"orden"=>2,
						"estado"=>1,
						"ruta"=>"administracion/sistema/usuarios/buscar",
					],
					[
						"nombre"=>"Cambiar Contraseña",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"adm-cambiacontra",
					],
					[
						"nombre"=>"Usuarios en el Sistema",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"",
					],
					[
						"nombre"=>"Editar Menu",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"adm-organizarMenus",
					],
					[
						"nombre"=>"nom_opcion",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"",
					],
				]
			],
			[
				"nombre"=>"Recursos",
				"orden"=>2,
				"estado"=>1,
				"opciones"=>[
					[
						"nombre"=>"Firmas pdf",
						"comando"=>"AD03",
						"orden"=>1,
						"estado"=>1,
						"ruta"=>"administracion/recursos/firmas/buscar",
					],
					[
						"nombre"=>"Iniciar Año",
						"comando"=>"AD04",
						"orden"=>2,
						"estado"=>1,
						"ruta"=>"adm-iniciage",
					],
					[
						"nombre"=>"Bloqueo año",
						"comando"=>"AD05",
						"orden"=>3,
						"estado"=>1,
						"ruta"=>"adm-bloqueoanio",
					],
					[
						"nombre"=>"Vigencias Usuarios",
						"comando"=>"AD14",
						"orden"=>4,
						"estado"=>1,
						"ruta"=>"adm-bloqueos",
					],
					[
						"nombre"=>"Alertas Copia Seguridad",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"adm-alertascopia",
					],
					[
						"nombre"=>"Activar Caja General",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"",
					],
					[
						"nombre"=>"Cierre Anual",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"",
					],
					[
						"nombre"=>"Nivel PUC",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"",
					],
					[
						"nombre"=>"Parametros PDF",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"",
					],
					[
						"nombre"=>"Agregar Ayudas",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"",
					],
				]
			],
			[
				"nombre"=>"Herramientas",
				"orden"=>3,
				"estado"=>1,
				"opciones"=>[
					[
						"nombre"=>"Comparar Comprobantes Teso-Presu",
						"comando"=>"",
						"orden"=>1,
						"estado"=>1,
						"ruta"=>"adm-comparacomprobantes-presu",
					],
					[
						"nombre"=>"Compara comp teso-presu",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"adm-comparacomprobantes-presu",
					],
					[
						"nombre"=>"Restaurar Copia Seguridad",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"adm-restore",
					],
					[
						"nombre"=>"Copias de Seguridad",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"adm-backups",
					],
					[
						"nombre"=>"Consola SQL",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"",
					],
					[
						"nombre"=>"Configurar interfaz",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"adm-interfaz",
					],
					[
						"nombre"=>"Configurar Menus",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"adm-inmenus",
					],
					[
						"nombre"=>"Comparar Bases de Datos",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"adm-combases",
					],
					[
						"nombre"=>"Comparar Comprobantes Teso-Cont",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"adm-comparacomprobantes-cont",
					],
					[
						"nombre"=>"Compara comp teso-Cont",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"adm-comparacomprobantes-cont",
					],
					[
						"nombre"=>"Comparar Saldos presu-presu",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"adm-comparavalorcomprobantes",
					],
				]
			],
			[
				"nombre"=>"Reportes",
				"orden"=>4,
				"estado"=>1,
				"opciones"=>[
					[
						"nombre"=>"Auditoria",
						"comando"=>"",
						"orden"=>1,
						"estado"=>1,
						"ruta"=>"administracion/reportes/auditoria",
					],
					[
						"nombre"=>"Registros Repetidos",
						"comando"=>"SIA",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"ayuda.html",
					],
					[
						"nombre"=>"Consecutivo no Utilizado",
						"comando"=>"SIB",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"ayuda.html",
					],
				]
			],
			[
				"nombre"=>"Informes",
				"orden"=>5,
				"estado"=>0,
				"opciones"=>[
					/* [
						"nombre"=>"Registros Repetidos",
						"comando"=>"AD31",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"ayuda.html",
					],
					[
						"nombre"=>"Auditoria",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"administracion/reportes/auditoria",
					],
					[
						"nombre"=>"Consecutivo no Utilizado",
						"comando"=>"AD32",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"ayuda.html",
					], */
				]
			]
		]
	];

	const MODULO_CONTABILIDAD = [
		"id"=>1,
		"orden"=>1,
		"nombre"=>"Contabilidad",
		"img" => "modulo_contabilidad.png",
		"descripcion" => "Lleve el control detallado de los ingresos, gastos, activos y pasivos de la entidad; clasificados en cuentas bajo normas contables, con reportes claros que garantizan transparencia y eficiencia en la gestión financiera.",
		"estado"=>1,
		"menu"=>[
			[
				"nombre"=>"Recursos",
				"orden"=>1,
				"estado"=>1,
				"opciones"=>[
					[
						"nombre"=>"Catalogo de cuentas NICSP",
						"comando"=>"CAA",
						"orden"=>1,
						"estado"=>1,
						"ruta"=>"contabilidad/recursos/catalogo-cuentas/buscar",
					],
					[
						"nombre"=>"Terceros",
						"comando"=>"CAA",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"cont-buscaterceros",
					],
					[
						"nombre"=>"Centro Costos",
						"comando"=>"CAB",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"cont-buscacentrocosto",
					],
					[
						"nombre"=>"Tipo Comprobantes",
						"comando"=>"CAC",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"cont-buscatipodoc",
					],
					[
						"nombre"=>"Categorias Comprobantes",
						"comando"=>"CAD",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"cont-categorias",
					],
					[
						"nombre"=>"Catalogo de cuentas 2007",
						"comando"=>"CAE",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"cont-cuentas",
					],
					[
						"nombre"=>"Destino de Compra",
						"comando"=>"AAF",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"inve-buscadestinocompra",
					],
					[
						"nombre"=>"Unión Centro Costos y Presupuesto",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"cont-crearUnionCCySP",
					]
				],
			],
			[
				"nombre"=>"Procesos",
				"orden"=>2,
				"estado"=>1,
				"opciones"=>[
					[
						"nombre"=>"Comprobantes",
						"comando"=>"CPA",
						"orden"=>1,
						"estado"=>1,
						"ruta"=>"contabilidad/procesos/comprobantes/buscar",
					],
					[
						"nombre"=>"Radicar destino de compra",
						"comando"=>"CPB",
						"orden"=>2,
						"estado"=>1,
						"ruta"=>"ccp-destinodecompra",
					],
					[
						"nombre"=>"Conciliacion Bancaria NICSP",
						"comando"=>"CPC",
						"orden"=>3,
						"estado"=>0,
						"ruta"=>"cont-conciliacionNuevo",
					],
					[
						"nombre"=>"Cierre de Resultados",
						"comando"=>"CPD",
						"orden"=>4,
						"estado"=>1,
						"ruta"=>"cont-cierreresultados.php",
					],
					[
						"nombre"=>"Cierre de Costos",
						"comando"=>"CPE",
						"orden"=>5,
						"estado"=>1,
						"ruta"=>"cont-cierrecostos",
					],
					[
						"nombre"=>"Cierre Predial y Bomberil",
						"comando"=>"CPF",
						"orden"=>6,
						"estado"=>1,
						"ruta"=>"cont-cierrepredial",
					],
					[
						"nombre"=>"Conciliacion Bancaria",
						"comando"=>"CPB",
						"orden"=>6,
						"estado"=>0,
						"ruta"=>"cont-conciliacion",
					]
				]
			],
			[
				"nombre"=>"Herramientas",
				"orden"=>3,
				"estado"=>1,
				"opciones"=>[
					[
						"nombre"=>"Estado Comprobantes",
						"comando"=>"CHA",
						"orden"=>1,
						"estado"=>1,
						"ruta"=>"cont-estadocomprobantes",
					],
					[
						"nombre"=>"Reflejar Documentos CCPET",
						"comando"=>"CHB",
						"orden"=>2,
						"estado"=>1,
						"ruta"=>"cont-reflejardocsccpet",
					],
					[
						"nombre"=>"Reflejar Documentos",
						"comando"=>"CHC",
						"orden"=>3,
						"estado"=>1,
						"ruta"=>"cont-reflejardocs",
					],
					[
						"nombre"=>"Nivel de cuentas",
						"comando"=>"CHD",
						"orden"=>4,
						"estado"=>1,
						"ruta"=>"cont-nivelcuentas",
					],
					[
						"nombre"=>"Reflejar Documentos CCPT",
						"comando"=>"CHB",
						"orden"=>2,
						"estado"=>0,
						"ruta"=>"cont-reflejardocsccpet",
					],
					[
						"nombre"=>"Parametros Cierre",
						"comando"=>"CHB",
						"orden"=>2,
						"estado"=>0,
						"ruta"=>"cont-parametroscierre",
					],
					[
						"nombre"=>"Parametros Cierre Costos",
						"comando"=>"CHC",
						"orden"=>2,
						"estado"=>0,
						"ruta"=>"cont-parametroscierrecostos",
					],
					[
						"nombre"=>"Parametros Cierre de Costos",
						"comando"=>"CHC",
						"orden"=>2,
						"estado"=>0,
						"ruta"=>"cont-parametroscierrecostos.php",
					],
					[
						"nombre"=>"Informacion Exogena",
						"comando"=>"CHD",
						"orden"=>2,
						"estado"=>0,
						"ruta"=>"cont-parametroscierrecostos",
					],
					[
						"nombre"=>"Cuentas Agregacion",
						"comando"=>"CHE",
						"orden"=>2,
						"estado"=>0,
						"ruta"=>"",
					],
					[
						"nombre"=>"Agregacion Entidades",
						"comando"=>"CHF",
						"orden"=>2,
						"estado"=>0,
						"ruta"=>"cont-cargaentidades",
					],
					[
						"nombre"=>"Importar Plan de Cuentas",
						"comando"=>"CHG",
						"orden"=>2,
						"estado"=>0,
						"ruta"=>"cont-importacuentas",
					],
					[
						"nombre"=>"Reflejar DocumentosCCPET",
						"comando"=>"",
						"orden"=>2,
						"estado"=>0,
						"ruta"=>"cont-reflejardocsccpet",
					],
					[
						"nombre"=>"Homologacion de Cuentas",
						"comando"=>"CHJ",
						"orden"=>2,
						"estado"=>0,
						"ruta"=>"cont-homologacioncuentas",
					],
					[
						"nombre"=>"Programación contable",
						"comando"=>"CHK",
						"orden"=>2,
						"estado"=>0,
						"ruta"=>"cont-programacioncontable",
					],
				]
			],
			[
				"nombre"=>"Reportes",
				"orden"=>4,
				"estado"=>1,
				"opciones"=>[
					[
						"nombre"=>"Balance de prueba NICSP",
						"comando"=>"CRA",
						"orden"=>1,
						"estado"=>1,
						"ruta"=>"cont-balancepruebanicsp",
					],
					[
						"nombre"=>"Auxiliares contabilidad",
						"comando"=>"CRB",
						"orden"=>2,
						"estado"=>1,
						"ruta"=>"cont-auxiliarescontabilidad",
					],
					[
						"nombre"=>"Informe Conciliacion",
						"comando"=>"CRC",
						"orden"=>3,
						"estado"=>1,
						"ruta"=>"cont-buscaconciliacion",
					],
					[
						"nombre"=>"Estados financieros",
						"comando"=>"CRD",
						"orden"=>4,
						"estado"=>1,
						//"ruta"=>"cont-estadosfinancieros",
						"ruta"=>"contabilidad/reportes/estados-financieros/menu"
					],
					[
						"nombre"=>"Libros Oficiales",
						"comando"=>"CRE",
						"orden"=>5,
						"estado"=>1,
						"ruta"=>"cont-librosoficiales",
					],
					[
						"nombre"=>"Balance de Prueba 2007",
						"comando"=>"CIA",
						"orden"=>5,
						"estado"=>0,
						"ruta"=>"cont-balanceprueba",
					],
					[
						"nombre"=>"Balance para Agregacion",
						"comando"=>"CIB",
						"orden"=>5,
						"estado"=>0,
						"ruta"=>"cont-balancepruebaconsolidara",
					],
					[
						"nombre"=>"Consolidar CHIP",
						"comando"=>"CIF",
						"orden"=>5,
						"estado"=>0,
						"ruta"=>"cont-gestioninformecgr",
					],
					[
						"nombre"=>"Informes Contraloria",
						"comando"=>"GIH",
						"orden"=>5,
						"estado"=>0,
						"ruta"=>"cont-contraloriadpto",
					],
					[
						"nombre"=>"Formatos Exogena Tesoreria",
						"comando"=>"TIC",
						"orden"=>5,
						"estado"=>0,
						"ruta"=>"teso-formatoexogena",
					],
					[
						"nombre"=>"Balance de Prueba",
						"comando"=>"CIA",
						"orden"=>5,
						"estado"=>0,
						"ruta"=>"cont-balanceprueba.php",
					],
					[
						"nombre"=>"Informes contables CGR",
						"comando"=>"CIF",
						"orden"=>5,
						"estado"=>0,
						"ruta"=>"cont-gestioninformecgr.php",
					],
					[
						"nombre"=>"Informe conciliacion Bancaria",
						"comando"=>"CIG",
						"orden"=>5,
						"estado"=>0,
						"ruta"=>"cont-buscaconciliacion.php",
					],
				]
			],
			[
				"nombre"=>"Informes",
				"orden"=>5,
				"estado"=>0,
			],
		],
	];

	const MODULO_GESTION_HUMANA = [
		"id"=>2,
		"orden"=>3,
		"nombre"=>
		"Gestion Humana",
		"img" => "modulo_gestion_humana.png",
		"descripcion" => "Optimice la administración del personal, desde la vinculación hasta la gestión del talento.",
		"estado"=>1,
		"menu"=>[
			[
				"nombre"=>"Recursos",
				"estado"=>1,
				"orden"=>1,
			],
			[
				"nombre"=>"Procesos",
				"estado"=>1,
				"orden"=>2,
				"opciones"=>[
					[
						"nombre"=>"Menu Nomina",
						"comando"=>"NPA",
						"orden"=>1,
						"estado"=>1,
						"ruta"=>"gestion-humana/procesos/nomina/menu",
					],
					[
						"nombre"=>"Menu Nomina hasta 2024",
						"comando"=>"",
						"orden"=>2,
						"estado"=>1,
						"ruta"=>"hum-menunomina_old",
					],
					[
						"nombre"=>"Contratos laborales",
						"comando"=>"NPB",
						"orden"=>3,
						"estado"=>1,
						"ruta"=>"gestion-humana/procesos/contratos/menu",
					],
				],
			],
			[
				"nombre"=>"Herramientas",
				"estado"=>1,
				"orden"=>3,
			],
			[
				"nombre"=>"Reportes",
				"estado"=>1,
				"orden"=>4,
			],
			[
				"nombre"=>"Informes",
				"estado"=>1,
				"orden"=>5,
				"opciones"=>[
					[
						"nombre"=>"Desprendible General Funcionario",
						"comando"=>"",
						"orden"=>1,
						"estado"=>1,
						"ruta"=>"gestion-humana/reportes/desprendible",
					],
					[
						"nombre"=>"Reporte nomina",
						"comando"=>"",
						"orden"=>2,
						"estado"=>1,
						//"ruta"=>"hum-reportenom",
						"ruta"=>"gestion-humana/reportes/reportes-nomina",
					],
					[
						"nombre"=>"Reporte Personal y Costos Nomina",
						"comando"=>"",
						"orden"=>3,
						"estado"=>1,
						"ruta"=>"hum-desprendibleglobal2",
					],
					[
						"nombre"=>"Reporte Nomina por Entidad",
						"comando"=>"",
						"orden"=>4,
						"estado"=>1,
						"ruta"=>"gestion-humana/reportes/nomina-entidad",
					],
					[
						"nombre"=>"Informe Personal y costos General",
						"comando"=>"",
						"orden"=>5,
						"estado"=>1,
						"ruta"=>"hum-reporteCostosGlobal.php",
					],
					[
						"nombre"=>"Reporte Descuentos de Nomina Globalizado",
						"comando"=>"",
						"orden"=>6,
						"estado"=>1,
						"ruta"=>"gestion-humana/reportes/reporte-descuentos-globalizado/reporte",
					],
				]
			],
		]
	];

	const MODULO_PRESUPUESTO = [
		"id"=>3,
		"orden"=>20,
		"nombre"=>"Presupuesto",
		"estado"=>0
	];

	const MODULO_TESORERIA = [
		"id"=>4,
		"orden"=>7,
		"nombre"=>"Tesoreria",
		"img" => "modulo_tesoreria.png",
		"descripcion" => "Gestione con seguridad y precisión el flujo de caja y los movimientos bancarios, garantizando liquidez y control financiero.",
		"estado"=>1,
		"menu"=>[
			[
				"nombre"=>"Recursos",
				"orden"=>2,
				"estado"=>1,
				"opciones"=>[
					[
						"nombre"=>"Menu de Ingresos",
						"comando"=>"TRA",
						"orden"=>1,
						"estado"=>1,
						"ruta"=>"teso-menuIngresos",
					],
					[
						"nombre"=>"Retenciones Pagos",
						"comando"=>"TRB",
						"orden"=>2,
						"estado"=>1,
						"ruta"=>"teso-retencionesPagoBuscar",
					],
					[
						"nombre"=>"Medios de Pago",
						"comando"=>"TAQ",
						"orden"=>2,
						"estado"=>0,
						"ruta"=>"teso-mediosdepagonew",
					],
					[
						"nombre"=>"Estatutos prediales",
						"comando"=>"",
						"orden"=>2,
						"estado"=>0,
						"ruta"=>"teso-ams-estatutos",
					],
					[
						"nombre"=>"Parametros predial",
						"comando"=>"",
						"orden"=>2,
						"estado"=>0,
						"ruta"=>"teso-ams-parametros",
					],
					[
						"nombre"=>"Notas Bancarias",
						"comando"=>"TDA",
						"orden"=>2,
						"estado"=>0,
						"ruta"=>"teso-buscagastosbancarios",
					],
					[
						"nombre"=>"Tercero Contribuyente",
						"comando"=>"TAE",
						"orden"=>2,
						"estado"=>0,
						"ruta"=>"teso-buscaterceros",
					],
					[
						"nombre"=>"Cuentas Bancarias",
						"comando"=>"TAF",
						"orden"=>2,
						"estado"=>0,
						"ruta"=>"teso-buscacuentasbancos",
					],
					[
						"nombre"=>"Chequeras",
						"comando"=>"TAG",
						"orden"=>2,
						"estado"=>0,
						"ruta"=>"teso-buscachequeras",
					],
					[
						"nombre"=>"Anulacion Cheques",
						"comando"=>"TAH",
						"orden"=>2,
						"estado"=>0,
						"ruta"=>"teso-buscaanularcheques",
					],
					[
						"nombre"=>"Sanciones",
						"comando"=>"TAI",
						"orden"=>2,
						"estado"=>0,
						"ruta"=>"teso-buscasanciones",
					],
					[
						"nombre"=>"Tasas de Interes",
						"comando"=>"TAJ",
						"orden"=>2,
						"estado"=>0,
						"ruta"=>"teso-buscatasasinteres",
					],
					[
						"nombre"=>"Descuento Incentivo",
						"comando"=>"TAK",
						"orden"=>2,
						"estado"=>0,
						"ruta"=>"teso-buscadescincentivos",
					],
					[
						"nombre"=>"Tarifas Predial",
						"comando"=>"TAL",
						"orden"=>2,
						"estado"=>0,
						"ruta"=>"teso-editatarifaspredial",
					],
					[
						"nombre"=>"Importar Codigos CIIU",
						"comando"=>"TAN",
						"orden"=>2,
						"estado"=>0,
						"ruta"=>"teso-importaciiu",
					],
					[
						"nombre"=>"Parametros Tesoreria",
						"comando"=>"TAO",
						"orden"=>2,
						"estado"=>0,
						"ruta"=>"teso-parametrosteso",
					],
					
				],
			],
			[
				"nombre"=>"Reportes",
				"orden"=>2,
				"estado"=>0,
				"opciones"=>[
				],
			],
			[
				"nombre"=>"Recaudo",
				"orden"=>3,
				"estado"=>1,
				"opciones"=>[
					[
						"nombre"=>"Liquidación Otros Tributos",
						"comando"=>"TBA",
						"orden"=>1,
						"estado"=>1,
						"ruta"=>"tesoreria/ingresos/otros-recaudos/buscar",
					],
					[
						"nombre"=>"Reversion Liquidación Otros Tributos",
						"comando"=>"",
						"orden"=>2,
						"estado"=>1,
						"ruta"=>"tesoreria/recaudos/reversion-otros-tributos/crear",
					],
					[
						"nombre"=>"Recibo de Caja",
						"comando"=>"TBB",
						"orden"=>3,
						"estado"=>1,
						"ruta"=>"teso-recibocaja",
					],
					[
						"nombre"=>"Anular Recibo de Caja",
						"comando"=>"TBC",
						"orden"=>4,
						"estado"=>1,
						"ruta"=>"teso-anularecibocaja",
					],
					[
						"nombre"=>"Liquidación Ingresos Internos",
						"comando"=>"TBD",
						"orden"=>5,
						"estado"=>1,
						/* "ruta"=>"teso-ingresosLiquidacionIngresosCrear", */
						"ruta"=>"tesoreria/liquidaciones/ingresos-internos/buscar",
					],
					[
						"nombre"=>"Recaudo Ingresos Internos",
						"comando"=>"TBE",
						"orden"=>6,
						"estado"=>1,
						"ruta"=>"tesoreria/recaudos/ingresos-internos/buscar",
					],
					[
						"nombre"=>"Liquidación Recaudo Transferencia",
						"comando"=>"TBF",
						"orden"=>7,
						"estado"=>1,
						"ruta"=>"tesoreria/liquidaciones/transferencia/buscar",
					],
					[
						"nombre"=>"Recaudo Transferencia",
						"comando"=>"TBG",
						"orden"=>8,
						"estado"=>0,
						"ruta"=>"tesoreria/recaudos/transferencia/buscar",
					],
					[
						"nombre"=>"Recaudo Transferencia SGR",
						"comando"=>"TBP",
						"orden"=>9,
						"estado"=>1,
						"ruta"=>"teso-recaudotransferenciasgr",
					],
					[
						"nombre"=>"Liquidación Bienes y Servicios",
						"comando"=>"TBN",
						"orden"=>10,
						"estado"=>1,
						"ruta"=>"teso-liquidabienesservicios",
					],
					[
						"nombre"=>"Recaudo Bienes y Servicios",
						"comando"=>"TBO",
						"orden"=>11,
						"estado"=>1,
						"ruta"=>"teso-ingresoBienesServicios",
					],
					[
						"nombre"=>"Recaudo por Clasificar",
						"comando"=>"TBH",
						"orden"=>12,
						"estado"=>1,
						"ruta"=>"teso-sinidentificar",
					],
					[
						"nombre"=>"Identificar Recaudo por Clasificar",
						"comando"=>"TBI",
						"orden"=>13,
						"estado"=>1,
						"ruta"=>"teso-identificar",
					],
					[
						"nombre"=>"Superavit",
						"comando"=>"TBJ",
						"orden"=>14,
						"estado"=>1,
						"ruta"=>"teso-superavit-ccpet",
					],
					[
						"nombre"=>"Reservas",
						"comando"=>"TBK",
						"orden"=>15,
						"estado"=>1,
						"ruta"=>"teso-reservas-ccpet",
					],
					[
						"nombre"=>"Devolucion por Comision",
						"comando"=>"TBL",
						"orden"=>16,
						"estado"=>1,
						"ruta"=>"teso-devolucion-comision-crear",
					],
					[
						"nombre"=>"Cierre Diario",
						"comando"=>"TBM",
						"orden"=>17,
						"estado"=>1,
						"ruta"=>"teso-cierrecaja",
					],

					//DESACTIVA
					[
						"nombre"=>"Reconocimiento de Ingresos Internos",
						"comando"=>"TBD",
						"orden"=>4,
						"estado"=>0,
						"ruta"=>"teso-ingresosLiquidacionIngresosCrear",
					],
					[
						"nombre"=>"Reconocimiento de Ingresos",
						"comando"=>"TIH",
						"orden"=>4,
						"estado"=>0,
						"ruta"=>"teso-ingresosLiquidacionIngresosCrear",
					],
					[
						"nombre"=>"Comprobante Ingresos Internos",
						"comando"=>"TBE",
						"orden"=>5,
						"estado"=>0,
						"ruta"=>"teso-ingresoInternoCrear",
					],
					[
						"nombre"=>"Comprobante Ingresos",
						"comando"=>"TIG",
						"orden"=>5,
						"estado"=>0,
						"ruta"=>"teso-ingresoInternoCrear",
					],
					[
						"nombre"=>"Reconocimiento Recaudo Transferencia",
						"comando"=>"TBF",
						"orden"=>6,
						"estado"=>0,
						"ruta"=>"tesoreria/liquidaciones/transferencia/buscar",
					],
					[
						"nombre"=>"Liquidacion de bienes y servicios",
						"comando"=>"TBN",
						"orden"=>14,
						"estado"=>0,
						"ruta"=>"teso-liquidabienesservicios",
					],
					[
						"nombre"=>"Ingreso de bienes y servicios",
						"comando"=>"TBO",
						"orden"=>15,
						"estado"=>0,
						"ruta"=>"teso-ingresoBienesServicios",
					],
					[
						"nombre"=>"Otros recaudos",
						"comando"=>"TBA",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"tesoreria/ingresos/otros-recaudos/buscar",
					],
					[
						"nombre"=>"Liquidar Predial",
						"comando"=>"TRA",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"teso-predial",
					],
					[
						"nombre"=>"Liquidación Bienes y Sevicios",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"teso-liquidabienesservicios",
					],
					[
						"nombre"=>"Ingresos Internos",
						"comando"=>"TRH",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"teso-ingresoInternoCrear",
					],
					[
						"nombre"=>"Anular Ingreso Interno",
						"comando"=>"TRI",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"teso-anulasinrecibocaja",
					],
					[
						"nombre"=>"Ingresos Sin Indentificar",
						"comando"=>"TRK",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"teso-sinidentificar",
					],
					[
						"nombre"=>"Liquidar Recaudo Transferencia",
						"comando"=>"TRL",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"teso-liquidacionRecaudoTransferencia",
					],
					[
						"nombre"=>"Ingreso Superavit Fiscal",
						"comando"=>"TRN",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"teso-superavit",
					],
					[
						"nombre"=>"Ingresos Serv Publ",
						"comando"=>"TRP",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"teso-sinrecibocajasp",
					],
					[
						"nombre"=>"Ingreso Reservas",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"teso-reservas",
					],
					[
						"nombre"=>"Liq Ingresos Serv Publ",
						"comando"=>"TRQ",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"teso-sinrecaudossp",
					],
					[
						"nombre"=>"Liquidacion Predial Manual",
						"comando"=>"TRS",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"teso-predial_manual",
					],
					[
						"nombre"=>"Anular Ingresos Serv Publicos",
						"comando"=>"TRR",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"teso-anulasinrecibocajasp",
					],
					
				]
			],
			[
				"nombre"=>"Pago",
				"orden"=>4,
				"estado"=>1,
				"opciones"=>[
					[
						"nombre"=>"Obligaciones CCPET",
						"comando"=>"TPA",
						"orden"=>1,
						"estado"=>1,
						"ruta"=>"teso-egreso-ccpet",
					],
					[
						"nombre"=>"Egresos CCPET",
						"comando"=>"TPB",
						"orden"=>2,
						"estado"=>1,
						"ruta"=>"teso-girarcheques-ccpet",
					],
					[
						"nombre"=>"Pago Recaudo Terceros",
						"comando"=>"TPC",
						"orden"=>3,
						"estado"=>1,
						//"ruta"=>"teso-pagoterceros",
						"ruta"=>"tesoreria/pagos/terceros/buscar",
					],
					[
						"nombre"=>"Pago Nomina",
						"comando"=>"TPD",
						"orden"=>4,
						"estado"=>1,
						"ruta"=>"tesoreria/pagos/nomina/menu",
					],
					[
						"nombre"=>"Notas DB y CR Bancos",
						"comando"=>"TPE",
						"orden"=>5,
						"estado"=>1,
						"ruta"=>"teso-notasbancarias_new",
					],
					[
						"nombre"=>"Egreso No Presupuestal",
						"comando"=>"TPF",
						"orden"=>6,
						"estado"=>1,
						"ruta"=>"teso-pagoterceros-vigant",
					],
					[
						"nombre"=>"Legalizaciones de Comision",
						"comando"=>"TPG",
						"orden"=>7,
						"estado"=>1,
						"ruta"=>"teso-creaLegalizacionComision",
					],
					[
						"nombre"=>"Devolución de Comisión",
						"comando"=>"TPH",
						"orden"=>8,
						"estado"=>1,
						"ruta"=>"teso-devolucion-comision-crear",
					],
					[
						"nombre"=>"Gestion Egreso Caja Menor",
						"comando"=>"TPI",
						"orden"=>9,
						"estado"=>1,
						"ruta"=>"teso-gestioncajamenor",
					],

					[
						"nombre"=>"Devolucióon decomision",
						"comando"=>"TPH",
						"orden"=>8,
						"estado"=>0,
						"ruta"=>"teso-devolucion-comision-crear",
					],
					[
						"nombre"=>"Devolucion de comision",
						"comando"=>"TPH",
						"orden"=>8,
						"estado"=>0,
						"ruta"=>"teso-devolucion-comision-crear",
					],
					[
						"nombre"=>"Devolución decomision",
						"comando"=>"TPH",
						"orden"=>8,
						"estado"=>0,
						"ruta"=>"teso-devolucion-comision-crear",
					],
					[
						"nombre"=>"Obligaciones",
						"comando"=>"TPA",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"teso-egreso-ccpet",
					],
					[
						"nombre"=>"Cuenta por pagar CCPET",
						"comando"=>"TPA",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"teso-egreso-ccpet",
					],
					[
						"nombre"=>"Egreso",
						"comando"=>"TPB",
						"orden"=>2,
						"estado"=>0,
						"ruta"=>"teso-girarcheques-ccpet",
					],
					[
						"nombre"=>"Egreso",
						"comando"=>"TPB",
						"orden"=>2,
						"estado"=>0,
						"ruta"=>"teso-girarcheques-ccpet",
					],
					[
						"nombre"=>"Egreso CCPET",
						"comando"=>"TPB",
						"orden"=>2,
						"estado"=>0,
						"ruta"=>"teso-girarcheques-ccpet",
					],
					[
						"nombre"=>"Otros Egreso",
						"comando"=>"TPB",
						"orden"=>2,
						"estado"=>0,
						"ruta"=>"",
					],
					[
						"nombre"=>"Otros Egresos",
						"comando"=>"TPB",
						"orden"=>2,
						"estado"=>0,
						"ruta"=>"",
					],
					[
						"nombre"=>"Nota DB y CR Bancos",
						"comando"=>"TPE",
						"orden"=>5,
						"estado"=>0,
						"ruta"=>"teso-notasbancarias_new",
					],
					[
						"nombre"=>"Cuentas por Pagar",
						"comando"=>"TPA",
						"orden"=>5,
						"estado"=>0,
						"ruta"=>"teso-egreso",
					],
				]
			],
			[
				"nombre"=>"Traslados",
				"orden"=>5,
				"estado"=>1,
				"opciones"=>[
					[
						"nombre"=>"Consignaciones",
						"comando"=>"TTA",
						"orden"=>1,
						"estado"=>1,
						"ruta"=>"tesoreria/traslados/consignaciones/buscar",
					],
					[
						"nombre"=>"Traslados Bancos",
						"comando"=>"TTB",
						"orden"=>2,
						"estado"=>1,
						"ruta"=>"teso-traslados",
					],
					[
						"nombre"=>"Traslado Bancos",
						"comando"=>"TTB",
						"orden"=>2,
						"estado"=>0,
						"ruta"=>"teso-traslados",
					]
				]
			],
			[
				"nombre"=>"Herramientas",
				"orden"=>6,
				"estado"=>1,
				"opciones"=>[
					[
						"nombre"=>"Certificados",
						"comando"=>"THA",
						"orden"=>1,
						"estado"=>1,
						"ruta"=>"teso-certificados",
					],
					[
						"nombre"=>"Declaracion de Retenciones",
						"comando"=>"THB",
						"orden"=>2,
						"estado"=>1,
						"ruta"=>"tesoreria/herramientas/declaracion-retenciones/menu",
					],
					[
						"nombre"=>"Relacion Fuente - Banco",
						"comando"=>"THC",
						"orden"=>3,
						"estado"=>1,
						"ruta"=>"teso-relacionCuentasBancariosFuentesCCPET",
					],
					[
						"nombre"=>"Recibos de Caja Masivos",
						"comando"=>"THD",
						"orden"=>4,
						"estado"=>1,
						"ruta"=>"teso-planosbusca",
					],
					[
						"nombre"=>"Cambio de Banco",
						"comando"=>"THE",
						"orden"=>5,
						"estado"=>1,
						"ruta"=>"teso-modificabancos",
					],
					[
						"nombre"=>"Imprimir Obligaciones",
						"comando"=>"THF",
						"orden"=>6,
						"estado"=>1,
						"ruta"=>"teso-imprimeObligaciones",
					],
					[
						"nombre"=>"Imprimir Egresos",
						"comando"=>"THG",
						"orden"=>7,
						"estado"=>1,
						"ruta"=>"teso-imprimeEgresos",
					],
					[
						"nombre"=>"Imprimir Egresos No Presupuestales",
						"comando"=>"THH",
						"orden"=>8,
						"estado"=>1,
						"ruta"=>"teso-imprimeOtrosEgresos",
					],
					[
						"nombre"=>"Notificacion de Embargo",
						"comando"=>"THI",
						"orden"=>9,
						"estado"=>1,
						"ruta"=>"teso-notificacion-embargo-crear",
					],
					[
						"nombre"=>"Imprimir Legalizaciones",
						"comando"=>"THJ",
						"orden"=>10,
						"estado"=>1,
						"ruta"=>"TesoImprimirLegalizaciones/buscar",
					],
					[
						"nombre"=>"Tasificar predial",
						"comando"=>"",
						"orden"=>10,
						"estado"=>0,
						"ruta"=>"teso-ams-tasificar",
					],
					[
						"nombre"=>"Importar Informacion IGAC",
						"comando"=>"",
						"orden"=>10,
						"estado"=>0,
						"ruta"=>"teso-ams-uploadigac",
					],
					[
						"nombre"=>"Generar Paz y Salvo",
						"comando"=>"THE",
						"orden"=>10,
						"estado"=>0,
						"ruta"=>"teso-pazysalvo",
					],
					[
						"nombre"=>"Conciliacion Ppto / Contabilidad",
						"comando"=>"THF",
						"orden"=>10,
						"estado"=>0,
						"ruta"=>"teso-conciliacionpptocon",
					],
					[
						"nombre"=>"Cambiar Bancos",
						"comando"=>"THI",
						"orden"=>10,
						"estado"=>0,
						"ruta"=>"teso-modificabancos",
					]
				]
			],
			[
				"nombre"=>"Predial",
				"orden"=>7,
				"estado"=>1,
				"opciones"=>[
					[
						"nombre"=>"Facturas Liquidación Predial",
						"comando"=>"TFA",
						"orden"=>1,
						"estado"=>1,
						"ruta"=>"teso-ams-facturapredials",
					],
					[
						"nombre"=>"Liquidación Predial",
						"comando"=>"TFB",
						"orden"=>2,
						"estado"=>1,
						"ruta"=>"teso-predial",
					],
					[
						"nombre"=>"Estados de Cuenta Predial",
						"comando"=>"TFC",
						"orden"=>3,
						"estado"=>1,
						"ruta"=>"teso-ams-estadocuentas",
					],
					[
						"nombre"=>"Generar Paz y Salvo Predial",
						"comando"=>"TFD",
						"orden"=>4,
						"estado"=>1,
						"ruta"=>"teso-paz-y-salvo",
					],
					[
						"nombre"=>"Gestion Cobro Predial Masivo",
						"comando"=>"TFE",
						"orden"=>5,
						"estado"=>1,
						"ruta"=>"teso-gestioncobropredial",
					],
					[
						"nombre"=>"Predial Por Acuerdo",
						"comando"=>"TFF",
						"orden"=>6,
						"estado"=>1,
						"ruta"=>"teso-gestioncobroporcuotas",
					],
					[
						"nombre"=>"Gestion Predial",
						"comando"=>"TFG",
						"orden"=>7,
						"estado"=>1,
						"ruta"=>"teso-gestionpredial",
					],
					[
						"nombre"=>"Liquidar Predial Autorizado",
						"comando"=>"TFH",
						"orden"=>8,
						"estado"=>1,
						"ruta"=>"teso-predial-autorizado",
					],
					[
						"nombre"=>"Historico Predial",
						"comando"=>"TFI",
						"orden"=>9,
						"estado"=>1,
						"ruta"=>"teso-historicoPredial",
					],
					[
						"nombre"=>"Facturas Masivas",
						"comando"=>"TFJ",
						"orden"=>10,
						"estado"=>1,
						"ruta"=>"teso-ams-facturasmasivas",
					],
					[
						"nombre"=>"Actualizar Resol. Anual, IGAC",
						"comando"=>"TFK",
						"orden"=>11,
						"estado"=>1,
						"ruta"=>"teso-ams-updateigac",
					],
					[
						"nombre"=>"Actualizaciones Resol. IGAC",
						"comando"=>"TFL",
						"orden"=>12,
						"estado"=>1,
						"ruta"=>"teso-amd-updateigac",
					],
					[
						"nombre"=>"Cartera Predial",
						"comando"=>"TFM",
						"orden"=>13,
						"estado"=>1,
						"ruta"=>"teso-ams-cartera_predials",
					],
					[
						"nombre"=>"Reconocimiento Predial",
						"comando"=>"TFN",
						"orden"=>14,
						"estado"=>1,
						"ruta"=>"teso-reconocimientoPredial",
					],
					[
						"nombre"=>"Reconocimiento de Liquidaciones Predial",
						"comando"=>"TFN",
						"orden"=>15,
						"estado"=>1,
						"ruta"=>"tesoreria/predial/reconocimiento",
					],
					[
						"nombre"=>"Facturas Persuasivas",
						"comando"=>"TFM",
						"orden"=>16,
						"estado"=>0,
						"ruta"=>"teso-ams-facturaspersuasivas",
					],
					[
						"nombre"=>"Sistema de Facturación",
						"comando"=>"TFM",
						"orden"=>17,
						"estado"=>1,
						"ruta"=>"teso-ams-facturaspersuasivas",
					],
						[
						"nombre"=>"Prescripción Predial",
						"comando"=>"",
						"orden"=>18,
						"estado"=>1,
						"ruta"=>"teso-ams-prescripcion",
					],

				]
			],
			[
				"nombre"=>"Industria y Comercio",
				"orden"=>8,
				"estado"=>1,
				"opciones"=>[
					[
						"nombre"=>"Registro Industria y Comercio",
						"comando"=>"TIA",
						"orden"=>1,
						"estado"=>1,
						"ruta"=>"teso-inscripcionIndustriaBuscar",
					],
					[
						"nombre"=>"Liquidar Industria y Comercio",
						"comando"=>"TIB",
						"orden"=>2,
						"estado"=>1,
						"ruta"=>"teso-industria",
					],
					[
						"nombre"=>"Códigos CIIU",
						"comando"=>"TIC",
						"orden"=>3,
						"estado"=>1,
						"ruta"=>"teso-buscaactividades",
					],
					[
						"nombre"=>"Retenciones Industria y Comercio",
						"comando"=>"",
						"orden"=>4,
						"estado"=>1,
						"ruta"=>"tesoreria/ica/crear",
					],
					[
						"nombre"=>"Actualizar Historia Industria y Comercio",
						"comando"=>"",
						"orden"=>5,
						"estado"=>1,
						"ruta"=>"teso-industria_historial",
					],
					[
						"nombre"=>"Formulario Industria y Comercio",
						"comando"=>"TIA",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"teso-inscripcionIndustriaBuscar",
					],
				]
			],
			[
				"nombre"=>"Informes",
				"orden"=>9,
				"estado"=>1,
				"opciones"=>[
					[
						"nombre"=>"Informes Tesoreria",
						"comando"=>"TGA",
						"orden"=>1,
						"estado"=>1,
						"ruta"=>"teso-informestesoreria",
					],
					[
						"nombre"=>"informes Predios",
						"comando"=>"TGB",
						"orden"=>2,
						"estado"=>1,
						"ruta"=>"teso-informespredios",
					],
					[
						"nombre"=>"Reportes Personalizados",
						"comando"=>"TGC",
						"orden"=>3,
						"estado"=>1,
						"ruta"=>"teso-reportespersonalizados",
					],
					[
						"nombre"=>"Informes Retenciones",
						"comando"=>"TGD",
						"orden"=>4,
						"estado"=>1,
						"ruta"=>"tesoreria/informes/retenciones/menu",
					],
					[
						"nombre"=>"Reporte de legalizaciones",
						"comando"=>"TGE",
						"orden"=>5,
						"estado"=>1,
						"ruta"=>"tesoreria/informes/reporte-legalizaciones/reporte",
					],
					[
						"nombre"=>"Reporte Actividad ICA",
						"comando"=>"",
						"orden"=>6,
						"estado"=>1,
						"ruta"=>"tesoreria/informes/informe-ica-actividad/reporte",
					]
				]
			],
			[
				"nombre"=>"Ingresos",
				"estado"=>0,
			],
			[
				"nombre"=>"Idustria y comercio",
				"estado"=>0,
			]
			
		],
	];

	const MODULO_ALMACEN = [
		"id"=>5,"orden"=>9,
		"nombre"=>"Almacén",
		"img" => "modulo_almacen.png",
		"descripcion" => "Controle entradas, salidas e inventario con exactitud, asegurando disponibilidad de bienes y una logística eficiente.",
		"estado"=>1,
		"menu"=>[
			//Desactiva sección
			[
				"nombre"=>"Procesos",
				"estado"=>0,
				"orden"=>2,
			],

			[
				"nombre"=>"Reportes",
				"estado"=>0,
				"orden"=>5,
			],


			[
				"nombre"=>"Recursos",
				"estado"=>1,
				"orden"=>1,
				"opciones" =>[
					//desactiva
					[
						"nombre"=>"Tipo de Movimiento",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"",
					],

					[
						"nombre"=>"Destino de Compra",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"",
					],

					[
						"nombre"=>"Parametros Almacen",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"",
					],

					[
						"nombre"=>"Origen Articulo",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"",
					],

					[
						"nombre"=>"Codigo UNSPSC",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"",
					],
					[
						"nombre"=>"Bodegas",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"inve-buscabodegas",
					],

					//activa
					[
						"nombre"=>"Articulos",
						"comando"=>"",
						"orden"=>2,
						"estado"=>1,
						"ruta"=>"almacen/recursos/articulo/buscar",
					],

					[
						"nombre"=>"Unidades de medida",
						"comando"=>"",
						"orden"=>3,
						"estado"=>1,
						"ruta"=>"inve-buscaunidadmedida",
					],

					[
						"nombre"=>"Terceros",
						"comando"=>"",
						"orden"=>4,
						"estado"=>1,
						"ruta"=>"inve-buscaterceros",
					],
				]
			],

			[
				"nombre"=>"Movimientos",
				"estado"=>1,
				"orden"=>2,
				"opciones"=>[
					//desactiva
					[
						"nombre"=>"Entrada por servicio",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"",
					],

					[
						"nombre"=>"Menu registros no contables",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"",
					],

					[
						"nombre"=>"Certificar PAA",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"",
					],

					[
						"nombre"=>"Certificado PAA",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"",
					],

					[
						"nombre"=>"Gestion de Inventario",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"",
					],

					[
						"nombre"=>"Inventario Fisico",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"",
					],

					[
						"nombre"=>"Plan Anual de Adquisiciones",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"",
					],

					[
						"nombre"=>"Gestion de Servicio",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"",
					],

					[
						"nombre"=>"Orden de Compra",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"",
					],

					[
						"nombre"=>"Gestion de Reservas",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"",
					],

					[
						"nombre"=>"Menú de salidas",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"",
					],

					[
						"nombre"=>"Solicitud de Compra",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"",
					],
					
					//activa
					[
						"nombre"=>"Gestión inventario",
						"comando"=>"",
						"orden"=>1,
						"estado"=>1,
						"ruta"=>"inve-menuinventario",
					],

					[
						"nombre"=>"Certificado de servicio",
						"comando"=>"",
						"orden"=>2,
						"estado"=>1,
						"ruta"=>"inve-buscarEntradaServicio",
					],

					[
						"nombre"=>"Registros no contables",
						"comando"=>"",
						"orden"=>3,
						"estado"=>1,
						"ruta"=>"inve-menu-registro-no-contable",
					],

					[
						"nombre"=>"Menú de plan anual de adquisiciones",
						"comando"=>"",
						"orden"=>4,
						"estado"=>1,
						"ruta"=>"plan-menuPlanAnualAdquisiciones",
					],

					[
						"nombre"=>"Expedir certificado PAA",
						"comando"=>"",
						"orden"=>5,
						"estado"=>1,
						"ruta"=>"contra-expedirpaa",
					],

					[
						"nombre"=>"Expedir certificado de PAA",
						"comando"=>"",
						"orden"=>6,
						"estado"=>1,
						"ruta"=>"almacen/movimientos/certificado-paa/buscar",
					],
				],
			],

			[
				"nombre"=>"Herramientas",
				"estado"=>1,
				"orden"=>3,
				"opciones"=> [
					//Desactiva
					[
						"nombre"=>"Menu de Actos",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"inve-menuactos",
					],

					[
						"nombre"=>"Inventario Extracontable",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"inve-buscarInventarioExtracontable",
					],

					[
						"nombre"=>"Programación Contable",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"",
					],

					//Activas
					[
						"nombre"=>"Actos administrativos",
						"comando"=>"",
						"orden"=>1,
						"estado"=>1,
						"ruta"=>"inve-menuactos",
					],

					[
						"nombre"=>"Inventario extracontable",
						"comando"=>"",
						"orden"=>2,
						"estado"=>1,
						"ruta"=>"inve-buscarInventarioExtracontable",
					],
				]
			],


			[
				"nombre"=>"Informes",
				"estado"=>1,
				"orden"=>4,
				"opciones"=> [
					//Desactiva
					[
						"nombre"=>"Listado Reservas",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"",
					],

					//Activa
					[
						"nombre"=>"Kardex",
						"comando"=>"",
						"orden"=>1,
						"estado"=>1,
						"ruta"=>"inve-gestionKardex",
					],

					[
						"nombre"=>"Saldo inventario",
						"comando"=>"",
						"orden"=>2,
						"estado"=>1,
						"ruta"=>"inve-informeDisponibilidadInventario",
					],

					[
						"nombre"=>"Informe movimientos",
						"comando"=>"",
						"orden"=>3,
						"estado"=>1,
						"ruta"=>"inve-informe-movimientos",
					],

					[
						"nombre"=>"Kardex - registros no contables",
						"comando"=>"",
						"orden"=>4,
						"estado"=>1,
						"ruta"=>"inve-kardex-inventario-no-contable",
					],

					[
						"nombre"=>"Seguimiento de PAA",
						"comando"=>"",
						"orden"=>5,
						"estado"=>1,
						"ruta"=>"almacen/informes/seguimiento/paa",
					],
				]
			],
		],
	];

	const MODULO_ACTIVOS_FIJOS = [
		"id"=>6,
		"orden"=>8,
		"nombre"=>
		"Activos Fijos",
		"img" => "modulo_activos.png",
		"descripcion" => "Supervise y administre el ciclo de vida de los activos físicos de la entidad, asegurando su uso eficiente y prolongando su vida útil.",
		"estado"=>1,
		"menu"=> [
			[
				"nombre" => "Reportes",
				"estado" => 0
			],

			[
				"nombre" => "Recursos",
				"estado" => 1,
				"orden" => 1,
				"opciones" => [
					/* Desactiva */
					[
						"nombre" => "Prototipo",
						"comando" => "",
						"orden" => 2,
						"estado" => 0,
						"ruta" => "acti-buscaPrototipos"
					],

					[
						"nombre" => "Parametros Control de Activos",
						"comando" => "",
						"orden" => 4,
						"estado" => 0,
						"ruta" => ""
					],

					[
						"nombre" => "Clasificación de activos",
						"comando" => "",
						"orden" => 1,
						"estado" => 0,
						"ruta" => ""
					],

					[
						"nombre" => "Activar Areas AF",
						"comando" => "",
						"orden" => 1,
						"estado" => 0,
						"ruta" => ""
					],

					[
						"nombre" => "Tipo de Movimiento CA",
						"comando" => "",
						"orden" => 1,
						"estado" => 0,
						"ruta" => ""
					],

					[
						"nombre" => "Origen activos",
						"comando" => "",
						"orden" => 1,
						"estado" => 0,
						"ruta" => ""
					],

					[
						"nombre" => "Disposicion De Los Activos",
						"comando" => "",
						"orden" => 1,
						"estado" => 0,
						"ruta" => ""
					],

					[
						"nombre" => "Parametros Control de Activos",
						"comando" => "",
						"orden" => 1,
						"estado" => 0,
						"ruta" => ""
					],
					
					/* Activa */
					[
						"nombre" => "Terceros",
						"comando" => "",
						"orden" => 1,
						"estado" => 1,
						"ruta" => "acti-buscaterceros"
					],

					[
						"nombre" => "Prototipos",
						"comando" => "",
						"orden" => 2,
						"estado" => 1,
						"ruta" => "acti-buscaPrototipos"
					],

					[
						"nombre" => "Ubicaciones",
						"comando" => "",
						"orden" => 3,
						"estado" => 1,
						"ruta" => "acti-buscarUbicacion"
					]
				],
			],

			[
				"nombre" => "Procesos",
				"estado" => 1,
				"orden" => 2,
				"opciones" => [
					[
						"nombre" => "Gestion de los activos",
						"comando" => "",
						"orden" => 1,
						"estado" => 1,
						"ruta" => "acti-gestiondelosactivos"
					]
				],
			],

			[
				"nombre" => "Herramientas",
				"estado" => 1,
				"orden" => 3,
				"opciones" => [
					/* Desactiva */
					[
						"nombre" => "Recuperacion / Donacion de Activos",
						"comando" => "",
						"orden" => 1,
						"estado" => 0,
						"ruta" => ""
					],

					[
						"nombre" => "Programación Contable",
						"comando" => "",
						"orden" => 1,
						"estado" => 0,
						"ruta" => ""
					],

					[
						"nombre" => "Construir Activos",
						"comando" => "",
						"orden" => 1,
						"estado" => 0,
						"ruta" => ""
					],

					[
						"nombre" => "Menu de certificados",
						"comando" => "",
						"orden" => 1,
						"estado" => 0,
						"ruta" => ""
					],

					/* Activa */
					[
						"nombre" => "Menu certificados",
						"comando" => "",
						"orden" => 1,
						"estado" => 1,
						"ruta" => "acti-menuCertificados"
					]
				],
			],

			[
				"nombre" => "Informes",
				"estado" => 1,
				"orden" => 4,
				"opciones" => [
					/* Desactiva */
					[
						"nombre" => "Reporte Activos",
						"comando" => "",
						"orden" => 1,
						"estado" => 0,
						"ruta" => "acti-reporteActivosFijos"
					],

					[
						"nombre" => "Hoja Inventario",
						"comando" => "",
						"orden" => 1,
						"estado" => 0,
						"ruta" => ""
					],

					[
						"nombre" => "Ficha técnica activo",
						"comando" => "",
						"orden" => 2,
						"estado" => 0,
						"ruta" => "acti-fichaTecnicaActivo"
					],

					[
						"nombre" => "Reporte contraloria",
						"comando" => "",
						"orden" => 3,
						"estado" => 0,
						"ruta" => "acti-reportecontraloria"
					],

					/* Activa */

					[
						"nombre" => "Reporte de activos",
						"comando" => "",
						"orden" => 1,
						"estado" => 1,
						"ruta" => "acti-reporteActivosFijos"
					],
					
					[
						"nombre" => "Ficha tecnica activo",
						"comando" => "",
						"orden" => 2,
						"estado" => 1,
						"ruta" => "acti-fichaTecnicaActivo"
					],

					[
						"nombre" => "Reporte contraloria",
						"comando" => "",
						"orden" => 3,
						"estado" => 1,
						"ruta" => "acti-reportecontraloria"
					],
				],
			],
		]
	];

	const MODULO_MIPG = [
		"id"=>7,
		"orden"=>6,
		"nombre"=>"Herramientas MIPG",
		"img" => "modulo_mipg.png",
		"descripcion" => "Implemente el Modelo Integrado de Planeación y Gestión con herramientas que facilitan el seguimiento, control y mejora continua de la gestión pública.",
		"estado"=>1,
		"menu"=>[
			[
				"nombre"=>"Recursos",
				"estado"=>1,
				"orden"=>1,
			],
			[
				"nombre"=>"Procesos",
				"estado"=>1,
				"orden"=>2,
				"opciones"=>[
					[
						"nombre"=>"Atención al Ciudadano",
						"comando"=>"EPA",
						"orden"=>1,
						"estado"=>1,
						"ruta"=>"plan-acradicacionbuscar",
					],
					[
						"nombre"=>"Gestión de Tareas Ideal 10",
						"comando"=>"EPG",
						"orden"=>2,
						"estado"=>1,
						"ruta"=>"plan-actareasbusca",
					],
					[
						"nombre"=>"Gestion Plan de Desarrollo",
						"comando"=>"EPB",
						"orden"=>3,
						"estado"=>1,
						"ruta"=>"plan-plandesarrollobusca",
					],
					[
						"nombre"=>"Asignar Tarea",
						"comando"=>"EPC",
						"orden"=>4,
						"estado"=>1,
						"ruta"=>"plan-tareaasignar",
					],
					[
						"nombre"=>"Agenda Spid",
						"comando"=>"EPD",
						"orden"=>5,
						"estado"=>1,
						"ruta"=>"plan-agenda",
					],
					[
						"nombre"=>"Tareas Spid",
						"comando"=>"EPE",
						"orden"=>6,
						"estado"=>1,
						"ruta"=>"plan-tareasbuscar",
					],
					[
						"nombre"=>"Publicaciones Spid",
						"comando"=>"EPF",
						"orden"=>7,
						"estado"=>1,
						"ruta"=>"plan-informacionbuscar",
					],
					[
						"nombre"=>"Gestión de Tareas Spid",
						"comando"=>"EPG",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"plan-actareasbusca",
					],
				]
			],
			[
				"nombre"=>"Herramientas",
				"estado"=>1,
				"orden"=>3,
			],
			[
				"nombre"=>"Reportes",
				"estado"=>1,
				"orden"=>4,
			],
		]
	];

	const MODULO_CONTRATACION = [
		"id"=>8,
		"orden"=>2,
		"nombre"=>"Contratación",
		"img" => "modulo_contratacion.png",
		"descripcion" => "Administre de manera organizada y ágil todos los procesos de contratación, asegurando cumplimiento normativo y trazabilidad.",
		"estado"=>1
	];

	const MODULO_PLANEACION = [
		"id"=>9,
		"orden"=>4,
		"nombre"=>"Planeación",
		"img" => "modulo_planeacion.png",
		"descripcion" => "Diseñe, ejecute y dé seguimiento a los planes estratégicos institucionales, alineando los recursos con los objetivos de la entidad.",
		"estado"=>1,
		"menu"=>[
			[
				"nombre"=>"Recursos",
				"estado"=>0,
			],
			[
				"nombre"=>"Procesos",
				"estado"=>1,
				"orden"=>2,
				"opciones"=>[
					//Desactivar
					[
						"nombre"=>"Expedir Certificado BPIM",
						"comando"=>"",
						"orden"=>1,
						"estado"=>1,
						"ruta"=>"plan-expedirbppim",
					],
					[
						"nombre"=>"Menú de plan estrategico",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"plan-menuPlanEstrategico",
					],
					[
						"nombre"=>"Menú de plan plurianual",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"plan-menuPlanPlurianual",
					],
					[
						"nombre"=>"Menú de plan indicativo",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"plan-menuPlanIndicativo",
					],
					[
						"nombre"=>"Certificacion de banco de programas y proyectos",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"",
					],
					[
						"nombre"=>"Menú de plan anual de adquisiciones",
						"comando"=>"",
						"orden"=>7,
						"estado"=>0,
						"ruta"=>"plan-menuPlanAnualAdquisiciones",
					],
					[
						"nombre"=>"Menú de plan Anual de Adquisiciones",
						"comando"=>"",
						"orden"=>7,
						"estado"=>0,
						"ruta"=>"plan-menuPlanAnualAdquisiciones",
					],
					[
						"nombre"=>"Menu plan Anual de Adquisiciones",
						"comando"=>"",
						"orden"=>7,
						"estado"=>0,
						"ruta"=>"plan-menuPlanAnualAdquisiciones",
					],
					[
						"nombre"=>"Listado de plan anual de adquisiciones",
						"comando"=>"",
						"orden"=>8,
						"estado"=>0,
						"ruta"=>"plan-listadoPlanCompras",
					],
					[
						"nombre"=>"Expedir certificado PAA",
						"comando"=>"",
						"orden"=>9,
						"estado"=>0,
						"ruta"=>"contra-expedirpaa",
					],
					[
						"nombre"=>"Plan de desarrollo",
						"comando"=>"PPAD",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"plan-buscaPdt",
					],
					[
						"nombre"=>"Lineas estratégicas",
						"comando"=>"PPBE",
						"orden"=>2,
						"estado"=>0,
						"ruta"=>"plan-buscaEjeEstrategico",
					],
					[
						"nombre"=>"Plan plurianual de inversiones",
						"comando"=>"PPCI",
						"orden"=>3,
						"estado"=>0,
						"ruta"=>"",
					],
					[
						"nombre"=>"Plan indicativo",
						"comando"=>"PPDI",
						"orden"=>4,
						"estado"=>0,
						"ruta"=>"planeacion/procesos/plan-indicativo/buscar",
					],
					[
						"nombre"=>"Banco de proyectos",
						"comando"=>"PPEP",
						"orden"=>5,
						"estado"=>0,
						"ruta"=>"planeacion/procesos/banco-proyectos/buscar",
					],
					[
						"nombre"=>"Banco de proyectos",
						"comando"=>"PPEP",
						"orden"=>5,
						"estado"=>0,
						"ruta"=>"planeacion/procesos/banco-proyectos/buscar",
					],
					[
						"nombre"=>"Atención al Ciudadano",
						"comando"=>"EPA",
						"orden"=>5,
						"estado"=>0,
						"ruta"=>"plan-acradicacionbuscar",
					],
					[
						"nombre"=>"Gestion Plan de Desarrollo",
						"comando"=>"EPB",
						"orden"=>5,
						"estado"=>0,
						"ruta"=>"plan-plandesarrollobusca",
					],
					[
						"nombre"=>"Asignar Tarea",
						"comando"=>"EPC",
						"orden"=>5,
						"estado"=>0,
						"ruta"=>"plan-tareaasignar",
					],
					[
						"nombre"=>"Agenda Spid",
						"comando"=>"EPD",
						"orden"=>5,
						"estado"=>0,
						"ruta"=>"plan-agenda",
					],
					[
						"nombre"=>"Tareas Spid",
						"comando"=>"EPE",
						"orden"=>5,
						"estado"=>0,
						"ruta"=>"plan-tareasbuscar",
					],
					[
						"nombre"=>"Publicaciones Spid",
						"comando"=>"EPF",
						"orden"=>5,
						"estado"=>0,
						"ruta"=>"plan-informacionbuscar",
					],
					[
						"nombre"=>"Gestión de Tareas Spid",
						"comando"=>"EPG",
						"orden"=>5,
						"estado"=>0,
						"ruta"=>"plan-actareasbusca",
					],

					//Nuevas opciones
					[
						"nombre"=>"Inscripcion de proyectos",
						"comando"=>"PPFP",
						"orden"=>6,
						"estado"=>0,
						"ruta"=>"planeacion/procesos/inscripcion-proyecto/buscar",
					],
					[
						"nombre"=>"Radicación de Proyectos",
						"comando"=>"",
						"orden"=>6,
						"estado"=>1,
						"ruta"=>"plan-bancoproyctos",
					],
					[
						"nombre"=>"Solicitud de certificado PAA",
						"comando"=>"",
						"orden"=>6,
						"estado"=>1,
						"ruta"=>"plan-solicitudCertificadoPAA",
					],
				],
				"secciones"=>[
					[
						"nombre"=>"Ciclo de proyecto",
						"orden"=>1,
						"estado"=>1,
						"opciones"=>[
							[
								"nombre"=>"Solicitud de proyecto",
								"comando"=>"PSAC",
								"orden"=>1,
								"estado"=>1,
								"ruta"=>"planeacion/procesos/solicitud-proyecto/buscar",
							],
							[
								"nombre"=>"Certificado de proyecto",
								"comando"=>"PSBC",
								"orden"=>2,
								"estado"=>1,
								"ruta"=>"planeacion/procesos/certificado-proyecto/buscar",
							],
						]
					],
					[
						"nombre"=>"Modificaciones al proyecto",
						"orden"=>2,
						"estado"=>1,
						"opciones"=>[

							[
								"nombre"=>"Actos Administrativos",
								"comando"=>"PPMP",
								"estado"=>1,
								"orden"=>1,
								"ruta"=>"planeacion/procesos/acto-administrativo/crear",
							],
							[
								"nombre"=>"Modificación al proyecto",
								"comando"=>"PPMP",
								"estado"=>1,
								"orden"=>2,
								"ruta"=>"planeacion/procesos/modificacion-proyecto/crear",
							],
						],
					],
				],
			],
			[
				"nombre"=>"Herramientas",
				"estado"=>0,
				"orden"=>1,
			],
			[
				"nombre"=>"Reportes",
				"estado"=>1,
				"orden"=>3,
				"opciones"=> [
					//Desactivar opciones
					[
						"nombre"=>"Indicadores",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"plan-infoindicadores",
					],
					[
						"nombre"=>"Informe Contratos",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"plan-informegestioncontratos",
					],
					[
						"nombre"=>"Historial Publicaciones",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"plan-historialpubli",
					],
					[
						"nombre"=>"Reporte Documentos Radicados",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"plan-acreportesphp",
					],
					[
						"nombre"=>"Saldos Rubros",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"plan-saldoscuentas",
					],
					[
						"nombre"=>"Tareas Dependencias",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"plan-tareasdependencias",
					],
					[
						"nombre"=>"Ejecuciones presupuestales",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"",
					],
					[
						"nombre"=>"Saldo Bancario",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"",
					],
					[
						"nombre"=>"Agenda diaria",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"",
					],
					[
						"nombre"=>"Agenda diaria",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"",
					],

					//Nuevas opciones
					[
						"nombre"=>"POAI",
						"comando"=>"",
						"orden"=>1,
						"estado"=>1,
						"ruta"=>"planeacion/reportes/poai/buscar",
					],

					[
						"nombre"=>"Reporte SGP",
						"comando"=>"",
						"orden"=>2,
						"estado"=>1,
						"ruta"=>"planeacion/reportes/informe-sgp/buscar",
					],

					[
						"nombre"=>"Seguimiento PDT",
						"comando"=>"",
						"orden"=>3,
						"estado"=>1,
						"ruta"=>"planeacion/reportes/seguimiento-pdt/buscar",
					],

					[
						"nombre"=>"Seguimiento PDT por fuentes",
						"comando"=>"",
						"orden"=>4,
						"estado"=>1,
						"ruta"=>"planeacion/reportes/seguimiento-pdt-fuentes/buscar",
					],
				],
			]
		],
	];

	const MODULO_SERVICIOS = [
		"id"=>10,
		"orden"=>13,
		"nombre"=>"Servicios publicos",
		"img" => "modulo_servicios.png",
		"descripcion" => "Gestione de forma organizada los servicios públicos de la entidad, garantizando continuidad y optimización de los recursos.",
		"estado"=>1,
		"menu"=>[
			[
				"nombre"=>"Recursos",
				"estado"=>1,
				"orden"=>1,
				"opciones"=>[
					//Desactiva
					[
						"nombre"=>"Tarifas cargo fijo",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"",
					],

					//Activa
					[
						"nombre"=>"Parametros",
						"comando"=>"",
						"orden"=>1,
						"estado"=>1,
						"ruta"=>"servicios-publicos/recursos/parametros/crear",
					],
					[
						"nombre"=>"Servicios publicos",
						"comando"=>"",
						"orden"=>2,
						"estado"=>1,
						"ruta"=>"servicios-publicos/recursos/servicios/buscar",
					],
					[
						"nombre"=>"Terceros",
						"comando"=>"",
						"orden"=>3,
						"estado"=>1,
						"ruta"=>"serv-tercerosBuscar",
					],
					[
						"nombre"=>"Estratos",
						"comando"=>"",
						"orden"=>4,
						"estado"=>1,
						"ruta"=>"servicios-publicos/recursos/estratos/buscar",
					],
					[
						"nombre"=>"Clase de uso",
						"comando"=>"",
						"orden"=>5,
						"estado"=>1,
						"ruta"=>"servicios-publicos/recursos/clases-uso/buscar",
					],
					[
						"nombre"=>"Barrios",
						"comando"=>"",
						"orden"=>6,
						"estado"=>1,
						"ruta"=>"serv-buscarBarrios",
					],
					[
						"nombre"=>"Rutas",
						"comando"=>"",
						"orden"=>7,
						"estado"=>1,
						"ruta"=>"servicios-publicos/recursos/rutas/buscar",
					],
					[
						"nombre"=>"Novedades",
						"comando"=>"",
						"orden"=>8,
						"estado"=>1,
						"ruta"=>"servicios-publicos/recursos/tipo-novedades/buscar",
					],
				],
				"secciones"=>[
					[
						"nombre"=> "Tarifas",
						"orden"=>9,
						"estado"=>1,
						"opciones"=>[
							[
								"nombre"=>"Cargo fijo",
								"comando"=>"",
								"orden"=>1,
								"estado"=>1,
								"ruta"=>"serv-buscaCargoFijo",
							],
							[
								"nombre"=>"Costo estandar",
								"comando"=>"",
								"orden"=>2,
								"estado"=>1,
								"ruta"=>"serv-costos_estandarbuscar",
							],
							[
								"nombre"=>"Costo variable",
								"comando"=>"",
								"orden"=>3,
								"estado"=>1,
								"ruta"=>"serv-tarifasbuscar",
							],
						],
					]
				],
			],

			[
				"nombre"=>"Procesos",
				"estado"=>1,
				"orden"=>2,
				"opciones"=>[
					//Desactiva
					[
						"nombre"=>"Acuerdos de Pago",
						"comando"=>"",
						"orden"=>9,
						"estado"=>0,
						"ruta"=>"serv-crearAcuerdoPago",
					],

					[
						"nombre"=>"Visualizar usuarios",
						"comando"=>"",
						"orden"=>9,
						"estado"=>0,
						"ruta"=>"",
					],

					//Activa
					[
						"nombre"=>"Usuarios",
						"comando"=>"",
						"orden"=>1,
						"estado"=>1,
						"ruta"=>"servicios-publicos/procesos/usuarios/buscar",
					],
					[
						"nombre"=>"Orden de ruta",
						"comando"=>"",
						"orden"=>2,
						"estado"=>1,
						"ruta"=>"servicios-publicos/procesos/orden-entrega-ruta/crear",
					],
					[
						"nombre"=>"Ingreso lecturas",
						"comando"=>"",
						"orden"=>3,
						"estado"=>1,
						"ruta"=>"servicios-publicos/procesos/cargue-lecturas/buscar",
					],
					[
						"nombre"=>"Ingreso novedades",
						"comando"=>"",
						"orden"=>4,
						"estado"=>1,
						"ruta"=>"serv-asigna-novedades",
					],
					[
						"nombre"=>"Criticas",
						"comando"=>"",
						"orden"=>5,
						"estado"=>1,
						"ruta"=>"servicios-publicos/procesos/criticas/buscar",
					],
					[
						"nombre"=>"Menu facturacion",
						"comando"=>"",
						"orden"=>6,
						"estado"=>1,
						"ruta"=>"serv-menuFacturacionNew",
					],
					[
						"nombre"=>"Historial facturas",
						"comando"=>"",
						"orden"=>7,
						"estado"=>1,
						"ruta"=>"serv-buscarLiquidacionNew",
					],
					[
						"nombre"=>"Recaudo factura",
						"comando"=>"",
						"orden"=>8,
						"estado"=>1,
						"ruta"=>"serv-recaudoFactura",
					],
					[
						"nombre"=>"Acuerdo de pago",
						"comando"=>"",
						"orden"=>9,
						"estado"=>1,
						"ruta"=>"serv-crearAcuerdoPago",
					],
					[
						"nombre"=>"Recaudo por archivo plano",
						"comando"=>"",
						"orden"=>10,
						"estado"=>1,
						"ruta"=>"serv-pagoArchivoPlano",
					],
					[
						"nombre"=>"Prescripcion",
						"comando"=>"",
						"orden"=>11,
						"estado"=>1,
						"ruta"=>"serv-crearPrescripcion",
					],
				],
			],

			[
				"nombre"=>"Herramientas",
				"estado"=>1,
				"orden"=>3,
				"opciones"=>[
					//Desactiva

					//Activa
					[
						"nombre"=>"Menu certificados",
						"comando"=>"",
						"orden"=>1,
						"estado"=>1,
						"ruta"=>"serv-menuCertificados",
					],
					[
						"nombre"=>"Cierre diario",
						"comando"=>"",
						"orden"=>2,
						"estado"=>1,
						"ruta"=>"ServCierreDiario/buscar",
					],
					[
						"nombre"=>"Ajuste cartera",
						"comando"=>"",
						"orden"=>3,
						"estado"=>1,
						"ruta"=>"servicios-publicos/herramientas/reversa-factura/buscar",
					],
					[
						"nombre"=>"Reliquidacion factura",
						"comando"=>"",
						"orden"=>4,
						"estado"=>1,
						"ruta"=>"serv-buscaReliquidaciones",
					],
					[
						"nombre"=>"Gestion facturas",
						"comando"=>"",
						"orden"=>5,
						"estado"=>1,
						"ruta"=>"serv-habilitarPagosVencidos",
					],
				]
			],

			[
				"nombre"=>"Informes",
				"estado"=>1,
				"orden"=>4,
				"opciones"=> [
					[
						"nombre"=>"Menu informes",
						"comando"=>"",
						"orden"=>1,
						"estado"=>1,
						"ruta"=>"serv-menuInformes",
					],
				],
			],

			[
				"nombre"=>"PQR",
				"estado"=>1,
				"orden"=>5,
				"opciones" => [
					//Desactiva

					//Activa
					[
						"nombre"=>"Menu PQR",
						"comando"=>"",
						"orden"=>1,
						"estado"=>1,
						"ruta"=>"serv-menuPQR",
					],
				],
			],
		]
	];

	const MODULO_PRESUPUESTO_CCPET = [
		"id"=>11,
		"orden"=>5,
		"nombre"=>"Presupuesto CCPET",
		"img" => "modulo_presupuesto.png",
		"descripcion" => "Lleve el control detallado de los ingresos y gastos de la entidad con reportes claros que garantizan transparencia y eficiencia en la gestión financiera.",
		"estado"=>1,
		"menu"=>[
			[
				"nombre"=>"Recursos",
				"estado"=>0,
			],
			[
				"nombre"=>"Proceso gasto",
				"estado"=>0,
			],
			[
				"nombre"=>"Proceso Gastos",
				"estado"=>0,
			],
			[
				"nombre"=>"Proceso Ingresos",
				"estado"=>0,
			],
			[
				"nombre"=>"Procesos",
				"orden"=>2,
				"estado"=>1,
				"secciones"=>[
					[
						"nombre"=>"Ciclo de ejecucion presupuestal",
						"orden"=>1,
						"estado"=>1,
						"opciones"=>[
							[
								"nombre"=>"Solicitud de CDP",
								"comando"=>"PPAS",
								"estado"=>1,
								"orden"=>1,
								"ruta"=>"plan-creaSolicitudCdp",
							],
							[
								"nombre"=>"Certificado Disponibilidad Presupuestal",
								"comando"=>"PPBC",
								"estado"=>1,
								"orden"=>2,
								"ruta"=>"ccp-gestioncdp",
							],
							[
								"nombre"=>"Registro de contratos",
								"comando"=>"PPCR",
								"estado"=>1,
								"orden"=>3,
								"ruta"=>"ccp-registroContratoCrear",
							],
							[
								"nombre"=>"Registro Presupuestal (RP)",
								"comando"=>"PPDR",
								"estado"=>1,
								"orden"=>4,
								"ruta"=>"presupuesto/procesos/registro-presupuestal/menu",
							]
						],
					],
					[
						"nombre"=>"Modificaciones al presupuesto",
						"orden"=>2,
						"estado"=>1,
						"opciones"=>[
							[
								"nombre"=>"Captura de presupuesto inicial",
								"comando"=>"PPMA",
								"estado"=>1,
								"orden"=>3,
								"ruta"=>"ccp-capturapresupuestoinicial",
							],
							[
								"nombre"=>"Creacion de rubros",
								"comando"=>"PPMB",
								"estado"=>1,
								"orden"=>1,
								"ruta"=>"presupuesto/procesos/creacion-rubros/crear",
							],
							[
								"nombre"=>"Actos Administrativos",
								"comando"=>"PPMC",
								"estado"=>1,
								"orden"=>2,
								"ruta"=>"presupuesto/procesos/acto-administrativo/crear",
							],
							[
								"nombre"=>"Modificacion a la programacion presupuestal",
								"comando"=>"PPMP",
								"estado"=>1,
								"orden"=>4,
								"ruta"=>"presupuesto/procesos/modificacion-programacion-presupuestal/crear",
							],
							[
								"nombre"=>"Adicion",
								"comando"=>"PPMD",
								"estado"=>1,
								"orden"=>5,
								"ruta"=>"ccp-adicion",
							],
							[
								"nombre"=>"Reduccion",
								"comando"=>"PPME",
								"estado"=>1,
								"orden"=>6,
								"ruta"=>"ccp-reduccion-vue",
							],
							[
								"nombre"=>"Traslado",
								"comando"=>"PPMF",
								"estado"=>1,
								"orden"=>7,
								"ruta"=>"ccp-traslados-vue",
							]
						],
					],
					[
						"nombre"=>"Reintegro ciclo presupuestal",
						"orden"=>3,
						"estado"=>1,
					],
					[
						"nombre"=>"Seguimiento constitución cierre presupuestal",
						"orden"=>4,
						"estado"=>1,
					],
					[
						"nombre"=>"Constitución cierre presupuestal",
						"orden"=>5,
						"estado"=>1,
						"opciones"=>[
							[
								"nombre"=>"Cuentas por pagar",
								"comando"=>"PPCA",
								"orden"=>1,
								"estado"=>1,
								"ruta"=>"",
							],
							[
								"nombre"=>"Reservas de apropiación",
								"comando"=>"PPCB",
								"orden"=>2,
								"estado"=>1,
								"ruta"=>"",
							]
						],
					],
				],
			],
			[
				"nombre"=>"Reportes",
				"orden"=>4,
				"estado"=>1,
				"opciones"=>[
					[
						"nombre"=>"Informes diari",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"",
					],
					[
						"nombre"=>"Libros Presupuestales",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"",
					],
					[
						"nombre"=>"Ejecuciones Presupuestales",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"",
					],
					[
						"nombre"=>"Reporte compromisos de inversion",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"",
					],
					[
						"nombre"=>"Reportes CDP",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"",
					],
					[
						"nombre"=>"Reportes Rps",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"",
					],
					[
						"nombre"=>"Gastos inversion",
						"comando"=>"",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"",
					]
				],
				"secciones"=>[
					[
						"nombre"=>"Detalle rubro presupuestal",
						"orden"=>1,
						"estado"=>1,
						"opciones"=>[
							[
								"nombre"=>"Auxiliar por cuenta de gastos",
								"comando"=>"PDAA",
								"orden"=>1,
								"estado"=>1,
								"ruta"=>"presupuesto/reportes/auxiliar/gastos",
							],
							[
								"nombre"=>"Auxiliar por cuenta de ingresos",
								"comando"=>"PDAB",
								"orden"=>2,
								"estado"=>1,
								"ruta"=>"presupuesto/reportes/auxiliar/ingresos",
							],
						],
					],
					[
						"nombre"=>"Libros presupuestales",
						"orden"=>2,
						"estado"=>1,
						"opciones"=>[
							[
								"nombre"=>"Auxiliar certificados de disponibilidades presupuestal",
								"comando"=>"PRAA",
								"orden"=>1,
								"estado"=>1,
								"ruta"=>"ccp-informeCDP",
							],
							[
								"nombre"=>"Auxiliar registros presupuestales",
								"comando"=>"PRAB",
								"orden"=>2,
								"estado"=>1,
								"ruta"=>"ccp-informeRP",
							],
						],
					],
					[
						"nombre"=>"Ejecuciones presupuestales",
						"orden"=>3,
						"estado"=>1,
						"opciones"=>[
							[
								"nombre"=>"Ejecución de ingresos",
								"comando"=>"PREA",
								"orden"=>1,
								"estado"=>1,
								//"ruta"=>"ccp-ejecuPresuIngresos",
								"ruta"=>"presupuesto/reportes/ejecuciones/ingresos"
							],
							[
								"nombre"=>"Ejecución de ingresos Ant",
								"comando"=>"PREA",
								"orden"=>1,
								"estado"=>1,
								"ruta"=>"ccp-ejecuPresuIngresos",
								//"ruta"=>"presupuesto/reportes/ejecuciones/ingresos"
							],
							[
								"nombre"=>"Ejecución de gastos - general",
								"comando"=>"PREB",
								"orden"=>2,
								"estado"=>1,
								"ruta"=>"ccp-ejecucionpresupuestal-vue",
							],
							[
								"nombre"=>"Ejecución de gastos - por sectores - inversion",
								"comando"=>"PREC",
								"orden"=>3,
								"estado"=>1,
								"ruta"=>"ccp-ejecucionpresupuestal-inv",
							],
							[
								"nombre"=>"Ejecución de gastos - CPC - Funcionamiento",
								"comando"=>"PRED",
								"orden"=>4,
								"estado"=>1,
								"ruta"=>"ccp-ejecuPresuGastos",
							],
							[
								"nombre"=>"Ejecución de gastos - por dependencia",
								"comando"=>"PREE",
								"orden"=>5,
								"estado"=>1,
								"ruta"=>"presupuesto/reportes/ejecuciones/gastos",
							],
							[
								"nombre"=>"Ejecución Presupuestal Cuipo",
								"comando"=>"PREF",
								"orden"=>6,
								"estado"=>1,
								"ruta"=>"ccp-ejecucionpresupuestalcuipo",
							],
							
						],
					],
					[
						"nombre"=>"Gastos de inversion",
						"orden"=>4,
						"estado"=>1,
						"opciones"=>[
							[
								"nombre"=>"Por Sector",
								"comando"=>"PRGA",
								"orden"=>1,
								"estado"=>1,
								"ruta"=>"ccp-reportegastosinversionsector",
							],
							[
								"nombre"=>"Reporte inversion por codigo indicador y meta PDM",
								"comando"=>"PRGB",
								"orden"=>2,
								"estado"=>1,
								"ruta"=>"ccp-reportegastosinversionprogramatico",
							],
						],
					],
					[
						"nombre"=>"Otros reportes",
						"orden"=>4,
						"estado"=>1,
						"opciones"=>[
							[
								"nombre"=>"Reporte disponibilidades",
								"comando"=>"PROA",
								"orden"=>1,
								"estado"=>1,
								"ruta"=>"presupuesto/reportes/otros/consolidado-cdp",
								/* "ruta"=>"ccpet-informe-consolidado-cdp", */
							],
							[
								"nombre"=>"Reporte compromisos",
								"comando"=>"PROB",
								"orden"=>2,
								"estado"=>1,
								"ruta"=>"presupuesto/reportes/otros/consolidado-rp",
								//"ruta"=>"ccpet-informe-consolidado-rp",
							],
							[
								"nombre"=>"Reporte por fuente de recursos",
								"comando"=>"PROC",
								"orden"=>3,
								"estado"=>1,
								"ruta"=>"ccp-reporteFuentesRecursos",
							],
							[
								"nombre"=>"Reporte PAC",
								"comando"=>"PROD",
								"orden"=>4,
								"estado"=>1,
								"ruta"=>"ccp-reportepac",
							],
							[
								"nombre"=>"Reportes Registros Presupuestales - Contratos",
								"comando"=>"PROE",
								"orden"=>5,
								"estado"=>1,
								"ruta"=>"ccp-buscarContratos",
							],
							[
								"nombre"=>"Reportes saldos Registros Presupuestales",
								"comando"=>"PROF",
								"orden"=>6,
								"estado"=>1,
								"ruta"=>"ccp-saldosrp",
							],
							[
								"nombre"=>"Valor de rps por rubros presupuestales",
								"comando"=>"PROG",
								"orden"=>7,
								"estado"=>1,
								"ruta"=>"ccp-saldoscuentasejecucion",
							],
						],
					],
					[
						"nombre"=>"Graficos",
						"orden"=>10,
						"estado"=>1,
						"opciones"=>[
							[
								"nombre"=>"Gráfico ejecucion de ingresos",
								"comando"=>"PGAA",
								"orden"=>1,
								"estado"=>1,
								"ruta"=>"ccp-ejecuPresuIngresosGraf",
							],
							[
								"nombre"=>"Gráfico ejecucion de gastos",
								"comando"=>"PGAB",
								"orden"=>2,
								"estado"=>1,
								"ruta"=>"ccp-ejecucionpresupuestal-inv-graf",
							],
						],
					],
				],
				
			],
			[
				"nombre"=>"Herramientas",
				"orden"=>3,
				"estado"=>1,
				"opciones"=>[
					[
						"nombre"=>"Desbloquear Actos Admin",
						"comando"=>"PHA",
						"orden"=>1,
						"estado"=>1,
						"ruta"=>"ccp-desbacuerdos",
					],
					[
						"nombre"=>"Tipo de Norma Cuentas",
						"comando"=>"PHB",
						"orden"=>2,
						"estado"=>1,
						"ruta"=>"ccp-normasbuscar",
					],
					[
						"nombre"=>"Distribucion Compes",
						"comando"=>"PHC",
						"orden"=>3,
						"estado"=>1,
						"ruta"=>"ccp-distribucionconpes",
					],
					[
						"nombre"=>"Clasificadores presupuestales",
						"comando"=>"PHD",
						"orden"=>4,
						"estado"=>1,
						"ruta"=>"ccp-visualizarclasificadorpresupuestal",
					],
					[
						"nombre"=>"Programar clasificadores presupuestales",
						"comando"=>"PHE",
						"orden"=>5,
						"estado"=>1,
						"ruta"=>"ccp-programarclasificadorpresupuestal",
					],
					[
						"nombre"=>"Normas Ingresos",
						"comando"=>"PHF",
						"orden"=>6,
						"estado"=>1,
						"ruta"=>"ccp-cuentasingresostiponorma",
					],
					[
						"nombre"=>"Reflejar documentos presupuestales",
						"comando"=>"PHG",
						"orden"=>7,
						"estado"=>1,
						"ruta"=>"ccp-reflejar",
					],
				],
			],
			[
				"nombre"=>"Proceso ingreso",
				"estado"=>0,
			],
			[
				"nombre"=>"Modificaciones",
				"estado"=>0,
			]
		],
	];

	const MODULO_INFORMES = [
		"id"=>12,
		"orden"=>12,
		"nombre"=>"Informes",
		"img" => "modulo_informes.png",
		"descripcion" => "Acceda a reportes, indicadores y archivos actualizados que respaldan la transparencia y la rendición de cuentas.",
		"estado"=>1,
		"menu"=>[
			[
				"nombre"=>"Presupuesto",
				"estado"=>1,
				"secciones"=>[
					[
						"nombre"=>"Formatos FUT",
						"orden"=>3,
						"estado"=>1,
						"opciones"=>[
							[
								"nombre"=>"Homologar fuentes F05",
								"comando"=>"",
								"orden"=>1,
								"estado"=>1,
								"ruta"=>"ccp-homologarfuentesf05",
							],
							[
								"nombre"=>"Formato F05",
								"comando"=>"",
								"orden"=>2,
								"estado"=>1,
								/* "ruta"=>"ccp-formatof05", */
								"ruta"=>"informes/presupuesto/fut/formato-05",
							],
							[
								"nombre"=>"Formato F06C - modificaciones al presupuesto de ingresos",
								"comando"=>"",
								"orden"=>3,
								"estado"=>1,
								"ruta"=>"ccp-formatof06c",
							],
							[
								"nombre"=>"Formato F07C - modificiones presupuesto de gastos",
								"comando"=>"",
								"orden"=>4,
								"estado"=>1,
								"ruta"=>"ccp-formatof07c",
							],
							[
								"nombre"=>"Formato F15 - constitucion de cuentas por pagar",
								"comando"=>"",
								"orden"=>5,
								"estado"=>1,
								"ruta"=>"ccp-formatof15",
							],
							[
								"nombre"=>"Formato F16 - constitucion de reservas presupuestales",
								"comando"=>"",
								"orden"=>6,
								"estado"=>1,
								"ruta"=>"ccp-formatof16",
							],
							[
								"nombre"=>"Formato F16A - cancelacion de reservas presupuestales",
								"comando"=>"",
								"orden"=>7,
								"estado"=>1,
								"ruta"=>"ccp-formatof16a",
							],
						],
					],
				],
				"opciones"=>[
					[
						"nombre"=>"Informes diari APPUI",
						"comando"=>"",
						"orden"=>2,
						"estado"=>1,
						"ruta"=>"ccp-informesdiari",
					]
				],
				"opciones"=>[
					[
						"nombre"=>"Reportes CUIPO",
						"comando"=>"",
						"orden"=>3,
						"estado"=>1,
						"ruta"=>"ccp-menucuipo",
					]
				],
			],
			[
				"nombre"=>"Contratacion",
				"orden"=>3,
				"estado"=>1,
				"opciones"=>[
					[
						"nombre"=>"Reporte Contratos",
						"comando"=>"",
						"orden"=>1,
						"estado"=>1,
						"ruta"=>"ccpet-reporteContratos",
					],
					[
						"nombre"=>"Formato F26 CDM",
						"comando"=>"",
						"orden"=>2,
						"estado"=>1,
						"ruta"=>"info-contratacion_f26",
					],
					[
						"nombre"=>"Formato F26D CDM",
						"comando"=>"",
						"orden"=>2,
						"estado"=>1,
						"ruta"=>"info-contratacion_f26D",
					],
				]
			],
			[
				"nombre"=>"Contabilidad",
				"orden"=>2,
				"estado"=>1,
				"opciones"=>[
					[
						"nombre"=>"Informacion Exogena",
						"comando"=>"",
						"orden"=>1,
						"estado"=>1,
						"ruta"=>"cont-parametrosexogena",
					],
					[
						"nombre"=>"Saldos y Movimientos CHIP",
						"comando"=>"",
						"orden"=>2,
						"estado"=>1,
						"ruta"=>"cont-gestioninformecgr",
					],
					[
						"nombre"=>"Informes Contraloria",
						"comando"=>"",
						"orden"=>3,
						"estado"=>1,
						"ruta"=>"cont-contraloriadpto",
					],
					[
						"nombre"=>"Formatos Exogena Tesoreria",
						"comando"=>"",
						"orden"=>4,
						"estado"=>1,
						"ruta"=>"teso-gestionexogena",
					],
				]
			],
			[
				"nombre"=>"Tesoreria",
				"orden"=>4,
				"estado"=>1,
				"secciones"=>[
					[
						"nombre"=>"Planillas Estampillas",
						"orden"=>3,
						"estado"=>1,
						"opciones"=>[
							[
								"nombre"=>"Planillas Cargue de Liquidaciones",
								"comando"=>"",
								"orden"=>1,
								"estado"=>1,
								"ruta"=>"",
							],
							[
								"nombre"=>"Planillas Cargue Adic",
								"comando"=>"",
								"orden"=>2,
								"estado"=>1,
								"ruta"=>"informes/tesoreria/informe-cargue-adic/reporte",
							],
							[
								"nombre"=>"Planillas Cargue Contratos",
								"comando"=>"",
								"orden"=>3,
								"estado"=>1,
								"ruta"=>"informes/tesoreria/informe-cargue-contratos/reporte",
							],
						],
					],
				],
				"opciones"=>[
					[
						"nombre"=>"Reporte de Egresos",
						"comando"=>"",
						"orden"=>1,
						"estado"=>1,
						"ruta"=>"informes/tesoreria/egresos",
					],
					[
						"nombre"=>"Reporte pagos por rubro",
						"comando"=>"",
						"orden"=>2,
						"estado"=>1,
						"ruta"=>"informes/tesoreria/pagos-por-rubro",
					],
				]
			],
			
		]
	];

	const MODULO_PARAMETRIZACION = [
		"id"=>13,
		"orden"=>10,
		"nombre"=>"Parametrización",
		"img" => "modulo_parametrizacion.png",
		"descripcion" => "Configure el sistema según las necesidades de la entidad, asegurando un inicio ágil y adaptado a cada proceso institucional.",
		"estado"=>1,
		"menu"=>[
			[
				"nombre"=>"Activos",
				"orden"=>1,
				"estado"=>1,
				"opciones"=>[
					[
						"nombre"=>"Clasificacion de activos",
						"comando"=>"PCA",
						"orden"=>1,
						"estado"=>1,
						"ruta"=>"acti-tipo",
					],
					[
						"nombre"=>"Disposicion De Los Activos",
						"comando"=>"PCB",
						"orden"=>2,
						"estado"=>1,
						"ruta"=>"acti-buscadisposicionactivos",
					],
					[
						"nombre"=>"Activar Areas AF",
						"comando"=>"PCC",
						"orden"=>3,
						"estado"=>1,
						"ruta"=>"acti-activarareas",
					],
					[
						"nombre"=>"Origen activos",
						"comando"=>"PCD",
						"orden"=>4,
						"estado"=>1,
						"ruta"=>"acti-buscaorigen",
					],
					[
						"nombre"=>"Tipo de Movimiento CA",
						"comando"=>"PCE",
						"orden"=>5,
						"estado"=>1,
						"ruta"=>"acti-tipomov",
					]
				]
			],
			[
				"nombre"=>"Almacén",
				"orden"=>2,
				"estado"=>1,
				"opciones"=>[
					[
						"nombre"=>"Grupo Inventario",
						"comando"=>"PAA",
						"orden"=>1,
						"estado"=>1,
						"ruta"=>"parametrizacion/almacen/grupo-inventario/buscar",
					],
					[
						"nombre"=>"Tipo de Movimiento",
						"comando"=>"PAB",
						"orden"=>2,
						"estado"=>1,
						"ruta"=>"inve-buscatipomov",
					],
					[
						"nombre"=>"Bodegas",
						"comando"=>"PAC",
						"orden"=>3,
						"estado"=>1,
						"ruta"=>"inve-buscabodegas",
					],
				]
			],
			[
				"nombre"=>"Movilidad",
				"orden"=>3,
				"estado"=>1,
				"opciones"=>[
					
				]
			],
			[
				"nombre"=>"Contabilidad",
				"orden"=>4,
				"estado"=>1,
				"opciones"=>[
					[
						"nombre"=>"Destino de Compra",
						"comando"=>"PCA",
						"orden"=>1,
						"estado"=>1,
						"ruta"=>"inve-buscadestinocompra",
					],
					[
						"nombre"=>"Terceros",
						"comando"=>"PCB",
						"orden"=>2,
						"estado"=>0,
						"ruta"=>"cont-buscaterceros",
					],
					[
						"nombre"=>"Centro Costos",
						"comando"=>"PCC",
						"orden"=>3,
						"estado"=>1,
						"ruta"=>"cont-buscacentrocosto",
					],
					[
						"nombre"=>"Categoria Comprobantes",
						"comando"=>"PCE",
						"orden"=>4,
						"estado"=>1,
						"ruta"=>"cont-categorias",
					],
					[
						"nombre"=>"Tipo Comprobantes",
						"comando"=>"PCF",
						"orden"=>5,
						"estado"=>1,
						"ruta"=>"cont-buscatipodoc",
					],
					[
						"nombre"=>"Programacion contable",
						"comando"=>"PCG",
						"orden"=>6,
						"estado"=>1,
						"ruta"=>"cont-programacioncontable",
					],
					[
						"nombre"=>"Parametros Cierre",
						"comando"=>"PCH",
						"orden"=>7,
						"estado"=>1,
						"ruta"=>"cont-parametroscierre",
					],
					[
						"nombre"=>"Union Centro Costos y Presupuesto",
						"comando"=>"PCI",
						"orden"=>8,
						"estado"=>1,
						"ruta"=>"cont-crearUnionCCySP",
					],
					[
						"nombre"=>"Parametros Cierre Costos",
						"comando"=>"PCJ",
						"orden"=>9,
						"estado"=>1,
						"ruta"=>"cont-parametroscierrecostos",
					],
					[
						"nombre"=>"Parametros estados financieros",
						"comando"=>"PCJ",
						"orden"=>10,
						"estado"=>1,
						"ruta"=>"parametrizacion/contabilidad/estados-financieros/menu",
					],
					[
						"nombre"=>"Categorias Comprobantes",
						"comando"=>"CAD",
						"orden"=>11,
						"estado"=>0,
						"ruta"=>"cont-categorias",
					],
				]
			],
			[
				"nombre"=>"Contratación",
				"orden"=>5,
				"estado"=>1,
				"opciones"=>[
					[
						"nombre"=>"Anexos Contratos",
						"comando"=>"NAD",
						"orden"=>1,
						"estado"=>1,
						"ruta"=>"contra-modalidadanexobusca",
					],
					[
						"nombre"=>"Codigo UNSPSC",
						"comando"=>"NAF",
						"orden"=>2,
						"estado"=>1,
						"ruta"=>"contra-productosbuscar",
					],
					[
						"nombre"=>"Modalidad Procedimiento",
						"comando"=>"NAA",
						"orden"=>3,
						"estado"=>1,
						"ruta"=>"contra-modalidadbusca",
					],
					[
						"nombre"=>"Clase Contrato",
						"comando"=>"NAB",
						"orden"=>4,
						"estado"=>1,
						"ruta"=>"contra-clasecontratosbusca",
					],
					[
						"nombre"=>"Tipo anexos",
						"comando"=>"NAC",
						"orden"=>4,
						"estado"=>1,
						"ruta"=>"contra-modalidadbusca",
					],
				]
			],
			[
				"nombre"=>"Nomina",
				"orden"=>6,
				"estado"=>1,
				"opciones"=>[
					[
						"nombre"=>"Funcionarios",
						"comando"=>"HAK",
						"orden"=>1,
						"estado"=>0,
						"ruta"=>"hum-funcionarios.php",
					],
					[
						"nombre"=>"Variables Generales",
						"comando"=>"HAH",
						"orden"=>1,
						"estado"=>1,
						"ruta"=>"parametrizacion/nomina/generales/buscar",
					],
					[
						"nombre"=>"Periodos",
						"comando"=>"HAG",
						"orden"=>2,
						"estado"=>1,
						"ruta"=>"parametrizacion/nomina/periodos/buscar",
					],
					[
						"nombre"=>"Parametros de Nomina",
						"comando"=>"HAI",
						"orden"=>3,
						"estado"=>1,
						"ruta"=>"parametrizacion/nomina/parametros",
					],
					[
						"nombre"=>"Variables Pago CCPET",
						"comando"=>"GH10",
						"orden"=>4,
						"estado"=>1,
						"ruta"=>"parametrizacion/nomina/pagos/buscar",
					],
					[
						"nombre"=>"Tablas Parafiscales CCPET",
						"comando"=>"GH11",
						"orden"=>5,
						"estado"=>1,
						"ruta"=>"parametrizacion/nomina/parafiscales/buscar",
					],
					[
						"nombre"=>"Nivel Salarial",
						"comando"=>"HAD",
						"orden"=>6,
						"estado"=>1,
						"ruta"=>"parametrizacion/nomina/nivel-salarial/buscar",
					],
					[
						"nombre"=>"Variables Retencion",
						"comando"=>"HAB",
						"orden"=>7,
						"estado"=>1,
						"ruta"=>"hum-buscavariablesretenciones.php",
					],
					[
						"nombre"=>"Horas mensuales",
						"comando"=>"HME",
						"orden"=>8,
						"estado"=>1,
						"ruta"=>"parametrizacion/nomina/horas-mensuales/buscar",
					],
				]
			],
			[
				"nombre"=>"MIPG",
				"orden"=>7,
				"estado"=>1,
				"opciones"=>[
					[
						"nombre"=>"Entidad",
						"comando"=>"MAB",
						"orden"=>1,
						"estado"=>1,
						"ruta"=>"mipg-infoEntidad",
					],
					[
						"nombre"=>"Dependencias Entidad",
						"comando"=>"MAF",
						"orden"=>2,
						"estado"=>1,
						"ruta"=>"mipg-dependencias_buscar",
					],
					[
						"nombre"=>"Cargos Administrativos",
						"comando"=>"MAG",
						"orden"=>3,
						"estado"=>1,
						"ruta"=>"mipg-cargosAdmBuscar",
					],
					[
						"nombre"=>"Asignación de Cargos",
						"comando"=>"MAH",
						"orden"=>4,
						"estado"=>1,
						"ruta"=>"mipg-asignarCargosBuscar",
					],
					[
						"nombre"=>"Archivo Anexo",
						"comando"=>"MAD",
						"orden"=>5,
						"estado"=>1,
						"ruta"=>"meci-buscaanexos",
					],
					
					[
						"nombre"=>"Variables MIPG",
						"comando"=>"MAE",
						"orden"=>6,
						"estado"=>1,
						"ruta"=>"meci-variables",
					],
					[
						"nombre"=>"Tipo de Documento",
						"comando"=>"MAJ",
						"orden"=>7,
						"estado"=>1,
						"ruta"=>"meci-documentosbusca",
					],
					[
						"nombre"=>"Eventos Agenda",
						"comando"=>"EAA",
						"orden"=>8,
						"estado"=>1,
						"ruta"=>"plan-eventosbuscar",
					],
					[
						"nombre"=>"Referencia de Archivo (TRD)",
						"comando"=>"MAL",
						"orden"=>9,
						"estado"=>1,
						"ruta"=>"",
					],
					[
						"nombre"=>"Variables Plan de Accion",
						"comando"=>"MAK",
						"orden"=>10,
						"estado"=>1,
						"ruta"=>"meci-buscavaraccion",
					],
					[
						"nombre"=>"Tipo de Políticas",
						"comando"=>"MAI",
						"orden"=>11,
						"estado"=>1,
						"ruta"=>"meci-tipoliticasbusca",
					],
					[
						"nombre"=>"Caracterizacion de cargos",
						"comando"=>"MCC",
						"orden"=>12,
						"estado"=>1,
						"ruta"=>"parametrizacion/mipg/caracterizacion/menu",
					],
					[
						"nombre"=>"Prioridades Agenda",
						"comando"=>"EAB",
						"orden"=>13,
						"estado"=>1,
						"ruta"=>"plan-prioridadesbuscar",
					],
					[
						"nombre"=>"Areas",
						"comando"=>"MAA",
						"orden"=>14,
						"estado"=>1,
						"ruta"=>"mipg-areas_buscar",
					],
					[
						"nombre"=>"Procesos",
						"comando"=>"MAC",
						"orden"=>15,
						"estado"=>1,
						"ruta"=>"meci-buscaprocesos",
					],
					[
						"nombre"=>"Tipos de Radicación",
						"comando"=>"EAC",
						"orden"=>16,
						"estado"=>1,
						"ruta"=>"para-tiposRadicacionBuscar",
					],
					[
						"nombre"=>"Tipos de Tareas",
						"comando"=>"EAC",
						"orden"=>17,
						"estado"=>1,
						"ruta"=>"plan-tipotareabuscar",
					],	
					[
						"nombre"=>"Variables MECI",
						"comando"=>"MAE",
						"orden"=>18,
						"estado"=>0,
						"ruta"=>"meci-variables",
					],
				]
			],
			[
				"nombre"=>"Informes",
				"orden"=>8,
				"estado"=>1,
				"opciones"=>[
					
				]
			],
			[
				"nombre"=>"Planeación",
				"orden"=>8,
				"estado"=>1,
				"opciones"=>[
					//Activar
					[
						"nombre"=>"Periodos de gobierno",
						"comando"=>"",
						"orden"=>1,
						"estado"=>1,
						"ruta"=>"para-buscaPeriodoGobiernos",
					],
					[
						"nombre"=>"Actualizar Indicadores de resultado",
						"comando"=>"",
						"orden"=>2,
						"estado"=>1,
						"ruta"=>"plan-cargueCatalogoIndicadores",
					],
					[
						"nombre"=>"Fuentes DANE",
						"comando"=>"",
						"orden"=>3,
						"estado"=>1,
						"ruta"=>"plan-buscaFuentesPpi",
					],
					[
						"nombre"=>"Plan de desarrollo",
						"comando"=>"PPAD",
						"orden"=>4,
						"estado"=>1,
						"ruta"=>"plan-buscaPdt",
					],
					[
						"nombre"=>"Lineas estratégicas",
						"comando"=>"PPBE",
						"orden"=>5,
						"estado"=>1,
						"ruta"=>"plan-buscaEjeEstrategico",
					],
					[
						"nombre"=>"Plan indicativo",
						"comando"=>"PPDI",
						"orden"=>6,
						"estado"=>1,
						"ruta"=>"planeacion/procesos/plan-indicativo/buscar",
					],
					[
						"nombre"=>"Banco de proyectos",
						"comando"=>"PPEP",
						"orden"=>7,
						"estado"=>1,
						"ruta"=>"planeacion/procesos/banco-proyectos/buscar",
					],
					[
						"nombre"=>"Inscripcion de proyectos",
						"comando"=>"PPFP",
						"orden"=>8,
						"estado"=>1,
						"ruta"=>"planeacion/procesos/inscripcion-proyecto/buscar",
					],
						//Desactivar
					[
						"nombre"=>"Plan plurianual de inversiones",
						"comando"=>"PPCI",
						"orden"=>6,
						"estado"=>0,
						"ruta"=>"",
					],
					[
						"nombre"=>"Eventos Agenda",
						"comando"=>"EAA",
						"orden"=>10,
						"estado"=>0,
						"ruta"=>"plan-eventosbuscar",
					],
					[
						"nombre"=>"Prioridades Agenda",
						"comando"=>"EAB",
						"orden"=>11,
						"estado"=>0,
						"ruta"=>"plan-prioridadesbuscar",
					],
					[
						"nombre"=>"Niveles PD",
						"comando"=>"EAD",
						"orden"=>13,
						"estado"=>0,
						"ruta"=>"plan-buscanivelespd",
					],
					[
						"nombre"=>"Vigencia PD",
						"comando"=>"EAF",
						"orden"=>14,
						"estado"=>0,
						"ruta"=>"plan-buscavigencia",
					],
					[
						"nombre"=>"Ingresar Terceros",
						"comando"=>"EAG",
						"orden"=>15,
						"estado"=>0,
						"ruta"=>"plan-actercerosbuscar",
					],
					[
						"nombre"=>"Adopcion Spid a Meci",
						"comando"=>"EAH",
						"orden"=>17,
						"estado"=>0,
						"ruta"=>"plan-tipotareabuscar",
					],

				]
			],
			[
				"nombre"=>"Presupuesto",
				"orden"=>9,
				"estado"=>1,
				"opciones"=>[
					[
						"nombre"=>"Sección Presupuestal",
						"comando"=>"PAC",
						"orden"=>1,
						"estado"=>1,
						"ruta"=>"parametrizacion/presupuesto/secciones-presupuestales/buscar",
					],
					[
						"nombre"=>"Dependencia",
						"comando"=>"PAD",
						"orden"=>2,
						"estado"=>1,
						"ruta"=>"parametrizacion/presupuesto/dependencias/buscar",
					],
					[
						"nombre"=>"Orden presupuestal",
						"comando"=>"PAG",
						"orden"=>3,
						"estado"=>1,
						"ruta"=>"ccp-ordenpresupuestal",
					],
					[
						"nombre"=>"Parametros",
						"comando"=>"PAH",
						"orden"=>4,
						"estado"=>1,
						"ruta"=>"parametrizacion/presupuesto/parametros/menu",
					],
					[
						"nombre"=>"Datos Básicos",
						"comando"=>"PAA",
						"orden"=>5,
						"estado"=>1,
						"ruta"=>"presu-datosbasicos",
					],
					[
						"nombre"=>"Vigencia Regalias",
						"comando"=>"PAE",
						"orden"=>6,
						"estado"=>1,
						"ruta"=>"ccp-vigencia",
					],
					[
						"nombre"=>"Unidad Ejecutora",
						"comando"=>"PAC",
						"orden"=>7,
						"estado"=>1,
						"ruta"=>"ccp-buscauniejecutora",
					],
					[
						"nombre"=>"Tipo Movimiento",
						"comando"=>"PAB",
						"orden"=>8,
						"estado"=>1,
						"ruta"=>"ccp-tipomovdocumentosbuscar",
					],
					[
						"nombre"=>"Codigos CGR",
						"comando"=>"PAL",
						"orden"=>9,
						"estado"=>1,
						"ruta"=>"presu-codigoscgr",
					],
					[
						"nombre"=>"Codigos FUT",
						"comando"=>"PAK",
						"orden"=>10,
						"estado"=>1,
						"ruta"=>"presu-codigosfut",
					],
					[
						"nombre"=>"Unidad ejecutora",
						"comando"=>"PAH",
						"orden"=>11,
						"estado"=>0,
						"ruta"=>"presu-buscauniejecutora",
					],
					[
						"nombre"=>"Parametros Presupuesto",
						"comando"=>"PAF",
						"orden"=>12,
						"estado"=>0,
						"ruta"=>"presu-parametros",
					],
					[
						"nombre"=>"Parametrizacion Contable",
						"comando"=>"PAM",
						"orden"=>13,
						"estado"=>0,
						"ruta"=>"presu-importar-conceptos",
					],
					[
						"nombre"=>"Tipo comprobante",
						"comando"=>"PAI",
						"orden"=>14,
						"estado"=>0,
						"ruta"=>"presu-buscatipodoc",
					],
					[
						"nombre"=>"Codigos Conpes",
						"comando"=>"PAE",
						"orden"=>15,
						"estado"=>0,
						"ruta"=>"presu-buscacodigosconpes",
					],
					[
						"nombre"=>"Plan de Cuentas Entidad Interna",
						"comando"=>"PAC",
						"orden"=>16,
						"estado"=>0,
						"ruta"=>"presu-menucuentas",
					],
					[
						"nombre"=>"Plan de Cuentas Entidad Externa",
						"comando"=>"PAD",
						"orden"=>17,
						"estado"=>0,
						"ruta"=>"presu-menucuentasexterno",
					],
				
				]
			],
			[
				"nombre"=>"Tesoreria",
				"orden"=>10,
				"estado"=>1,
				"opciones"=>[
					[
						"nombre"=>"Tercero Contribuyente",
						"comando"=>"TAE",
						"orden"=>1,
						"estado"=>1,
						"ruta"=>"teso-buscaterceros",
					],
					[
						"nombre"=>"Sanciones",
						"comando"=>"TAI",
						"orden"=>2,
						"estado"=>1,
						"ruta"=>"teso-buscasanciones",
					],
					[
						"nombre"=>"Parametros Tesoreria",
						"comando"=>"TAO",
						"orden"=>3,
						"estado"=>1,
						"ruta"=>"teso-parametrosteso",
					],
					[
						"nombre"=>"Medios de Pago",
						"comando"=>"TAQ",
						"orden"=>4,
						"estado"=>1,
						"ruta"=>"teso-mediosdepagonew",
					],
					[
						"nombre"=>"Cuentas Bancarias",
						"comando"=>"TAF",
						"orden"=>5,
						"estado"=>1,
						"ruta"=>"teso-cuentas-bancarias-buscar",
					],
					[
						"nombre"=>"Notas Bancarias",
						"comando"=>"",
						"orden"=>6,
						"estado"=>1,
						"ruta"=>"teso-notasBancariasBuscar",
					],
					
				]/* ,
				"secciones"=>[
					[
						"nombre"=> "Predial",
						"orden"=>11,
						"estado"=>1,
						"opciones"=>[
							[
								"nombre"=>"Parametros predial",
								"comando"=>"TPA",
								"orden"=>1,
								"estado"=>1,
								"ruta"=>"teso-ams-parametros",
							],
							[
								"nombre"=>"Importar Informacion IGAC",
								"comando"=>"TPD",
								"orden"=>2,
								"estado"=>1,
								"ruta"=>"teso-ams-uploadigac",
							],
							[
								"nombre"=>"Tasificar predial",
								"comando"=>"TPC",
								"orden"=>3,
								"estado"=>1,
								"ruta"=>"teso-ams-tasificar",
							],
							[
								"nombre"=>"Estatutos prediales",
								"comando"=>"TPD",
								"orden"=>4,
								"estado"=>1,
								"ruta"=>"teso-ams-estatutos",
							],
						],
					]
				], */
			],
			[
				"nombre"=> "Predial",
				"orden"=>11,
				"estado"=>1,
				"opciones"=>[
					[
						"nombre"=>"Parametros predial",
						"comando"=>"TPA",
						"orden"=>1,
						"estado"=>1,
						"ruta"=>"teso-ams-parametros",
					],
					[
						"nombre"=>"Importar Informacion IGAC",
						"comando"=>"TPD",
						"orden"=>2,
						"estado"=>1,
						"ruta"=>"teso-ams-uploadigac",
					],
					[
						"nombre"=>"Tasificar predial",
						"comando"=>"TPC",
						"orden"=>3,
						"estado"=>1,
						"ruta"=>"teso-ams-tasificar",
					],
					[
						"nombre"=>"Estatutos prediales",
						"comando"=>"TPD",
						"orden"=>4,
						"estado"=>1,
						"ruta"=>"teso-ams-estatutos",
					],
				],
			],
			
		]
	];

	const MODULO_TRANSPORTE = [
		"id"=>14,
		"orden"=>14,
		"nombre"=>"Area de Movilidad",
		"img" => "modulo_transporte.png",
		"descripcion" => "Administre eficazmente los servicios de transporte y movilidad institucional, priorizando la eficiencia y el servicio a la comunidad.",
		"estado"=>1
	];

	const MODULOS = [
		MODULO_ACTIVOS_FIJOS,
		MODULO_ADMINISTRACION,
		MODULO_ALMACEN,
		MODULO_CONTABILIDAD,
		MODULO_CONTRATACION,
		MODULO_GESTION_HUMANA,
		MODULO_INFORMES,
		MODULO_MIPG,
		MODULO_PLANEACION,
		MODULO_PARAMETRIZACION,
		MODULO_PRESUPUESTO,
		MODULO_PRESUPUESTO_CCPET,
		MODULO_SERVICIOS,
		MODULO_TESORERIA,
		MODULO_TRANSPORTE
	];
?>