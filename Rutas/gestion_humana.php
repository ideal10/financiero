<?php
    /* Procesos */

    //Nómina
    $router->setRoute("gestion-humana/procesos/nomina/retroactivos/","GestionHumana/Procesos/Nomina/RetroActivos/RetroActivos/crear");

    /* Reportes */

    //Reporte de nómina por entidad
    $router->setRoute("gestion-humana/reportes/nomina-entidad/","GestionHumana/Reportes/ReporteEntidad/nominas");
    $router->setRoute("gestion-humana/reportes/nomina-entidad-pdf/","GestionHumana/Reportes/ReporteEntidad/pdf");
?>
