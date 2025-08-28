<?php
    /* RECURSOS */

    /* Parametros SP */
    $router->setRoute("servicios-publicos/recursos/parametros/crear/", "ServiciosPublicos/Recursos/Parametros/crear");
    
    /* PROCESOS */

    /* HERRAMIENTAS */

    /* Reversa factura */
    $router->setRoute("servicios-publicos/herramientas/reversa-factura/buscar/", "ServiciosPublicos/Herramientas/ReversaFactura/buscar");
    $router->setRoute("servicios-publicos/herramientas/reversa-factura/crear/", "ServiciosPublicos/Herramientas/ReversaFactura/crear");
    $router->setRoute("servicios-publicos/herramientas/reversa-factura/ver/", "ServiciosPublicos/Herramientas/ReversaFactura/ver");

    /* REPORTES */

    /* PQRS */
?>
