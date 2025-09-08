<?php
    /* RECURSOS */

    /* Parametros */
    $router->setRoute("servicios-publicos/recursos/parametros/crear/", "ServiciosPublicos/Recursos/Parametros/crear");

    /* Servicios */
    $router->setRoute("servicios-publicos/recursos/servicios/crear/", "ServiciosPublicos/Recursos/Servicios/crear");
    $router->setRoute("servicios-publicos/recursos/servicios/buscar/", "ServiciosPublicos/Recursos/Servicios/buscar");
    $router->setRoute("servicios-publicos/recursos/servicios/ver/", "ServiciosPublicos/Recursos/Servicios/ver");
    
    /* Estratos */
    $router->setRoute("servicios-publicos/recursos/estratos/buscar/", "ServiciosPublicos/Recursos/Estratos/buscar");

    /* Clases de uso */
    $router->setRoute("servicios-publicos/recursos/clases-uso/buscar/", "ServiciosPublicos/Recursos/ClasesUso/buscar");

    /* PROCESOS */

    /* HERRAMIENTAS */

    /* Reversa factura */
    $router->setRoute("servicios-publicos/herramientas/reversa-factura/buscar/", "ServiciosPublicos/Herramientas/ReversaFactura/buscar");
    $router->setRoute("servicios-publicos/herramientas/reversa-factura/crear/", "ServiciosPublicos/Herramientas/ReversaFactura/crear");
    $router->setRoute("servicios-publicos/herramientas/reversa-factura/ver/", "ServiciosPublicos/Herramientas/ReversaFactura/ver");

    /* REPORTES */

    /* PQRS */
?>
