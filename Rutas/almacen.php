<?php
    /* RECURSOS */

    /* Unidad de medida */
    $router->setRoute("almacen/recursos/unidad/buscar/", "Almacen/Recursos/Unidad/buscar");
    $router->setRoute("almacen/recursos/unidad/crear/", "Almacen/Recursos/Unidad/crear");
    $router->setRoute("almacen/recursos/unidad/ver/", "Almacen/Recursos/Unidad/ver");

    /* articulos */
    $router->setRoute("almacen/recursos/articulo/buscar/", "Almacen/Recursos/Articulo/buscar");
    $router->setRoute("almacen/recursos/articulo/crear/", "Almacen/Recursos/Articulo/crear");
    $router->setRoute("almacen/recursos/articulo/ver/", "Almacen/Recursos/Articulo/ver");

    /* MOVIMIENTOS */

    /* SCAFFOLD:EntradaNoContable — Entrada no contable */
    $router->setRoute("almacen/movimientos/entrada-no-contable/crear/", "Almacen/Movimientos/EntradaNoContable/crear");
    $router->setRoute("almacen/movimientos/entrada-no-contable/buscar/", "Almacen/Movimientos/EntradaNoContable/buscar");
    $router->setRoute("almacen/movimientos/entrada-no-contable/ver/", "Almacen/Movimientos/EntradaNoContable/ver");
    $router->setRoute("almacen/movimientos/entrada-no-contable/pdf/", "Almacen/Movimientos/EntradaNoContable/pdf");

    /* SCAFFOLD:SalidaNoContable — Salida no contable */
    $router->setRoute("almacen/movimientos/salida-no-contable/crear/", "Almacen/Movimientos/SalidaNoContable/crear");
    $router->setRoute("almacen/movimientos/salida-no-contable/buscar/", "Almacen/Movimientos/SalidaNoContable/buscar");
    $router->setRoute("almacen/movimientos/salida-no-contable/ver/", "Almacen/Movimientos/SalidaNoContable/ver");
    $router->setRoute("almacen/movimientos/salida-no-contable/pdf/", "Almacen/Movimientos/SalidaNoContable/pdf");
    /* /SCAFFOLD:SalidaNoContable */

    /* certificado de paa */
    $router->setRoute("almacen/movimientos/certificado-paa/buscar/", "Almacen/Movimientos/CertificadoPaa/buscar");
    $router->setRoute("almacen/movimientos/certificado-paa/crear/", "Almacen/Movimientos/CertificadoPaa/crear");
    $router->setRoute("almacen/movimientos/certificado-paa/ver/", "Almacen/Movimientos/CertificadoPaa/ver");


    /* INFORMES */

    /* Seguimiento de plan anual de adquisiciones */
    $router->setRoute("almacen/informes/seguimiento/paa/", "Almacen/Informes/SeguimientoPaa/buscar");
?>
