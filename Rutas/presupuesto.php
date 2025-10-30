<?php
    /* Modificaciones */

    //Adición
    $router->setRoute("presupuesto/modificaciones/adicion/crear/","Presupuesto/Modificaciones/Adicion/crear");
    $router->setRoute("presupuesto/modificaciones/adicion/buscar/","Presupuesto/Modificaciones/Adicion/buscar");
    $router->setRoute("presupuesto/modificaciones/adicion/ver/","Presupuesto/Modificaciones/Adicion/ver");
    
    /* Procesos */
    $router->setRoute("presupuesto/procesos/cdp/nomina/crear/","Presupuesto/Procesos/Cdp/CdpNomina/CdpNomina/crear");
    $router->setRoute("presupuesto/procesos/cdp/nomina/buscar/","Presupuesto/Procesos/Cdp/CdpNomina/CdpNomina/buscar");
    $router->setRoute("presupuesto/procesos/cdp/nomina/ver/","Presupuesto/Procesos/Cdp/CdpNomina/CdpNomina/ver");
    
    /* Reportes */

    //Ejecuciones presupuestales
    $router->setRoute("presupuesto/reportes/ejecuciones/gastos/","Presupuesto/Reportes/Ejecuciones/EjecucionGastosPtto/reporte");
?>
