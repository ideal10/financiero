<?php
    const MODULO_ADMINISTRACION = [
            "id"=>0,
            "orden"=>11,
            "nombre"=>"Adminstración",
            "img" => "modulo_administracion.png",
            "descripcion" => "Centralice la gestión general de la entidad, con acceso a la creación de usuarios y gestión de permisos.",
            "estado"=>1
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
        "estado"=>1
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
                "nombre"=>"Proceso gasto",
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
                    ],
                ],
            ],
            [
                "nombre"=>"Reportes",
                "orden"=>4,
                "estado"=>1,
            ],
            [
                "nombre"=>"Herramientas",
                "orden"=>3,
                "estado"=>1,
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
        "estado"=>1
    ];

    const MODULO_PARAMETRIZACION = [
        "id"=>13,
        "orden"=>10,
        "nombre"=>"Parametrización",
        "img" => "modulo_parametrizacion.png",
        "descripcion" => "Configure el sistema según las necesidades de la entidad, asegurando un inicio ágil y adaptado a cada proceso institucional.",
        "estado"=>1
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