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

    //Inscripción de proyecto
    $router->setRoute("planeacion/procesos/inscripcion-proyecto/buscar/", "Planeacion/Procesos/InscripcionProyecto/buscar");
    $router->setRoute("planeacion/procesos/inscripcion-proyecto/ver/", "Planeacion/Procesos/InscripcionProyecto/ver");
    $router->setRoute("planeacion/procesos/inscripcion-proyecto/crear/", "Planeacion/Procesos/InscripcionProyecto/crear");
    $router->setRoute("planeacion/procesos/inscripcion-proyecto/pdf/", "Planeacion/Procesos/InscripcionProyecto/pdf");

    //Solicitud de proyecto
    $router->setRoute("planeacion/procesos/solicitud-proyecto/buscar/", "Planeacion/Procesos/SolicitudProyecto/buscar");
    $router->setRoute("planeacion/procesos/solicitud-proyecto/ver/", "Planeacion/Procesos/SolicitudProyecto/ver");
    $router->setRoute("planeacion/procesos/solicitud-proyecto/crear/", "Planeacion/Procesos/SolicitudProyecto/crear");
    $router->setRoute("planeacion/procesos/solicitud-proyecto/pdf/", "Planeacion/Procesos/SolicitudProyecto/pdf");

    //Certificado de proyecto
    $router->setRoute("planeacion/procesos/certificado-proyecto/buscar/", "Planeacion/Procesos/CertificadoProyecto/buscar");
    $router->setRoute("planeacion/procesos/certificado-proyecto/ver/", "Planeacion/Procesos/CertificadoProyecto/ver");
    $router->setRoute("planeacion/procesos/certificado-proyecto/crear/", "Planeacion/Procesos/CertificadoProyecto/crear");
    $router->setRoute("planeacion/procesos/certificado-proyecto/pdf/", "Planeacion/Procesos/CertificadoProyecto/pdf");


    //Acto administrativo
    $router->setRoute("planeacion/procesos/acto-administrativo/crear/","Presupuesto/Procesos/ActoAdministrativo/crearActo");
    $router->setRoute("planeacion/procesos/acto-administrativo/ver/","Presupuesto/Procesos/ActoAdministrativo/verActo");
    $router->setRoute("planeacion/procesos/acto-administrativo/buscar/","Presupuesto/Procesos/ActoAdministrativo/buscarActo");

    //Modificaciones
    $router->setRoute("planeacion/procesos/modificacion-proyecto/crear/","Presupuesto/Procesos/Modificaciones/crearModificacion");
    $router->setRoute("planeacion/procesos/modificacion-proyecto/buscar/","Presupuesto/Procesos/Modificaciones/buscarModificacion");
    $router->setRoute("planeacion/procesos/modificacion-proyecto/pdf/","Presupuesto/Procesos/Modificaciones/pdf");
    $router->setRoute("planeacion/procesos/modificacion-proyecto/excel/","Presupuesto/Procesos/Modificaciones/excel");
    
    /* Reportes */

    //POAI
    $router->setRoute("planeacion/reportes/poai/buscar/", "Planeacion/Reportes/Poai/buscar");

    //Seguimiento al plan de desarrollo territorial
    $router->setRoute("planeacion/reportes/seguimiento-pdt/buscar/", "Planeacion/Reportes/SeguimientoPdt/buscar");
    $router->setRoute("planeacion/reportes/seguimiento-pdt-fuentes/buscar/", "Planeacion/Reportes/SeguimientoPdtFuentes/buscar");

    //Informe SGP
    $router->setRoute("planeacion/reportes/informe-sgp/buscar/", "Planeacion/Reportes/InformeSgp/buscar");
?>