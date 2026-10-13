<?php
    /* Sistema */

    //Modulos
    $router->setRoute("administracion/sistema/modulos/buscar/","Administracion/Sistema/Modulos/buscar");
    $router->setRoute("administracion/sistema/modulos/crear/","Administracion/Sistema/Modulos/crear");
    $router->setRoute("administracion/sistema/modulos/ver/","Administracion/Sistema/Modulos/ver");

    //Menú de módulos
    $router->setRoute("administracion/sistema/menu/buscar/","Administracion/Sistema/Menu/buscar");
    $router->setRoute("administracion/sistema/menu/crear/","Administracion/Sistema/Menu/crear");
    $router->setRoute("administracion/sistema/menu/ver/","Administracion/Sistema/Menu/ver");

    //Secciones de menú
    $router->setRoute("administracion/sistema/seccion/buscar/","Administracion/Sistema/Seccion/buscar");
    $router->setRoute("administracion/sistema/seccion/crear/","Administracion/Sistema/Seccion/crear");
    $router->setRoute("administracion/sistema/seccion/ver/","Administracion/Sistema/Seccion/ver");

    //Opciones de menú
    $router->setRoute("administracion/sistema/opcion/buscar/","Administracion/Sistema/Opcion/buscar");
    $router->setRoute("administracion/sistema/opcion/crear/","Administracion/Sistema/Opcion/crear");
    $router->setRoute("administracion/sistema/opcion/ver/","Administracion/Sistema/Opcion/ver");

    //Puente AMS (sin entrada de menú: solo por URL directa)
    $router->setRoute("administracion/sistema/ams-bridge/estado/","Administracion/Sistema/AmsBridge/estado");
    $router->setRoute("administracion/sistema/ams-bridge/comprobar/","Administracion/Sistema/AmsBridge/comprobar");
    $router->setRoute("administracion/sistema/ams-bridge/guardar/","Administracion/Sistema/AmsBridge/guardar");

    //Perfiles
    $router->setRoute("administracion/sistema/perfiles/buscar/","Administracion/Sistema/Perfiles/buscar");
    $router->setRoute("administracion/sistema/perfiles/crear/","Administracion/Sistema/Perfiles/crear");
    $router->setRoute("administracion/sistema/perfiles/ver/","Administracion/Sistema/Perfiles/ver");

    //Usuarios
    $router->setRoute("administracion/sistema/usuarios/perfil/","Administracion/Sistema/Usuarios/perfil");
    $router->setRoute("administracion/sistema/usuarios/buscar/","Administracion/Sistema/Usuarios/buscar");
    $router->setRoute("administracion/sistema/usuarios/crear/","Administracion/Sistema/Usuarios/crear");
    $router->setRoute("administracion/sistema/usuarios/ver/","Administracion/Sistema/Usuarios/ver");

    /* Recursos */

    //Firmas PDF
    $router->setRoute("administracion/recursos/firmas/buscar/","Administracion/Recursos/Firmas/buscar");
    $router->setRoute("administracion/recursos/firmas/crear/","Administracion/Recursos/Firmas/crear");
    $router->setRoute("administracion/recursos/firmas/ver/","Administracion/Recursos/Firmas/ver");

    //Reportes
    $router->setRoute("administracion/reportes/auditoria/","Administracion/Reportes/Auditoria/index");
    $router->setRoute("administracion/reportes/auditoria-pdf/","Administracion/Reportes/Auditoria/pdf");
    $router->setRoute("administracion/reportes/auditoria-excel/","Administracion/Reportes/Auditoria/excel");
?>

