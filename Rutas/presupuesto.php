<?php

    
    /* Procesos */

    //Cdp nomina
    $router->setRoute("presupuesto/procesos/cdp/nomina/crear/","Presupuesto/Procesos/Cdp/CdpNomina/CdpNomina/crear");
    $router->setRoute("presupuesto/procesos/cdp/nomina/buscar/","Presupuesto/Procesos/Cdp/CdpNomina/CdpNomina/buscar");
    $router->setRoute("presupuesto/procesos/cdp/nomina/ver/","Presupuesto/Procesos/Cdp/CdpNomina/CdpNomina/ver");

    //Rp
    $router->setRoute("presupuesto/procesos/registro-presupuestal/menu/","Presupuesto/Procesos/RegistroPresupuestal/menu");
    $router->setRoute("presupuesto/procesos/registro-presupuestal/nomina-crear/","Presupuesto/Procesos/RegistroPresupuestal/crearNomina");

    //Captura presupuesto inicial
    $router->setRoute("presupuesto/procesos/captura-presupuesto-inicial-ingresos/buscar/","Presupuesto/Procesos/IngresosInicial/buscar");
    $router->setRoute("presupuesto/procesos/captura-presupuesto-inicial-gastos/buscar/","Presupuesto/Procesos/GastosInicial/buscar");
    $router->setRoute("presupuesto/procesos/captura-presupuesto-inicial-inversion/buscar/","Presupuesto/Procesos/InversionInicial/buscar");

    //Acto administrativo
    $router->setRoute("presupuesto/procesos/acto-administrativo/crear/","Presupuesto/Procesos/ActoAdministrativo/crear");
    $router->setRoute("presupuesto/procesos/acto-administrativo/ver/","Presupuesto/Procesos/ActoAdministrativo/ver");
    $router->setRoute("presupuesto/procesos/acto-administrativo/buscar/","Presupuesto/Procesos/ActoAdministrativo/buscar");

    //Modificaciones
    $router->setRoute("presupuesto/procesos/modificacion-programacion-presupuestal/crear/","Presupuesto/Procesos/Modificaciones/crear");
    $router->setRoute("presupuesto/procesos/modificacion-programacion-presupuestal/buscar/","Presupuesto/Procesos/Modificaciones/buscar");
    $router->setRoute("presupuesto/procesos/modificacion-programacion-presupuestal/pdf/","Presupuesto/Procesos/Modificaciones/pdf");
    $router->setRoute("presupuesto/procesos/modificacion-programacion-presupuestal/excel/","Presupuesto/Procesos/Modificaciones/excel");

    //Creación de rubros
    $router->setRoute("presupuesto/procesos/creacion-rubros/crear/","Presupuesto/Procesos/CrearRubros/crear");

    /* Herramientas */

    //Selecciona cuentas ingresos
    $router->setRoute("presupuesto/herramientas/seleccion-cuentas-ingresos/buscar/","Presupuesto/Herramientas/SeleccionCuentasIngresos/buscar");

    //Seleccion cuentas gastos
    $router->setRoute("presupuesto/herramientas/seleccion-cuentas-gastos/buscar/","Presupuesto/Herramientas/SeleccionCuentasGastos/buscar");

    //Reversion rubros
    $router->setRoute("presupuesto/herramientas/reversion-rubros/crear/","Presupuesto/Herramientas/ReversionRubros/crear/");
    $router->setRoute("presupuesto/herramientas/reversion-rubros/buscar/","Presupuesto/Herramientas/ReversionRubros/buscar/");
    $router->setRoute("presupuesto/herramientas/reversion-rubros/ver/","Presupuesto/Herramientas/ReversionRubros/ver/");

    //Clasificacion Ingresos
    $router->setRoute("presupuesto/herramientas/clasificadores-ingresos/crear/","Presupuesto/Herramientas/ClasificadoresIngresos/crear/");
    $router->setRoute("presupuesto/herramientas/clasificadores-ingresos/buscar/","Presupuesto/Herramientas/ClasificadoresIngresos/buscar/");
    $router->setRoute("presupuesto/herramientas/clasificadores-ingresos/ver/","Presupuesto/Herramientas/ClasificadoresIngresos/ver/");

    //Clasificacion Gastos
    $router->setRoute("presupuesto/herramientas/clasificadores-gastos/crear/","Presupuesto/Herramientas/ClasificadoresGastos/crear/");
    $router->setRoute("presupuesto/herramientas/clasificadores-gastos/buscar/","Presupuesto/Herramientas/ClasificadoresGastos/buscar/");
    $router->setRoute("presupuesto/herramientas/clasificadores-gastos/ver/","Presupuesto/Herramientas/ClasificadoresGastos/ver/");

    //Certificados de contratos por tercero
    $router->setRoute("presupuesto/herramientas/certificado-contratos-tercero/buscar/","Presupuesto/Herramientas/CertificadoContratosTercero/buscar");
    $router->setRoute("presupuesto/herramientas/certificado-contratos-tercero/pdf/","Presupuesto/Herramientas/CertificadoContratosTercero/pdf");


  
    /* Reportes */

    //Ejecuciones presupuestales
    $router->setRoute("presupuesto/reportes/ejecuciones/gastos/","Presupuesto/Reportes/Ejecuciones/EjecucionGastosPtto/reporte");
    $router->setRoute("presupuesto/reportes/ejecuciones/excel/","Presupuesto/Reportes/Ejecuciones/EjecucionGastosPtto/excel");

    $router->setRoute("presupuesto/reportes/ejecuciones/ingresos/","Presupuesto/Reportes/Ejecuciones/EjecucionIngresosPtto/reporte");
    $router->setRoute("presupuesto/reportes/ejecuciones/ingresos-general-excel/","Presupuesto/Reportes/Ejecuciones/EjecucionIngresosPtto/excel");

    $router->setRoute("presupuesto/reportes/auxiliar/gastos/","Presupuesto/Reportes/Detalle/Auxiliar/gastos");
    $router->setRoute("presupuesto/reportes/auxiliar/ingresos/","Presupuesto/Reportes/Detalle/Auxiliar/ingresos");
    $router->setRoute("presupuesto/reportes/auxiliar/excel/","Presupuesto/Reportes/Detalle/Auxiliar/excel");

    //Otros reportes
    $router->setRoute("presupuesto/reportes/otros/consolidado-rp/","Presupuesto/Reportes/Otros/ConsolidadoRp/reporte");
    $router->setRoute("presupuesto/reportes/otros/consolidado-cdp/","Presupuesto/Reportes/Otros/ConsolidadoCdp/reporte");
    $router->setRoute("presupuesto/reportes/otros/consolidado-rp-excel/","Presupuesto/Reportes/Otros/ConsolidadoRp/excel");
    $router->setRoute("presupuesto/reportes/otros/consolidado-cdp-excel/","Presupuesto/Reportes/Otros/ConsolidadoCdp/excel");

    //comparar Nomina - CDP - RP - Egresos
    $router->setRoute("presupuesto/reportes/nomina-cdp-rp-egreso/","Presupuesto/Reportes/NominaCdpRpEgreso/reporte");

?>
