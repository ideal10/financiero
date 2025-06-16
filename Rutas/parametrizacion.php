<?php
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
