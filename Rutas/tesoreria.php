<?php
    /* Pagos */

    //Pagos de nómina
    $router->setRoute("tesoreria/pagos/nomina/menu/","Tesoreria/Pagos/EgresoNomina/EgresoNomina/menu");
    $router->setRoute("tesoreria/pagos/nomina/empleados/crear/","Tesoreria/Pagos/EgresoNomina/EgresoNomina/crearEmpleados");
    $router->setRoute("tesoreria/pagos/nomina/planilla/crear/","Tesoreria/Pagos/EgresoNomina/EgresoNomina/crearPlanilla");
    $router->setRoute("tesoreria/pagos/nomina/descuentos/crear/","Tesoreria/Pagos/EgresoNomina/EgresoNomina/crearDescuentos");

    $router->setRoute("tesoreria/pagos/nomina/empleados/ver/","Tesoreria/Pagos/EgresoNomina/EgresoNomina/verEmpleados");
    $router->setRoute("tesoreria/pagos/nomina/planilla/ver/","Tesoreria/Pagos/EgresoNomina/EgresoNomina/verPlanilla");
    $router->setRoute("tesoreria/pagos/nomina/descuentos/ver/","Tesoreria/Pagos/EgresoNomina/EgresoNomina/verDescuentos");

    $router->setRoute("tesoreria/pagos/nomina/empleados/buscar/","Tesoreria/Pagos/EgresoNomina/EgresoNomina/buscarEmpleados");
    $router->setRoute("tesoreria/pagos/nomina/planilla/buscar/","Tesoreria/Pagos/EgresoNomina/EgresoNomina/buscarPlanilla");
    $router->setRoute("tesoreria/pagos/nomina/descuentos/buscar/","Tesoreria/Pagos/EgresoNomina/EgresoNomina/buscarDescuentos");

    $router->setRoute("tesoreria/pagos/nomina/empleados/pdf/","Tesoreria/Pagos/EgresoNomina/EgresoNomina/pdf");
    $router->setRoute("tesoreria/pagos/nomina/planilla/pdf/","Tesoreria/Pagos/EgresoNomina/EgresoNomina/pdf");
    $router->setRoute("tesoreria/pagos/nomina/descuentos/pdf/","Tesoreria/Pagos/EgresoNomina/EgresoNomina/pdf");

    //Pago terceros
    $router->setRoute("tesoreria/pagos/terceros/crear/","Tesoreria/Pagos/PagoTerceros/PagoTerceros/crear");
    $router->setRoute("tesoreria/pagos/terceros/buscar/","Tesoreria/Pagos/PagoTerceros/PagoTerceros/buscar");
    $router->setRoute("tesoreria/pagos/terceros/ver/","Tesoreria/Pagos/PagoTerceros/PagoTerceros/ver");
    $router->setRoute("tesoreria/pagos/terceros/pdf/","Tesoreria/Pagos/PagoTerceros/PagoTerceros/pdf");

    //$router->setRoute("tesoreria/informes/egresos/","Tesoreria/Informes/InformeEgresos/informe");

    //Predial
    $router->setRoute("tesoreria/predial/reconocimiento/","Tesoreria/Predial/ReconocimientoLiquidacion/reconocimiento");

    /* Recaudos */
    $router->setRoute("tesoreria/recaudos/transferencia/buscar/","Tesoreria/Recaudos/RecaudoTransferencia/buscar");
    $router->setRoute("tesoreria/recaudos/transferencia/crear/","Tesoreria/Recaudos/RecaudoTransferencia/crear");
    $router->setRoute("tesoreria/recaudos/transferencia/ver/","Tesoreria/Recaudos/RecaudoTransferencia/ver");
    $router->setRoute("tesoreria/recaudos/transferencia/pdf/","Tesoreria/Recaudos/RecaudoTransferencia/pdf");

    
    $router->setRoute("tesoreria/recaudos/ingresos-internos/buscar/","Tesoreria/Recaudos/RecaudoIngresosInternos/buscar");
    $router->setRoute("tesoreria/recaudos/ingresos-internos/crear/","Tesoreria/Recaudos/RecaudoIngresosInternos/crear");
    $router->setRoute("tesoreria/recaudos/ingresos-internos/ver/","Tesoreria/Recaudos/RecaudoIngresosInternos/ver");
    $router->setRoute("tesoreria/recaudos/ingresos-internos/pdf/","Tesoreria/Recaudos/RecaudoIngresosInternos/pdf");
    
    $router->setRoute("tesoreria/liquidaciones/ingresos-internos/buscar/","Tesoreria/Recaudos/LiquidacionIngresosInternos/buscar");
    $router->setRoute("tesoreria/liquidaciones/ingresos-internos/crear/","Tesoreria/Recaudos/LiquidacionIngresosInternos/crear");
    $router->setRoute("tesoreria/liquidaciones/ingresos-internos/ver/","Tesoreria/Recaudos/LiquidacionIngresosInternos/ver");
    $router->setRoute("tesoreria/liquidaciones/ingresos-internos/pdf/","Tesoreria/Recaudos/LiquidacionIngresosInternos/pdf");

    $router->setRoute("tesoreria/liquidaciones/transferencia/buscar/","Tesoreria/Recaudos/LiquidacionTransferencia/buscar");
    $router->setRoute("tesoreria/liquidaciones/transferencia/crear/","Tesoreria/Recaudos/LiquidacionTransferencia/crear");
    $router->setRoute("tesoreria/liquidaciones/transferencia/ver/","Tesoreria/Recaudos/LiquidacionTransferencia/ver");
    $router->setRoute("tesoreria/liquidaciones/transferencia/pdf/","Tesoreria/Recaudos/LiquidacionTransferencia/pdf");

    //Otros recaudos
    $router->setRoute("tesoreria/ingresos/otros-recaudos/ver/","Tesoreria/Ingresos/OtrosRecaudos/ver");
    $router->setRoute("tesoreria/ingresos/otros-recaudos/crear/","Tesoreria/Ingresos/OtrosRecaudos/crear");
    $router->setRoute("tesoreria/ingresos/otros-recaudos/buscar/","Tesoreria/Ingresos/OtrosRecaudos/buscar");
    $router->setRoute("tesoreria/ingresos/otros-recaudos/pdf/","Tesoreria/Ingresos/OtrosRecaudos/pdf");

    $router->setRoute("tesoreria/recaudo/recaudo-archivo-plano/crear/", "Tesoreria/Recaudo/RecaudoArchivoPlano/crear");
    /* ICA */

    //Retenciones
    $router->setRoute("tesoreria/ica/buscar/","Tesoreria/Ica/Retenciones/buscar");
    $router->setRoute("tesoreria/ica/crear/","Tesoreria/Ica/Retenciones/crear");
    $router->setRoute("tesoreria/ica/ver/","Tesoreria/Ica/Retenciones/ver");
    $router->setRoute("tesoreria/ica/pdf/","Tesoreria/Ica/Retenciones/pdf");
    

    /* SCAFFOLD:InformeRetenciones — Informe de retenciones */
    $router->setRoute("tesoreria/informes/retenciones/menu/", "Tesoreria/Informes/InformeRetenciones/menu");
    $router->setRoute("tesoreria/informes/retenciones/general/", "Tesoreria/Informes/InformeRetenciones/general");
    $router->setRoute("tesoreria/informes/retenciones/detallado/", "Tesoreria/Informes/InformeRetenciones/detallado");
    /* /SCAFFOLD:InformeRetenciones */

    $router->setRoute("tesoreria/informes/reporte-legalizaciones/reporte/", "Tesoreria/Informes/ReporteLegalizaciones/reporte");

    $router->setRoute("tesoreria/informes/informe-ica-actividad/reporte/","Tesoreria/Informes/InformeIcaActividad/informeIcaActividad");

    $router->setRoute("tesoreria/informes/informe-cargue-contratos/reporte/","Tesoreria/Informes/InformeCargueContratos/InformeCargueContratos");

    
    /* SCAFFOLD:ReversionOtrosTributos — Reversion liquidaci�n otros tributos */
    $router->setRoute("tesoreria/recaudos/reversion-otros-tributos/crear/", "Tesoreria/Recaudos/ReversionOtrosTributos/crear");
    /* /SCAFFOLD:ReversionOtrosTributos */

    //Informe de retenciones
    $router->setRoute("tesoreria/herramientas/declaracion-retenciones/menu/","Tesoreria/Herramientas/DeclaracionRetenciones/menu");
    $router->setRoute("tesoreria/herramientas/declaracion-retenciones/por-documento/","Tesoreria/Herramientas/DeclaracionRetenciones/documento");
    $router->setRoute("tesoreria/herramientas/declaracion-retenciones/por-banco/","Tesoreria/Herramientas/DeclaracionRetenciones/banco");
    $router->setRoute("tesoreria/herramientas/declaracion-retenciones/exportar/","Tesoreria/Herramientas/DeclaracionRetenciones/exportar");
?>
