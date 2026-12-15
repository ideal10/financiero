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

    //Caja menor
    $router->setRoute( "tesoreria/pagos/gestion-caja-menor/menu/","Tesoreria/Pagos/GestionCajaMenor/GestionCajaMenor/menu");
    $router->setRoute( "tesoreria/pagos/acuerdo-caja-menor/buscar/","Tesoreria/Pagos/GestionCajaMenor/AcuerdoCajaMenor/buscar");
    $router->setRoute( "tesoreria/pagos/egreso-caja-menor/buscar/","Tesoreria/Pagos/GestionCajaMenor/EgresoCajaMenor/buscar");
    $router->setRoute( "tesoreria/pagos/egreso-caja-menor/crear/","Tesoreria/Pagos/GestionCajaMenor/EgresoCajaMenor/crear");
    $router->setRoute( "tesoreria/pagos/egreso-caja-menor/ver/","Tesoreria/Pagos/GestionCajaMenor/EgresoCajaMenor/ver");
    $router->setRoute( "tesoreria/pagos/comprobante-caja-menor/buscar/","Tesoreria/Pagos/GestionCajaMenor/ComprobanteCajaMenor/buscar");
    $router->setRoute( "tesoreria/pagos/comprobante-caja-menor/crear/","Tesoreria/Pagos/GestionCajaMenor/ComprobanteCajaMenor/crear");
    $router->setRoute( "tesoreria/pagos/comprobante-caja-menor/ver/","Tesoreria/Pagos/GestionCajaMenor/ComprobanteCajaMenor/ver");
    
    //Obligaciones
    $router->setRoute("tesoreria/pagos/obligaciones/crear/","Tesoreria/Pagos/Obligaciones/Obligaciones/crear");
    $router->setRoute("tesoreria/pagos/obligaciones/buscar/","Tesoreria/Pagos/Obligaciones/Obligaciones/buscar");
    $router->setRoute("tesoreria/pagos/obligaciones/ver/","Tesoreria/Pagos/Obligaciones/Obligaciones/ver");
    $router->setRoute("tesoreria/pagos/obligaciones/pdf/","Tesoreria/Pagos/Obligaciones/Obligaciones/pdf");

    //Cambio de banco
    $router->setRoute("tesoreria/cambio-banco/menu/","Tesoreria/Herramientas/CambioBancoMenu/menu");
    $router->setRoute("tesoreria/cambio-banco/egresos/buscar/","Tesoreria/Pagos/CambioBancoEgreso/buscar");
    $router->setRoute("tesoreria/cambio-banco/egresos/ver/","Tesoreria/Pagos/CambioBancoEgreso/ver");
    $router->setRoute("tesoreria/cambio-banco/egresos-nomina/buscar/","Tesoreria/Pagos/CambioBancoEgresoNomina/buscar");
    $router->setRoute("tesoreria/cambio-banco/egresos-nomina/ver/","Tesoreria/Pagos/CambioBancoEgresoNomina/ver");
    $router->setRoute("tesoreria/cambio-banco/recibos-caja/buscar/","Tesoreria/Recaudos/CambioBancoRecibo/buscar");
    $router->setRoute("tesoreria/cambio-banco/recibos-caja/ver/","Tesoreria/Recaudos/CambioBancoRecibo/ver");
    $router->setRoute("tesoreria/cambio-banco/recaudos-transferencia/buscar/","Tesoreria/Recaudos/CambioBancoRecaudoTransferencia/buscar");
    $router->setRoute("tesoreria/cambio-banco/recaudos-transferencia/ver/","Tesoreria/Recaudos/CambioBancoRecaudoTransferencia/ver");
    $router->setRoute("tesoreria/cambio-banco/ingresos-internos/buscar/","Tesoreria/Recaudos/CambioBancoIngresoInterno/buscar");
    $router->setRoute("tesoreria/cambio-banco/ingresos-internos/ver/","Tesoreria/Recaudos/CambioBancoIngresoInterno/ver");

    //Predial
    $router->setRoute("tesoreria/predial/reconocimiento/","Tesoreria/Predial/ReconocimientoLiquidacion/reconocimiento");

    /* Recaudos */
    $router->setRoute("tesoreria/recaudos/transferencia/buscar/","Tesoreria/Recaudos/Recaudos/buscarTransferencia");
    $router->setRoute("tesoreria/recaudos/transferencia/crear/","Tesoreria/Recaudos/Recaudos/crearTransferencia");
    $router->setRoute("tesoreria/recaudos/transferencia/ver/","Tesoreria/Recaudos/Recaudos/verTransferencia");
    $router->setRoute("tesoreria/recaudos/transferencia/pdf/","Tesoreria/Recaudos/Recaudos/pdf");

    $router->setRoute("tesoreria/recaudos/ingresos-internos/buscar/","Tesoreria/Recaudos/Recaudos/buscar");
    $router->setRoute("tesoreria/recaudos/ingresos-internos/crear/","Tesoreria/Recaudos/Recaudos/crear");
    $router->setRoute("tesoreria/recaudos/ingresos-internos/ver/","Tesoreria/Recaudos/Recaudos/ver");
    $router->setRoute("tesoreria/recaudos/ingresos-internos/pdf/","Tesoreria/Recaudos/Recaudos/pdf");
    
    $router->setRoute("tesoreria/liquidaciones/ingresos-internos/buscar/","Tesoreria/Recaudos/Liquidaciones/buscar");
    $router->setRoute("tesoreria/liquidaciones/ingresos-internos/crear/","Tesoreria/Recaudos/Liquidaciones/crear");
    $router->setRoute("tesoreria/liquidaciones/ingresos-internos/ver/","Tesoreria/Recaudos/Liquidaciones/ver");
    $router->setRoute("tesoreria/liquidaciones/ingresos-internos/pdf/","Tesoreria/Recaudos/Liquidaciones/pdf");
    $router->setRoute("tesoreria/liquidaciones/reversion-liquidacion-ingresos-internos/crear/", "Tesoreria/Recaudos/ReversionLiquidacionIngresosInternos/crear");

    $router->setRoute("tesoreria/liquidaciones/transferencia/buscar/","Tesoreria/Recaudos/Liquidaciones/buscarTransferencia");
    $router->setRoute("tesoreria/liquidaciones/transferencia/crear/","Tesoreria/Recaudos/Liquidaciones/crearTransferencia");
    $router->setRoute("tesoreria/liquidaciones/transferencia/ver/","Tesoreria/Recaudos/Liquidaciones/verTransferencia");
    $router->setRoute("tesoreria/liquidaciones/transferencia/pdf/","Tesoreria/Recaudos/Liquidaciones/pdf");
    $router->setRoute("tesoreria/liquidaciones/reversion-liquidacion-recaudo-transferencia/crear/", "Tesoreria/Recaudos/ReversionLiquidacionRecaudoTransferencia/crear");
    $router->setRoute("tesoreria/liquidaciones/bienes-servicios/crear/","Tesoreria/Recaudos/LiquidacionBienesServicios/crear");
    $router->setRoute("tesoreria/liquidaciones/bienes-servicios/buscar/","Tesoreria/Recaudos/LiquidacionBienesServicios/buscar");
    $router->setRoute("tesoreria/liquidaciones/bienes-servicios/ver/","Tesoreria/Recaudos/LiquidacionBienesServicios/ver");
    $router->setRoute("tesoreria/recaudos/bienes-servicios/crear/","Tesoreria/Recaudos/IngresoBienesServicios/crear");
    $router->setRoute("tesoreria/recaudos/bienes-servicios/buscar/","Tesoreria/Recaudos/IngresoBienesServicios/buscar");
    $router->setRoute("tesoreria/recaudos/bienes-servicios/ver/","Tesoreria/Recaudos/IngresoBienesServicios/ver");
    $router->setRoute("tesoreria/recaudos/por-clasificar/crear/","Tesoreria/Recaudos/RecaudoPorClasificar/crear");
    $router->setRoute("tesoreria/recaudos/por-clasificar/buscar/","Tesoreria/Recaudos/RecaudoPorClasificar/buscar");
    $router->setRoute("tesoreria/recaudos/por-clasificar/ver/","Tesoreria/Recaudos/RecaudoPorClasificar/ver");
    $router->setRoute("tesoreria/recaudos/identificar/crear/","Tesoreria/Recaudos/IdentificarRecaudo/crear");
    $router->setRoute("tesoreria/recaudos/identificar/buscar/","Tesoreria/Recaudos/IdentificarRecaudo/buscar");
    $router->setRoute("tesoreria/recaudos/identificar/ver/","Tesoreria/Recaudos/IdentificarRecaudo/ver");
    $router->setRoute("tesoreria/recaudos/recibos-caja/crear/","Tesoreria/Recaudos/ReciboCaja/crear");
    $router->setRoute("tesoreria/recaudos/recibos-caja/buscar/","Tesoreria/Recaudos/ReciboCaja/buscar");
    $router->setRoute("tesoreria/recaudos/recibos-caja/ver/","Tesoreria/Recaudos/ReciboCaja/ver");
    $router->setRoute("tesoreria/recaudos/anular-recibos-caja/buscar/","Tesoreria/Recaudos/AnularReciboCaja/buscar");
    $router->setRoute("tesoreria/recaudos/anular-recibos-caja/ver/","Tesoreria/Recaudos/AnularReciboCaja/ver");

    //Otros recaudos
    $router->setRoute("tesoreria/ingresos/otros-recaudos/ver/","Tesoreria/Ingresos/OtrosRecaudos/ver");
    $router->setRoute("tesoreria/ingresos/otros-recaudos/crear/","Tesoreria/Ingresos/OtrosRecaudos/crear");
    $router->setRoute("tesoreria/ingresos/otros-recaudos/buscar/","Tesoreria/Ingresos/OtrosRecaudos/buscar");
    $router->setRoute("tesoreria/ingresos/otros-recaudos/pdf/","Tesoreria/Ingresos/OtrosRecaudos/pdf");
    $router->setRoute("tesoreria/ingresos/otros-recaudos/factura-pdf/","Tesoreria/Ingresos/OtrosRecaudos/facturaPdf");
    $router->setRoute("tesoreria/recaudos/reversion-otros-tributos/crear/", "Tesoreria/Recaudos/ReversionOtrosTributos/crear");

    $router->setRoute("tesoreria/recaudo/recaudo-archivo-plano/crear/", "Tesoreria/Recaudo/RecaudoArchivoPlano/crear");

    /* ICA */
    $router->setRoute("tesoreria/ica/reversion-liquidacion-ica/crear/", "Tesoreria/Ica/ReversionLiquidacionIca/crear");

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

    $router->setRoute("tesoreria/informes/recaudos-por-clasificar/", "Tesoreria/Informes/ReporteRecaudosPorClasificar/reporte");

    $router->setRoute("tesoreria/informes/informe-ica-actividad/reporte/","Tesoreria/Informes/InformeIcaActividad/informeIcaActividad");


    //Informe de retenciones
    $router->setRoute("tesoreria/herramientas/declaracion-retenciones/menu/","Tesoreria/Herramientas/DeclaracionRetenciones/menu");
    $router->setRoute("tesoreria/herramientas/declaracion-retenciones/por-documento/","Tesoreria/Herramientas/DeclaracionRetenciones/documento");
    $router->setRoute("tesoreria/herramientas/declaracion-retenciones/por-banco/","Tesoreria/Herramientas/DeclaracionRetenciones/banco");
    $router->setRoute("tesoreria/herramientas/declaracion-retenciones/exportar/","Tesoreria/Herramientas/DeclaracionRetenciones/exportar");
?>
