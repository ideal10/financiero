<?php
    /* Presupuesto */

    $router->setRoute("informes/presupuesto/parametrizacion-de-ingresos-fondos-especiales/", "Informes/Presupuesto/AsignacionParametrosIngreso/index");
    $router->setRoute("informes/presupuesto/fut/registro-presupuestal/", "Informes/Presupuesto/InformesFut/registroPresupuestal");
    $router->setRoute("informes/presupuesto/fut/formato-05/", "Informes/Presupuesto/FormatoFut/formato5");
    $router->setRoute("informes/presupuesto/fut/exportar-formato-05/", "Informes/Presupuesto/FormatoFut/exportarFormato5");

    /* Tesoreria */
    
    $router->setRoute("informes/tesoreria/egresos/","Tesoreria/Informes/InformeEgresos/informe");
    $router->setRoute("informes/tesoreria/pagos-por-rubro/","Tesoreria/Informes/InformePagoRubros/informe");
    $router->setRoute("informes/tesoreria/informe-cargue-contratos/reporte/","Informes/Tesoreria/InformeCargueContratos/InformeCargueContratos");
    $router->setRoute("informes/tesoreria/informe-cargue-adic/reporte/","Informes/Tesoreria/InformeCargueAdic/InformeCargueAdic");
    $router->setRoute("informes/tesoreria/informe-liquidacion-contratos/reporte/","Informes/Tesoreria/InformeLiquidacionContratos/InformeLiquidacionContratos");
?>
