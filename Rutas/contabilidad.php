<?php
    /* Recursos */

    //Catalogo de cuentas
    $router->setRoute("contabilidad/recursos/catalogo-cuentas/buscar/","Contabilidad/Recursos/CatalogoCuentas/buscar");
    $router->setRoute("contabilidad/recursos/catalogo-cuentas/crear/","Contabilidad/Recursos/CatalogoCuentas/crear");
    $router->setRoute("contabilidad/recursos/catalogo-cuentas/ver/","Contabilidad/Recursos/CatalogoCuentas/ver");


    /* Procesos */

    //Comprobante
    $router->setRoute("contabilidad/procesos/comprobantes/buscar/","Contabilidad/Procesos/Comprobante/buscar");
    $router->setRoute("contabilidad/procesos/comprobantes/crear/","Contabilidad/Procesos/Comprobante/crear");

    /* Reportes */
    $router->setRoute("contabilidad/reportes/estados-financieros/menu/","Contabilidad/Reportes/EstadosFinancieros/menu");
    $router->setRoute("contabilidad/reportes/estados-financieros/situacion-financiera/","Contabilidad/Reportes/EstadosFinancieros/situacionFinanciera");
    $router->setRoute("contabilidad/reportes/estados-financieros/resultados/","Contabilidad/Reportes/EstadosFinancieros/resultados");

    /* Herramientas */
    $router->setRoute("contabilidad/herramientas/estado-comprobantes/liquidaciones-sin-recaudo/reporte/","Contabilidad/Herramientas/EstadoComprobantes/LiquidacionesSinRecaudo/liquidacionSinRecaudo"); 


    /* Reflejar documentos */
    $router->setRoute("contabilidad/herramientas/reflejar/egreso-nomina/buscar/","Contabilidad/Herramientas/Reflejar/EgresoNomina/EgresoNomina/buscar");
    $router->setRoute("contabilidad/herramientas/reflejar/egreso-nomina/ver/","Contabilidad/Herramientas/Reflejar/EgresoNomina/EgresoNomina/ver");

    $router->setRoute("contabilidad/herramientas/reflejar/aprobar-nomina/buscar/","Contabilidad/Herramientas/Reflejar/AprobarNomina/AprobarNomina/buscar");
    $router->setRoute("contabilidad/herramientas/reflejar/aprobar-nomina/ver/","Contabilidad/Herramientas/Reflejar/AprobarNomina/AprobarNomina/ver");
?>
