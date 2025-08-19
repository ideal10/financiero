<?php
    /* NOMINA */
    //Nivel salarial
    $router->setRoute("parametrizacion/nomina/nivel-salarial/buscar/", "Parametrizacion/Nomina/NivelSalarial/buscar");
    $router->setRoute("parametrizacion/nomina/nivel-salarial/ver/", "Parametrizacion/Nomina/NivelSalarial/ver");
    $router->setRoute("parametrizacion/nomina/nivel-salarial/crear/", "Parametrizacion/Nomina/NivelSalarial/crear");

    //Horas mensuales
    $router->setRoute("parametrizacion/nomina/horas-mensuales/buscar/", "Parametrizacion/Nomina/HorasMensuales/buscar");
    $router->setRoute("parametrizacion/nomina/horas-mensuales/ver/", "Parametrizacion/Nomina/HorasMensuales/ver");
    $router->setRoute("parametrizacion/nomina/horas-mensuales/crear/", "Parametrizacion/Nomina/HorasMensuales/crear");

    /* ALMACEN */

    /* Tipo Movimiento */
    $router->setRoute("parametrizacion/almacen/tipo-movimiento/buscar/", "Parametrizacion/Almacen/TipoMovimiento/buscar");
    $router->setRoute("parametrizacion/almacen/tipo-movimiento/crear/", "Parametrizacion/Almacen/TipoMovimiento/crear");
    $router->setRoute("parametrizacion/almacen/tipo-movimiento/ver/", "Parametrizacion/Almacen/TipoMovimiento/ver");

    /* Bodega */
    $router->setRoute("parametrizacion/almacen/bodega/buscar/", "Parametrizacion/Almacen/Bodega/buscar");
    $router->setRoute("parametrizacion/almacen/bodega/crear/", "Parametrizacion/Almacen/Bodega/crear");
    $router->setRoute("parametrizacion/almacen/bodega/ver/", "Parametrizacion/Almacen/Bodega/ver");

    /* Grupo Inventario */
    $router->setRoute("parametrizacion/almacen/grupo-inventario/buscar/", "Parametrizacion/Almacen/Grupo/buscar");
    $router->setRoute("parametrizacion/almacen/grupo-inventario/crear/", "Parametrizacion/Almacen/Grupo/crear");
    $router->setRoute("parametrizacion/almacen/grupo-inventario/ver/", "Parametrizacion/Almacen/Grupo/ver");

    /* ACTIVOS FIJOS */

?>
