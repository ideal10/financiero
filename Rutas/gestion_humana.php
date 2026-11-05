<?php
    /* Procesos */

    //Contratos
    $router->setRoute("gestion-humana/procesos/contratos/menu/","GestionHumana/Procesos/Contratos/ContratosMenu/menu");

    $router->setRoute("gestion-humana/procesos/contratos/contratos-laborales/crear/","GestionHumana/Procesos/Contratos/ContratosLaborales/ContratosLaborales/crear");
    $router->setRoute("gestion-humana/procesos/contratos/contratos-laborales/ver/","GestionHumana/Procesos/Contratos/ContratosLaborales/ContratosLaborales/ver");
    $router->setRoute("gestion-humana/procesos/contratos/contratos-laborales/buscar/","GestionHumana/Procesos/Contratos/ContratosLaborales/ContratosLaborales/buscar");
    $router->setRoute("gestion-humana/procesos/contratos/contratos-laborales/pdf/","GestionHumana/Procesos/Contratos/ContratosLaborales/ContratosLaborales/pdf");
    
    $router->setRoute("gestion-humana/procesos/contratos/motivos-retiro/buscar/","GestionHumana/Procesos/Contratos/MotivosRetiro/MotivosRetiro/buscar");
    $router->setRoute("gestion-humana/procesos/contratos/motivos-retiro/crear/","GestionHumana/Procesos/Contratos/MotivosRetiro/MotivosRetiro/crear");
    $router->setRoute("gestion-humana/procesos/contratos/motivos-retiro/ver/","GestionHumana/Procesos/Contratos/MotivosRetiro/MotivosRetiro/ver");

    $router->setRoute("gestion-humana/procesos/contratos/contratos-novedades/buscar/","GestionHumana/Procesos/Contratos/ContratosNovedades/ContratosNovedades/buscar");
    $router->setRoute("gestion-humana/procesos/contratos/contratos-novedades/crear/","GestionHumana/Procesos/Contratos/ContratosNovedades/ContratosNovedades/crear");
    $router->setRoute("gestion-humana/procesos/contratos/contratos-novedades/ver/","GestionHumana/Procesos/Contratos/ContratosNovedades/ContratosNovedades/ver");

    /**Nómina */

    $router->setRoute("gestion-humana/procesos/nomina/menu/","GestionHumana/Procesos/Nomina/NominaMenu/menu");
    //Descuentos
    $router->setRoute("gestion-humana/procesos/nomina/descuentos/buscar/","GestionHumana/Procesos/Nomina/Descuentos/Descuentos/buscar");
    $router->setRoute("gestion-humana/procesos/nomina/descuentos/crear/","GestionHumana/Procesos/Nomina/Descuentos/Descuentos/crear");
    $router->setRoute("gestion-humana/procesos/nomina/descuentos/ver/","GestionHumana/Procesos/Nomina/Descuentos/Descuentos/ver");
    $router->setRoute("gestion-humana/procesos/nomina/descuentos/plantilla/","GestionHumana/Procesos/Nomina/Descuentos/Descuentos/plantilla");
    //Vacaciones
    $router->setRoute("gestion-humana/procesos/nomina/vacaciones/buscar/","GestionHumana/Procesos/Nomina/Vacaciones/Vacaciones/buscar");
    $router->setRoute("gestion-humana/procesos/nomina/vacaciones/crear/","GestionHumana/Procesos/Nomina/Vacaciones/Vacaciones/crear");
    $router->setRoute("gestion-humana/procesos/nomina/vacaciones/ver/","GestionHumana/Procesos/Nomina/Vacaciones/Vacaciones/ver");
    //Incapacidades
    $router->setRoute("gestion-humana/procesos/nomina/incapacidades/buscar/","GestionHumana/Procesos/Nomina/Incapacidades/Incapacidades/buscar");
    $router->setRoute("gestion-humana/procesos/nomina/incapacidades/crear/","GestionHumana/Procesos/Nomina/Incapacidades/Incapacidades/crear");
    $router->setRoute("gestion-humana/procesos/nomina/incapacidades/ver/","GestionHumana/Procesos/Nomina/Incapacidades/Incapacidades/ver");
    //Preliquidaciones
    $router->setRoute("gestion-humana/procesos/nomina/preliquidacion/buscar/","GestionHumana/Procesos/Nomina/Preliquidacion/Preliquidacion/buscar");
    $router->setRoute("gestion-humana/procesos/nomina/preliquidacion/crear/","GestionHumana/Procesos/Nomina/Preliquidacion/Preliquidacion/crear");
    $router->setRoute("gestion-humana/procesos/nomina/preliquidacion/ver/","GestionHumana/Procesos/Nomina/Preliquidacion/Preliquidacion/ver");
    //Retenciones
    $router->setRoute("gestion-humana/procesos/nomina/retenciones/buscar/","GestionHumana/Procesos/Nomina/Retenciones/Retenciones/buscar");
    $router->setRoute("gestion-humana/procesos/nomina/retenciones/crear/","GestionHumana/Procesos/Nomina/Retenciones/Retenciones/crear");
    $router->setRoute("gestion-humana/procesos/nomina/retenciones/ver/","GestionHumana/Procesos/Nomina/Retenciones/Retenciones/ver");
    //Pagos
    $router->setRoute("gestion-humana/procesos/nomina/pagos/buscar/","GestionHumana/Procesos/Nomina/Liquidacion/Liquidacion/buscar");
    $router->setRoute("gestion-humana/procesos/nomina/pagos/crear/","GestionHumana/Procesos/Nomina/Liquidacion/Liquidacion/crear");
    $router->setRoute("gestion-humana/procesos/nomina/pagos/ver/","GestionHumana/Procesos/Nomina/Liquidacion/Liquidacion/ver");
    $router->setRoute("gestion-humana/procesos/nomina/pagos/excel/","GestionHumana/Procesos/Nomina/Liquidacion/Liquidacion/excel");
    $router->setRoute("gestion-humana/procesos/nomina/liquidacion-pdf/","GestionHumana/Procesos/Nomina/Liquidacion/Liquidacion/pdf");
    $router->setRoute("gestion-humana/procesos/nomina/liquidacion-excel/","GestionHumana/Procesos/Nomina/Liquidacion/Liquidacion/excel");
    //Planilla
    $router->setRoute("gestion-humana/procesos/nomina/planilla/buscar/","GestionHumana/Procesos/Nomina/Liquidacion/Liquidacion/buscarPlanilla");
    $router->setRoute("gestion-humana/procesos/nomina/planilla/crear/","GestionHumana/Procesos/Nomina/Liquidacion/Liquidacion/crearPlanilla");
    $router->setRoute("gestion-humana/procesos/nomina/planilla/ver/","GestionHumana/Procesos/Nomina/Liquidacion/Liquidacion/verPlanilla");
    //Solicitud cdp
    $router->setRoute("gestion-humana/procesos/nomina/solicitud/buscar/","GestionHumana/Procesos/Nomina/Solicitud/Solicitud/buscar");
    $router->setRoute("gestion-humana/procesos/nomina/solicitud/crear/","GestionHumana/Procesos/Nomina/Solicitud/Solicitud/crear");
    $router->setRoute("gestion-humana/procesos/nomina/solicitud/ver/","GestionHumana/Procesos/Nomina/Solicitud/Solicitud/ver");
    $router->setRoute("gestion-humana/procesos/nomina/solicitud/pdf/","GestionHumana/Procesos/Nomina/Solicitud/Solicitud/pdf");
    //Aprobar
    $router->setRoute("gestion-humana/procesos/nomina/aprobar/buscar/","GestionHumana/Procesos/Nomina/Aprobar/Aprobar/buscar");
    $router->setRoute("gestion-humana/procesos/nomina/aprobar/crear/","GestionHumana/Procesos/Nomina/Aprobar/Aprobar/crear");
    $router->setRoute("gestion-humana/procesos/nomina/aprobar/ver/","GestionHumana/Procesos/Nomina/Aprobar/Aprobar/ver");
    $router->setRoute("gestion-humana/procesos/nomina/aprobar/pdf/","GestionHumana/Procesos/Nomina/Aprobar/Aprobar/pdf");
    //Otros
    $router->setRoute("gestion-humana/procesos/nomina/validar/","GestionHumana/Procesos/Nomina/Validar/Validar/ver");
    $router->setRoute("gestion-humana/procesos/nomina/retroactivos/","GestionHumana/Procesos/Nomina/Retroactivos/Retroactivos/crear");

    /* Reportes */

    //Reporte de nómina por entidad
    $router->setRoute("gestion-humana/reportes/nomina-entidad/","GestionHumana/Reportes/ReporteEntidad/nominas");
    $router->setRoute("gestion-humana/reportes/nomina-entidad-pdf/","GestionHumana/Reportes/ReporteEntidad/pdf");

    $router->setRoute("gestion-humana/reportes/desprendible/","GestionHumana/Reportes/DesprendibleNomina/reporte");

    $router->setRoute("gestion-humana/reportes/reportes-nomina/","GestionHumana/Reportes/ReportesNomina/index");
    $router->setRoute("gestion-humana/reportes/reportes-nomina-pdf/","GestionHumana/Reportes/ReportesNomina/pdf");
    $router->setRoute("gestion-humana/reportes/reportes-nomina-excel/","GestionHumana/Reportes/ReportesNomina/excel");

    $router->setRoute("gestion-humana/reportes/reporte-descuentos-globalizado/reporte/","GestionHumana/Reportes/ReporteDescuentosGlobalizado/ReporteDescuentosGlobalizado");

    $router->setRoute("gestion-humana/reportes/reporte-variables-pago/reporte/","GestionHumana/Reportes/ReporteVariablesPago/ReporteVariablesPago");
?>
