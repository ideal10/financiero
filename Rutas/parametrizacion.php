<?php
    /* MIPG */
    //Caracterización de cargos
    $router->setRoute("parametrizacion/mipg/caracterizacion/menu/", "Parametrizacion/Mipg/CaracterizacionMenu/menu");

    $router->setRoute("parametrizacion/mipg/caracterizacion/funciones/buscar/", "Parametrizacion/Mipg/CaracterizacionFunciones/buscar");
    $router->setRoute("parametrizacion/mipg/caracterizacion/funciones/ver/", "Parametrizacion/Mipg/CaracterizacionFunciones/ver");
    $router->setRoute("parametrizacion/mipg/caracterizacion/funciones/crear/", "Parametrizacion/Mipg/CaracterizacionFunciones/crear");

    $router->setRoute("parametrizacion/mipg/caracterizacion/requisitos/buscar/", "Parametrizacion/Mipg/CaracterizacionRequisitos/buscar");
    $router->setRoute("parametrizacion/mipg/caracterizacion/requisitos/ver/", "Parametrizacion/Mipg/CaracterizacionRequisitos/ver");
    $router->setRoute("parametrizacion/mipg/caracterizacion/requisitos/crear/", "Parametrizacion/Mipg/CaracterizacionRequisitos/crear");

    $router->setRoute("parametrizacion/mipg/caracterizacion/tipos/buscar/", "Parametrizacion/Mipg/CaracterizacionTipos/buscar");
    $router->setRoute("parametrizacion/mipg/caracterizacion/tipos/ver/", "Parametrizacion/Mipg/CaracterizacionTipos/ver");
    $router->setRoute("parametrizacion/mipg/caracterizacion/tipos/crear/", "Parametrizacion/Mipg/CaracterizacionTipos/crear");

    /* NOMINA */

    //Variables generales
    $router->setRoute("parametrizacion/nomina/generales/buscar/", "Parametrizacion/Nomina/Generales/buscar");
    $router->setRoute("parametrizacion/nomina/generales/ver/", "Parametrizacion/Nomina/Generales/ver");
    $router->setRoute("parametrizacion/nomina/generales/crear/", "Parametrizacion/Nomina/Generales/crear");

    //Parafiscales
    $router->setRoute("parametrizacion/nomina/parafiscales/buscar/", "Parametrizacion/Nomina/Parafiscales/buscar");
    $router->setRoute("parametrizacion/nomina/parafiscales/ver/", "Parametrizacion/Nomina/Parafiscales/ver");
    $router->setRoute("parametrizacion/nomina/parafiscales/crear/", "Parametrizacion/Nomina/Parafiscales/crear");

    //Variables de pago
    $router->setRoute("parametrizacion/nomina/pagos/buscar/", "Parametrizacion/Nomina/Pagos/buscar");
    $router->setRoute("parametrizacion/nomina/pagos/ver/", "Parametrizacion/Nomina/Pagos/ver");
    $router->setRoute("parametrizacion/nomina/pagos/crear/", "Parametrizacion/Nomina/Pagos/crear");

    //Parámetros
    $router->setRoute("parametrizacion/nomina/parametros/", "Parametrizacion/Nomina/Parametros/parametros");

    //Periodos
    $router->setRoute("parametrizacion/nomina/periodos/buscar/", "Parametrizacion/Nomina/Periodos/buscar");
    $router->setRoute("parametrizacion/nomina/periodos/ver/", "Parametrizacion/Nomina/Periodos/ver");
    $router->setRoute("parametrizacion/nomina/periodos/crear/", "Parametrizacion/Nomina/Periodos/crear");

    //Nivel salarial
    $router->setRoute("parametrizacion/nomina/nivel-salarial/buscar/", "Parametrizacion/Nomina/NivelSalarial/buscar");
    $router->setRoute("parametrizacion/nomina/nivel-salarial/ver/", "Parametrizacion/Nomina/NivelSalarial/ver");
    $router->setRoute("parametrizacion/nomina/nivel-salarial/crear/", "Parametrizacion/Nomina/NivelSalarial/crear");

    //Horas mensuales
    $router->setRoute("parametrizacion/nomina/horas-mensuales/buscar/", "Parametrizacion/Nomina/HorasMensuales/buscar");
    $router->setRoute("parametrizacion/nomina/horas-mensuales/ver/", "Parametrizacion/Nomina/HorasMensuales/ver");
    $router->setRoute("parametrizacion/nomina/horas-mensuales/crear/", "Parametrizacion/Nomina/HorasMensuales/crear");

    /* ALMACEN */

    /* Tipo Movimiento */
    $router->setRoute("parametrizacion/almacen/tipo-movimiento/buscar/", "Parametrizacion/Almacen/TipoMovimiento/buscar");
    $router->setRoute("parametrizacion/almacen/tipo-movimiento/crear/", "Parametrizacion/Almacen/TipoMovimiento/crear");
    $router->setRoute("parametrizacion/almacen/tipo-movimiento/ver/", "Parametrizacion/Almacen/TipoMovimiento/ver");

    /* Bodega */
    $router->setRoute("parametrizacion/almacen/bodega/buscar/", "Parametrizacion/Almacen/Bodega/buscar");
    $router->setRoute("parametrizacion/almacen/bodega/crear/", "Parametrizacion/Almacen/Bodega/crear");
    $router->setRoute("parametrizacion/almacen/bodega/ver/", "Parametrizacion/Almacen/Bodega/ver");

    /* Grupo de inventario */
    $router->setRoute("parametrizacion/almacen/grupo-inventario/crear/", "Parametrizacion/Almacen/GrupoInventario/crear");
    $router->setRoute("parametrizacion/almacen/grupo-inventario/buscar/", "Parametrizacion/Almacen/GrupoInventario/buscar");
    $router->setRoute("parametrizacion/almacen/grupo-inventario/ver/", "Parametrizacion/Almacen/GrupoInventario/ver");

    /* ACTIVOS FIJOS */

    /* CONTABILIDAD */

    //Parametrización de estados financieros
    $router->setRoute("parametrizacion/contabilidad/estados-financieros/menu/", "Parametrizacion/Contabilidad/EstadosFinancieros/menu");
    $router->setRoute("parametrizacion/contabilidad/estados-financieros/situacion-financiera/", "Parametrizacion/Contabilidad/EstadosFinancieros/situacionFinanciera");
    $router->setRoute("parametrizacion/contabilidad/estados-financieros/resultados/", "Parametrizacion/Contabilidad/EstadosFinancieros/resultados");

    /* PRESUPUESTO */

    //Dependencias
    $router->setRoute("parametrizacion/presupuesto/dependencias/buscar/", "Parametrizacion/Presupuesto/Dependencias/buscar");
    $router->setRoute("parametrizacion/presupuesto/dependencias/ver/", "Parametrizacion/Presupuesto/Dependencias/ver");
    $router->setRoute("parametrizacion/presupuesto/dependencias/crear/", "Parametrizacion/Presupuesto/Dependencias/crear");

    //Secciones presupuestales
    $router->setRoute("parametrizacion/presupuesto/secciones-presupuestales/buscar/", "Parametrizacion/Presupuesto/SeccionesPresupuestales/buscar");
    $router->setRoute("parametrizacion/presupuesto/secciones-presupuestales/ver/", "Parametrizacion/Presupuesto/SeccionesPresupuestales/ver");
    $router->setRoute("parametrizacion/presupuesto/secciones-presupuestales/crear/", "Parametrizacion/Presupuesto/SeccionesPresupuestales/crear");

    //Parámetros
    $router->setRoute("parametrizacion/presupuesto/formatos-fut/menu/", "Parametrizacion/Presupuesto/FormatosFut/menu");
    $router->setRoute("parametrizacion/presupuesto/formatos-fut/codigos/crear/", "Parametrizacion/Presupuesto/FormatosFut/crearCodigo");
    $router->setRoute("parametrizacion/presupuesto/formatos-fut/codigos/ver/", "Parametrizacion/Presupuesto/FormatosFut/verCodigo");
    $router->setRoute("parametrizacion/presupuesto/formatos-fut/codigos/buscar/", "Parametrizacion/Presupuesto/FormatosFut/buscarCodigo");

    $router->setRoute("parametrizacion/presupuesto/formatos-fut/fuentes/crear/", "Parametrizacion/Presupuesto/FormatosFut/crearFuente");
    $router->setRoute("parametrizacion/presupuesto/formatos-fut/fuentes/ver/", "Parametrizacion/Presupuesto/FormatosFut/verFuente");
    $router->setRoute("parametrizacion/presupuesto/formatos-fut/fuentes/buscar/", "Parametrizacion/Presupuesto/FormatosFut/buscarFuente");

    $router->setRoute("parametrizacion/presupuesto/formatos-fut/formatos/crear/", "Parametrizacion/Presupuesto/FormatosFut/crearFormato"); // @storage-path not-storage: route URL, not a file path
    $router->setRoute("parametrizacion/presupuesto/formatos-fut/formatos/ver/", "Parametrizacion/Presupuesto/FormatosFut/verFormato"); // @storage-path not-storage: route URL, not a file path
    $router->setRoute("parametrizacion/presupuesto/formatos-fut/formatos/buscar/", "Parametrizacion/Presupuesto/FormatosFut/buscarFormato"); // @storage-path not-storage: route URL, not a file path
    
    $router->setRoute("parametrizacion/presupuesto/parametros/menu/", "Parametrizacion/Presupuesto/Parametros/menu");
    $router->setRoute("parametrizacion/presupuesto/parametros/rubro/", "Parametrizacion/Presupuesto/Parametros/rubro");
    $router->setRoute("parametrizacion/presupuesto/plantillas-contrato/", "Parametrizacion/Presupuesto/PlantillasContrato/plantillas");

    /* PLANEACION */

    //Periodos de gobierno
    $router->setRoute("parametrizacion/planeacion/periodos-gobierno/buscar/", "Parametrizacion/Planeacion/PeriodosGobierno/buscar");
    $router->setRoute("parametrizacion/planeacion/periodos-gobierno/crear/", "Parametrizacion/Planeacion/PeriodosGobierno/crear");
    $router->setRoute("parametrizacion/planeacion/periodos-gobierno/ver/", "Parametrizacion/Planeacion/PeriodosGobierno/ver");

    //Plan de desarrollo
    $router->setRoute("parametrizacion/planeacion/plan-desarrollo/buscar/", "Parametrizacion/Planeacion/PlanDesarrollo/buscar");
    $router->setRoute("parametrizacion/planeacion/plan-desarrollo/crear/", "Parametrizacion/Planeacion/PlanDesarrollo/crear");
    $router->setRoute("parametrizacion/planeacion/plan-desarrollo/ver/", "Parametrizacion/Planeacion/PlanDesarrollo/ver");

    //Líneas estratégicas
    $router->setRoute("parametrizacion/planeacion/lineas-estrategicas/buscar/", "Parametrizacion/Planeacion/LineasEstrategicas/buscar");
    $router->setRoute("parametrizacion/planeacion/lineas-estrategicas/crear/", "Parametrizacion/Planeacion/LineasEstrategicas/crear");
    $router->setRoute("parametrizacion/planeacion/lineas-estrategicas/ver/", "Parametrizacion/Planeacion/LineasEstrategicas/ver");

    /* Tesorería */
    $router->setRoute("parametrizacion/tesoreria/parametros/", "Parametrizacion/Tesoreria/ParametrosTesoreria/editar");
?>
