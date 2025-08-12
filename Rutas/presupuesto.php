<?php
    /* Procesos */
    $router->setRoute("presupuesto/procesos/cdp/nomina/crear/","Presupuesto/Procesos/Cdp/CdpNomina/CdpNomina/crear");
    $router->setRoute("presupuesto/procesos/cdp/nomina/buscar/","Presupuesto/Procesos/Cdp/CdpNomina/CdpNomina/buscar");
    $router->setRoute("presupuesto/procesos/cdp/nomina/ver/","Presupuesto/Procesos/Cdp/CdpNomina/CdpNomina/ver");
    
    /* Reportes */

    //Ejecuciones presupuestales
    $router->setRoute("presupuesto/reportes/ejecuciones/gastos/","Presupuesto/Reportes/Ejecuciones/EjecucionGastosPtto/reporte");
?>
