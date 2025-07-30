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

    //Nómina
    $router->setRoute("gestion-humana/procesos/nomina/retroactivos/","GestionHumana/Procesos/Nomina/Retroactivos/Retroactivos/crear");

    /* Reportes */

    //Reporte de nómina por entidad
    $router->setRoute("gestion-humana/reportes/nomina-entidad/","GestionHumana/Reportes/ReporteEntidad/nominas");
    $router->setRoute("gestion-humana/reportes/nomina-entidad-pdf/","GestionHumana/Reportes/ReporteEntidad/pdf");
?>
