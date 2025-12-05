<?php

    /* Procesos */

    //Plan indicativo
    $router->setRoute("planeacion/procesos/plan-indicativo/buscar/", "Planeacion/Procesos/PlanIndicativo/buscar");
    $router->setRoute("planeacion/procesos/plan-indicativo/ver/", "Planeacion/Procesos/PlanIndicativo/ver");
    $router->setRoute("planeacion/procesos/plan-indicativo/crear/", "Planeacion/Procesos/PlanIndicativo/crear");

    //Banco de proyectos
    $router->setRoute("planeacion/procesos/banco-proyectos/buscar/", "Planeacion/Procesos/BancoProyectos/buscar");
    $router->setRoute("planeacion/procesos/banco-proyectos/ver/", "Planeacion/Procesos/BancoProyectos/ver");
    $router->setRoute("planeacion/procesos/banco-proyectos/crear/", "Planeacion/Procesos/BancoProyectos/crear");

    //Certificado de proyecto
    $router->setRoute("planeacion/procesos/certificado-proyecto/buscar/", "Planeacion/Procesos/CertificadoProyecto/buscar");
    $router->setRoute("planeacion/procesos/certificado-proyecto/ver/", "Planeacion/Procesos/CertificadoProyecto/ver");
    $router->setRoute("planeacion/procesos/certificado-proyecto/crear/", "Planeacion/Procesos/CertificadoProyecto/crear");
    $router->setRoute("planeacion/procesos/certificado-proyecto/pdf/", "Planeacion/Procesos/CertificadoProyecto/pdf");

    
    /* Reportes */

    //Informe SGP
    $router->setRoute("planeacion/reportes/informe-sgp/buscar/", "Planeacion/Reportes/InformeSgp/buscar");
?>