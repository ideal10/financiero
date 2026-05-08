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

    /* Tipo de novedades */
    $router->setRoute("servicios-publicos/recursos/tipo-novedades/crear/", "ServiciosPublicos/Recursos/TipoNovedades/crear");
    $router->setRoute("servicios-publicos/recursos/tipo-novedades/buscar/", "ServiciosPublicos/Recursos/TipoNovedades/buscar");
    $router->setRoute("servicios-publicos/recursos/tipo-novedades/ver/", "ServiciosPublicos/Recursos/TipoNovedades/ver");

    /* Rutas */
    $router->setRoute("servicios-publicos/recursos/rutas/crear/", "ServiciosPublicos/Recursos/Rutas/crear");
    $router->setRoute("servicios-publicos/recursos/rutas/buscar/", "ServiciosPublicos/Recursos/Rutas/buscar");
    $router->setRoute("servicios-publicos/recursos/rutas/ver/", "ServiciosPublicos/Recursos/Rutas/ver");

    /* otros cobros */
    $router->setRoute("servicios-publicos/recursos/otros-cobros/crear/", "ServiciosPublicos/Recursos/OtrosCobros/crear");
    $router->setRoute("servicios-publicos/recursos/otros-cobros/buscar/", "ServiciosPublicos/Recursos/OtrosCobros/buscar");
    $router->setRoute("servicios-publicos/recursos/otros-cobros/ver/", "ServiciosPublicos/Recursos/OtrosCobros/ver");

    /* PROCESOS */

    /* usuarios */
    $router->setRoute("servicios-publicos/procesos/usuarios/crear/", "ServiciosPublicos/Procesos/Usuarios/crear");
    $router->setRoute("servicios-publicos/procesos/usuarios/buscar/", "ServiciosPublicos/Procesos/Usuarios/buscar");
    $router->setRoute("servicios-publicos/procesos/usuarios/ver/", "ServiciosPublicos/Procesos/Usuarios/ver");

    /* orden de entrega ruta */
    $router->setRoute("servicios-publicos/procesos/orden-entrega-ruta/crear/", "ServiciosPublicos/Procesos/OrdenEntregaRuta/crear");

    /* ingreso lecturas */
    $router->setRoute("servicios-publicos/procesos/cargue-lecturas/crear/", "ServiciosPublicos/Procesos/CargueLecturas/crear");
    $router->setRoute("servicios-publicos/procesos/cargue-lecturas/buscar/", "ServiciosPublicos/Procesos/CargueLecturas/buscar");

    /* criticas */
    $router->setRoute("servicios-publicos/procesos/criticas/buscar/", "ServiciosPublicos/Procesos/Criticas/buscar");
    
    /* Recaudo anticipo */
    $router->setRoute("servicios-publicos/procesos/recaudo-anticipo/crear/", "ServiciosPublicos/Procesos/RecaudoAnticipo/crear");
    $router->setRoute("servicios-publicos/procesos/recaudo-anticipo/ver/", "ServiciosPublicos/Procesos/RecaudoAnticipo/ver");
    $router->setRoute("servicios-publicos/procesos/recaudo-anticipo/buscar/", "ServiciosPublicos/Procesos/RecaudoAnticipo/buscar");

    /* Recaudo doce */
    $router->setRoute("servicios-publicos/procesos/recaudo-doce/crear/", "ServiciosPublicos/Procesos/RecaudoDoce/crear");
    $router->setRoute("servicios-publicos/procesos/recaudo-doce/ver/", "ServiciosPublicos/Procesos/RecaudoDoce/ver");
    $router->setRoute("servicios-publicos/procesos/recaudo-doce/buscar/", "ServiciosPublicos/Procesos/RecaudoDoce/buscar");

    /* Acuerdo doce */
    $router->setRoute("servicios-publicos/procesos/acuerdo-doce/crear/", "ServiciosPublicos/Procesos/AcuerdoDoce/crear");
    $router->setRoute("servicios-publicos/procesos/acuerdo-doce/ver/", "ServiciosPublicos/Procesos/AcuerdoDoce/ver");
    $router->setRoute("servicios-publicos/procesos/acuerdo-doce/buscar/", "ServiciosPublicos/Procesos/AcuerdoDoce/buscar");

    /* Cargos adicionales */
    $router->setRoute("servicios-publicos/procesos/cargo-adicional/crear/", "ServiciosPublicos/Procesos/CargosAdicionales/crear");
    $router->setRoute("servicios-publicos/procesos/cargo-adicional/ver/", "ServiciosPublicos/Procesos/CargosAdicionales/ver");
    $router->setRoute("servicios-publicos/procesos/cargo-adicional/buscar/", "ServiciosPublicos/Procesos/CargosAdicionales/buscar");

    /* HERRAMIENTAS */

    /* Reversa factura */
    $router->setRoute("servicios-publicos/herramientas/reversa-factura/buscar/", "ServiciosPublicos/Herramientas/ReversaFactura/buscar");
    $router->setRoute("servicios-publicos/herramientas/reversa-factura/crear/", "ServiciosPublicos/Herramientas/ReversaFactura/crear");
    $router->setRoute("servicios-publicos/herramientas/reversa-factura/ver/", "ServiciosPublicos/Herramientas/ReversaFactura/ver");

    /* REPORTES */

    /* PQRS */
?>
