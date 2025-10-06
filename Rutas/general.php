<?php
    $router->setRoute("inicio/","Principal/inicio");
    $router->setRoute("login/","Login/login");

    //Modulos
    $router->setRoute("cont-principal/","Principal/contabilidad");
    $router->setRoute("contra-principal/","Principal/contratacion");
    $router->setRoute("hum-principal/","Principal/gestionHumana");
    $router->setRoute("plan-principal/","Principal/planeacion");
    $router->setRoute("ccp-principal/","Principal/presupuesto");
    $router->setRoute("meci-principal/","Principal/mipg");
    $router->setRoute("teso-principal/","Principal/tesoreria");
    $router->setRoute("acti-principal/","Principal/activosFijos");
    $router->setRoute("inve-principal/","Principal/almacen");
    $router->setRoute("para-principal/","Principal/parametrizacion");
    $router->setRoute("adm-principal/","Principal/administracion");
    $router->setRoute("info-principal/","Principal/informes");
    $router->setRoute("serv-principal/","Principal/serviciosPublicos");
    $router->setRoute("trans-principal/","Principal/transporte");
    
?>
