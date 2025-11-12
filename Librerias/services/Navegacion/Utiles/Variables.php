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
                ]
            ],
        ]
    ];

    const MODULO_CONTABILIDAD = [
        "id"=>1,
        "orden"=>1,
        "nombre"=>"Contabilidad",
        "img" => "modulo_contabilidad.png",
        "descripcion" => "Lleve el control detallado de los ingresos y gastos de la entidad con reportes claros que garantizan transparencia y eficiencia en la gestión financiera.",
        "estado"=>1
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
                "nombre"=>"Procesos",
                "estado"=>1,
                "orden"=>1,
            ],
            [
                "nombre"=>"Informes",
                "estado"=>1,
                "orden"=>2,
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
                        "ruta"=>"hum-reportenom",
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
        "estado"=>1
    ];

    const MODULO_ALMACEN = [
        "id"=>5,"orden"=>9,
        "nombre"=>"Almacén",
        "img" => "modulo_almacen.png",
        "descripcion" => "Controle entradas, salidas e inventario con exactitud, asegurando disponibilidad de bienes y una logística eficiente.",
        "estado"=>1
    ];

    const MODULO_ACTIVOS_FIJOS = [
        "id"=>6,
        "orden"=>8,
        "nombre"=>
        "Activos Fijos",
        "img" => "modulo_activos.png",
        "descripcion" => "Supervise y administre el ciclo de vida de los activos físicos de la entidad, asegurando su uso eficiente y prolongando su vida útil.",
        "estado"=>1
    ];

    const MODULO_MIPG = [
        "id"=>7,
        "orden"=>6,
        "nombre"=>"Herramientas MIPG",
        "img" => "modulo_mipg.png",
        "descripcion" => "Implemente el Modelo Integrado de Planeación y Gestión con herramientas que facilitan el seguimiento, control y mejora continua de la gestión pública.",
        "estado"=>1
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
        "estado"=>1
    ];

    const MODULO_SERVICIOS = [
        "id"=>10,
        "orden"=>13,
        "nombre"=>"Servicios publicos",
        "img" => "modulo_servicios.png",
        "descripcion" => "Gestione de forma organizada los servicios públicos de la entidad, garantizando continuidad y optimización de los recursos.",
        "estado"=>1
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
                                "ruta"=>"ccp-registroContratoCrear.php",
                            ],
                            [
                                "nombre"=>"Registro Presupuestal (RP)",
                                "comando"=>"PPDR",
                                "estado"=>1,
                                "orden"=>4,
                                "ruta"=>"ccp-rpbasico.php",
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
                                "orden"=>1,
                                "ruta"=>"ccp-capturapresupuestoinicial",
                            ],
                            [
                                "nombre"=>"Creacion de rubros",
                                "comando"=>"PPMB",
                                "estado"=>1,
                                "orden"=>2,
                                "ruta"=>"ccp-rubros",
                            ],
                            [
                                "nombre"=>"Actos Administrativos",
                                "comando"=>"PPMC",
                                "estado"=>1,
                                "orden"=>2,
                                "ruta"=>"ccp-crearActoAdministrativo",
                            ],
                            [
                                "nombre"=>"Adicion",
                                "comando"=>"PPMD",
                                "estado"=>1,
                                "orden"=>3,
                                "ruta"=>"ccp-adicion",
                            ],
                            [
                                "nombre"=>"Reduccion",
                                "comando"=>"PPME",
                                "estado"=>1,
                                "orden"=>4,
                                "ruta"=>"ccp-reduccion-vue",
                            ],
                            [
                                "nombre"=>"Traslado",
                                "comando"=>"PPMF",
                                "estado"=>1,
                                "orden"=>5,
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
                                "ruta"=>"ccp-auxiliarGastosCuenta",
                            ],
                            [
                                "nombre"=>"Auxiliar por cuenta de ingresos",
                                "comando"=>"PDAB",
                                "orden"=>2,
                                "estado"=>1,
                                "ruta"=>"ccp-auxiliarIngresosCuenta",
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
                                "ruta"=>"ccp-ejecuPresuIngresos",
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
                                "ruta"=>"ccpet-informe-consolidado-cdp",
                            ],
                            [
                                "nombre"=>"Reporte compromisos",
                                "comando"=>"PROB",
                                "orden"=>2,
                                "estado"=>1,
                                "ruta"=>"ccpet-informe-consolidado-rp",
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
                                "ruta"=>"ccp-formatof05",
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
                "nombre"=>"Presupuesto",
                "opciones"=>[
                    [
                        "nombre"=>"Sección Presupuestal",
                        "comando"=>"PAC",
                        "orden"=>1,
                        "estado"=>1,
                        "ruta"=>"ccp-buscauniejecutora",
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
                ]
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
        MODULO_PARAMETRIZACION,
        MODULO_PLANEACION,
        MODULO_PRESUPUESTO,
        MODULO_PRESUPUESTO_CCPET,
        MODULO_SERVICIOS,
        MODULO_TESORERIA,
        MODULO_TRANSPORTE
    ];
?>